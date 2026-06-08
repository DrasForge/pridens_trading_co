<?php
require_once 'admin_API/db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS `agent_users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `agent_id` VARCHAR(20) NOT NULL UNIQUE,
        `email` VARCHAR(255) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`agent_id`) REFERENCES `agents`(`agent_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    
    $pdo->exec($sql);
    echo "Table 'agent_users' created successfully.\n";
    
    // Optional: Backfill agent_users from existing agents if they have password_hash
    // Looking at schema, agents table HAS password_hash.
    $stmt = $pdo->query("SELECT agent_id, email, password_hash FROM agents WHERE password_hash != ''");
    $agents = $stmt->fetchAll();
    
    $inserted = 0;
    $stmtInsert = $pdo->prepare("INSERT IGNORE INTO agent_users (agent_id, email, password_hash) VALUES (?, ?, ?)");
    foreach ($agents as $agent) {
        $stmtInsert->execute([$agent['agent_id'], $agent['email'], $agent['password_hash']]);
        $inserted += $stmtInsert->rowCount();
    }
    echo "Backfilled $inserted agents into agent_users.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
