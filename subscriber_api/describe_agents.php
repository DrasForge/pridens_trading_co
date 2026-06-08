<?php
require_once 'db_config.php';
$res = $conn->query('DESCRIBE agents');
while($row = $res->fetch_assoc()) {
    print_r($row);
}
?>
