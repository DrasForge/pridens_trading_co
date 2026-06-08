<?php
require_once 'db_config.php';
$res = $conn->query('DESCRIBE agents');
$cols = [];
while($row = $res->fetch_assoc()) {
    $cols[] = $row['Field'];
}
echo implode(", ", $cols);
?>
