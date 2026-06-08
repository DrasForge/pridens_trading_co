<?php
require_once 'db_config.php';
$res = $conn->query('SELECT agent_code, referral_code, full_name FROM agents LIMIT 5');
if ($res) {
    while($row = $res->fetch_assoc()) {
        echo "Agent Code: " . $row['agent_code'] . " | Referral Code: " . $row['referral_code'] . " | Name: " . $row['full_name'] . "\n";
    }
} else {
    echo "Error: " . $conn->error;
}
?>
