<?php
// admin_API/commission_engine.php
require_once 'db.php';

/**
 * CommissionEngine - Unified Module for All Payout Calculations
 * 
 * Handles:
 * 1. One-Time Commissions (OTC) - Multi-level payout during registration approval.
 * 2. Monthly Commissions - Collection fees, Level-based residuals, and Position-based residuals.
 * 3. Subscriber Rewards - Points and P-Vouchers triggered by payments.
 */
class CommissionEngine {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Traverses the upline chain using agents.referral_code.
     * @return array 1-indexed array of agent IDs [1 => Level1, 2 => Level2, ...]
     */
    private function getUplineChain($startAgentId, $maxLevels = 10) {
        $upline = [];
        $current = $startAgentId;
        
        for ($i = 1; $i <= $maxLevels; $i++) {
            if (!$current) break;
            
            // Check if agent exists and get their sponsor
            $stmt = $this->pdo->prepare("SELECT referral_code FROM agents WHERE agent_id = ? LIMIT 1");
            $stmt->execute([$current]);
            $sponsor = $stmt->fetchColumn();
            
            $upline[$i] = $current;
            $current = $sponsor;
        }
        return $upline;
    }

    /**
     * ONE-TIME COMMISSION (OTC)
     * Triggered during Subscriber Activation/Approval.
     */
    public function distributeOneTime($subscriberAccountId, $planId, $directAgentId, $transactionId = null) {
        // IDEMPOTENCY CHECK: Ensure we haven't already paid OTC for this subscriber
        $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM agent_commissions WHERE source_account_id = ? AND commission_type = 'One-Time'");
        $stmtCheck->execute([$subscriberAccountId]);
        if ($stmtCheck->fetchColumn() > 0) {
            return false; // Already distributed OTC for this subscriber
        }

        $stmtPlan = $this->pdo->prepare("SELECT otc_l1, otc_l2, otc_l3, otc_l4, otc_l5 FROM subscription_plans WHERE id = ?");
        $stmtPlan->execute([$planId]);
        $plan = $stmtPlan->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan) return false;

        $uplines = $this->getUplineChain($directAgentId, 5);

