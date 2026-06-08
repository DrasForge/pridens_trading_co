<?php
require_once 'db_config.php';
$code = 'AG-0000002';
$res = $conn->query("SELECT agent_id, first_name, last_name FROM agents WHERE agent_id = '$code'");
if ($res->num_rows > 0) {
    echo "Found exactly\n";
} else {
    echo "Not found exactly\n";
    $res2 = $conn->query("SELECT agent_id FROM agents WHERE agent_id LIKE '%$code%'");
    while($row = $res2->fetch_assoc()) {
        echo "Found similar: [" . $row['agent_id'] . "] Length: " . strlen($row['agent_id']) . "\n";
    }
}
?>
