<?php
require_once 'db_config.php';
$res = $conn->query('SELECT agent_id, referral_code, first_name, last_name FROM agents LIMIT 5');
while($row = $res->fetch_assoc()) {
    print_r($row);
}
?>
