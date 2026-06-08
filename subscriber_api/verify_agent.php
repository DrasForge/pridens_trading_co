<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'db_config.php';

if (isset($_GET['code'])) {
    $code = trim($conn->real_escape_string($_GET['code']));
    
    // Use LIKE for even more flexibility
    $sql = "SELECT first_name, last_name FROM agents 
            WHERE LOWER(referral_code) LIKE LOWER('$code%') 
               OR LOWER(agent_id) LIKE LOWER('$code%') 
            LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $agent = $result->fetch_assoc();
        $fullName = trim(($agent['first_name'] ?? '') . ' ' . ($agent['last_name'] ?? ''));
        echo json_encode([
            "success" => true,
            "agent_name" => $fullName ?: "Agent Found",
            "debug_code" => $code
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Agent code not found",
            "debug_code" => $code,
            "debug_sql" => $sql
        ]);
    }
} else {
    echo json_encode([
        "success" => false,
        "message" => "No code provided"
    ]);
}

$conn->close();
?>
