<?php
require_once 'db.php';

try {
    echo "Resetting Agent IDs to start from AG-0000001...\n";
    $pdo->beginTransaction();
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    // 1. Get all agents who are NOT Affiliators (rank_id != 1)
    $stmt = $pdo->query("SELECT * FROM agents WHERE rank_id != 1 ORDER BY created_at ASC");
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $nextNum = 1;
    foreach ($agents as $agent) {
        $oldId = $agent['agent_id'];
        $newId = "AG-" . str_pad($nextNum, 7, '0', STR_PAD_LEFT);

        if ($oldId !== $newId) {
            // Update the agent ID
            $pdo->prepare("UPDATE agents SET agent_id = ? WHERE agent_id = ?")->execute([$newId, $oldId]);
            
            // Update related tables
            $relatedTables = [
                'agents' => 'referral_code',
                'subscribers' => 'referral_code',
                'pos_transactions' => 'agent_referral_code',
                'agent_commissions' => 'agent_id'
            ];

            foreach ($relatedTables as $table => $col) {
                $stmtUpdate = $pdo->prepare("UPDATE `$table` SET `$col` = ? WHERE `$col` = ?");
                $stmtUpdate->execute([$newId, $oldId]);
            }

            echo "Reset: $oldId -> $newId\n";
        }
        $nextNum++;
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    $pdo->commit();
    echo "Reset completed successfully!\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Reset failed: " . $e->getMessage() . "\n";
}
?>
