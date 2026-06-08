<?php
require_once 'db.php';
try {
    $first_name = "Caroline";
    $last_name = "Go";
    $email = "caroline.go@pridens.com";
    $agent_id = "PR-ADMIN-01"; // Generating a professional ID
    $rank_id = 6; // Executive Sales Director
    $position = "Executive Sales Director";
    $password = password_hash('password123', PASSWORD_DEFAULT);

    // Check if exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM agents WHERE first_name = ? AND last_name = ?");
    $stmt->execute([$first_name, $last_name]);
    
    if ($stmt->fetchColumn() == 0) {
        $stmt = $pdo->prepare("
            INSERT INTO agents (
                agent_id, first_name, last_name, email, password_hash, 
                agent_position, rank_id, status, payment_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active', 'paid')
        ");
        $stmt->execute([$agent_id, $first_name, $last_name, $email, $password, $position, $rank_id]);
        echo "Agent Caroline Go registered successfully as Executive Sales Director.\n";
    } else {
        echo "Agent Caroline Go is already registered.\n";
        // Optionally update her rank
        $pdo->prepare("UPDATE agents SET rank_id = ?, agent_position = ?, status = 'Active' WHERE first_name = ? AND last_name = ?")
            ->execute([$rank_id, $position, $first_name, $last_name]);
        echo "Agent Caroline Go rank updated to Executive Sales Director.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