        for ($level = 1; $level <= 5; $level++) {
            if (isset($uplines[$level])) {
                $agentId = $uplines[$level];
                
                // SECURITY: Prevent Self-Referral (subscriber getting commission for their own account)
                if ($agentId === $subscriberAccountId) continue;

                // SECURITY: Ensure Agent is Active
                $stmtAgent = $this->pdo->prepare("SELECT status FROM agents WHERE agent_id = ?");
                $stmtAgent->execute([$agentId]);
                $agentStatus = $stmtAgent->fetchColumn();
                if ($agentStatus !== 'Active') continue;

                $amount = floatval($plan["otc_l$level"] ?? 0);
                if ($amount > 0) {
                    // All commissions go to the wallet as 'Unpaid' pending encashment
                    $status = 'Unpaid';
                    $this->insertCommission($agentId, $subscriberAccountId, $transactionId, 'One-Time', $level, $amount, $status);
                }
            }
        }
        return true;
    }

    /**
     * MONTHLY COMMISSION & REWARDS
     * Triggered when a monthly payment is posted (POS or Online).
     */
    public function distributeMonthly($subscriberAccountId, $transactionId, $planId, $isOnTime, $directAgentId) {
        $stmtPlan = $this->pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
        $stmtPlan->execute([$planId]);
        $plan = $stmtPlan->fetch(PDO::FETCH_ASSOC);
        
        if (!$plan) return false;

        // 1. AWARD SUBSCRIBER REWARDS
        $this->awardSubscriberRewards($subscriberAccountId, $plan, $transactionId);

        // 2. FETCH UPLINE
        $uplines = $this->getUplineChain($directAgentId, 10);

        // 3. LEVEL-BASED COMMISSIONS (Residuals & Collection Fees)
        // Rule: Level 1 gets Collection Fee. Levels 2-4 get Residuals.
        for ($level = 1; $level <= 4; $level++) {
            if (isset($uplines[$level])) {
                $amount = 0;
                $type = 'Residual';

                if ($level === 1 && $isOnTime) {
                    $amount = floatval($plan['monthly_collection_fee']);
                    $type = 'Collection Fee';
                } else {
                    $amount = floatval($plan["residual_l$level"] ?? 0);
                    $type = 'Residual';
                }

                if ($amount > 0) {
                    $this->insertCommission($uplines[$level], $subscriberAccountId, $transactionId, $type, $level, $amount, 'Unpaid');
                }
            }
        }

        // 4. POSITION-BASED RESIDUALS
        $this->distributePositionResiduals($subscriberAccountId, $transactionId, $planId, $directAgentId);

        return true;
    }

    /**
     * Position-Based Residuals (Pass-through / Override logic)
     */
    private function distributePositionResiduals($subscriberId, $txId, $planId, $startAgentId) {
        $stmtPos = $this->pdo->prepare("SELECT rank_name, amount FROM plan_position_residuals WHERE plan_id = ?");
        $stmtPos->execute([$planId]);
        $posConfig = $stmtPos->fetchAll(PDO::FETCH_KEY_PAIR); // ['Rank Name' => amount]

        if (empty($posConfig)) return;

        $current = $startAgentId;
        $awardedRanks = [];
        $safety = 0;

        while ($current && $safety < 100) {
            $stmt = $this->pdo->prepare("
                SELECT a.referral_code, r.rank_name
                FROM agents a
                LEFT JOIN ranks r ON a.rank_id = r.id
                WHERE a.agent_id = ?
            ");
            $stmt->execute([$current]);
            $agent = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$agent) break;

            $rank = $agent['rank_name'];
            if (isset($posConfig[$rank]) && !isset($awardedRanks[$rank])) {
                $amt = floatval($posConfig[$rank]);
                if ($amt > 0) {
                    $this->insertCommission($current, $subscriberId, $txId, 'Position-Based', null, $amt, 'Unpaid');
                }
                $awardedRanks[$rank] = true;
            }

            $current = $agent['referral_code'];
            $safety++;
        }
    }

    /**
     * Awards Points and P-Vouchers to the Subscriber.
     */
    private function awardSubscriberRewards($accountId, $plan, $txId) {
        // P-Voucher
        $pvAmt = floatval($plan['monthly_pvoucher']);
        if ($pvAmt > 0) {
            // Ledger
            $this->pdo->prepare("INSERT INTO subscriber_pvoucher_ledger (account_id, amount, type, description) VALUES (?, ?, 'Credit', ?)")
                ->execute([$accountId, $pvAmt, "Monthly Reward (Tx: $txId)"]);
            
            // Generate Voucher
            $vCode = 'PV-' . strtoupper(substr(uniqid(), -8));
            $this->pdo->prepare("INSERT INTO p_vouchers (voucher_code, account_id, amount, status, expires_at) VALUES (?, ?, ?, 'Active', DATE_ADD(NOW(), INTERVAL 1 YEAR))")
                ->execute([$vCode, $accountId, $pvAmt]);
            
            // Balance
            $this->pdo->prepare("UPDATE subscribers SET p_vouchers = p_vouchers + ? WHERE account_id = ?")
                ->execute([$pvAmt, $accountId]);
        }

        // Points
        $ptsAmt = floatval($plan['monthly_points_rewards']);
        if ($ptsAmt > 0) {
            $this->pdo->prepare("UPDATE subscribers SET points = points + ? WHERE account_id = ?")
                ->execute([$ptsAmt, $accountId]);
        }
    }

    private function insertCommission($agentId, $sourceAccountId, $txId, $type, $level, $amount, $status) {
        $stmt = $this->pdo->prepare("
            INSERT INTO agent_commissions (agent_id, source_account_id, transaction_id, commission_type, level, amount, status)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$agentId, $sourceAccountId, $txId, $type, $level, $amount, $status]);
    }
}
?>
