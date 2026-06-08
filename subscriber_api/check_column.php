<?php
require_once 'db_config.php';
$res = $conn->query('DESCRIBE agents');
$found = false;
while($row = $res->fetch_assoc()) {
    if ($row['Field'] == 'agent_code') {
        echo "FOUND agent_code\n";
        $found = true;
    }
    if ($row['Field'] == 'referral_code') {
        echo "FOUND referral_code\n";
    }
}
if (!$found) echo "agent_code NOT FOUND\n";
?>
