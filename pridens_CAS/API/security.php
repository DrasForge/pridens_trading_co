<?php
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function validate_csrf($token) {
    return hash_equals($_SESSION['csrf_token'], $token);
}

function log_audit($db, $action) {
    $stmt = $db->prepare("INSERT INTO cas_audit_logs (user_action, ip_address) VALUES (?, ?)");
    $stmt->execute([$action, $_SERVER['REMOTE_ADDR']]);
}