<?php
require_once 'db.php';

try {
    echo "Starting Agent ID format migration...\n";
    $pdo->beginTransaction();

    // 1. Get all agents who are NOT Affiliators (rank_id != 1)
    $stmt = $pdo->query("SELECT * FROM agents WHERE rank_id != 1 ORDER BY created_at ASC");
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $nextNum = 1;
    foreach ($agents as $agent) {
        $oldId = $agent['agent_id'];
        $newId = "AG-" . str_pad($nextNum, 7, '0', STR_PAD_LEFT);

        // Check if new ID already exists (unlikely in sequential)
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM agents WHERE agent_id = ?");
        $stmtCheck->execute([$newId]);
        if ($stmtCheck->fetchColumn() > 0) {
            // If it exists and it's NOT this agent, skip or handle
            // For now, increment until free
            while (true) {
                $nextNum++;
                $newId = "AG-" . str_pad($nextNum, 7, '0', STR_PAD_LEFT);
                $stmtCheck->execute([$newId]);
                if ($stmtCheck->fetchColumn() == 0) break;
            }
        }

        if ($oldId !== $newId) {
            // Update the agent ID
            // NOTE: This might fail if there are foreign keys referencing agent_id
            // We should disable FK checks or update related tables
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            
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

            echo "Migrated: $oldId -> $newId\n";
            $nextNum++;
        } else {
            $nextNum++; // Keep sequence
        }
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    $pdo->commit();
    echo "Migration completed successfully!\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>
