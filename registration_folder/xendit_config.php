<?php
// registration_folder/xendit_config.php

// XENDIT SECRET KEY (Use development key for testing)
define('XENDIT_SECRET_KEY', 'xnd_development_D6MYxBMrHuAjXfiEaBPGqvPZgNUyYaFExu1rJlKYNWJ7O59uTeGP3igSVfyF1o');

// XENDIT CALLBACK TOKEN (Set this in Xendit Dashboard)
define('XENDIT_CALLBACK_TOKEN', 'your_xendit_callback_token_here');

// Return URLs (Dynamic)
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8100';
define('XENDIT_SUCCESS_URL', $protocol . '://' . $host . '/registration_folder/payment_callback.php?status=success');
define('XENDIT_FAILED_URL', $protocol . '://' . $host . '/registration_folder/payment_callback.php?status=failed');
?>
