<?php
header('Content-Type: application/json');

// Suppress output buffering/errors in JSON output
ini_set('display_errors', 0);
error_reporting(E_ALL);

$templatePath = '../uploads/registration_template.docx';
$exists = file_exists($templatePath);

echo json_encode([
    'status' => 'success',
    'exists' => $exists
]);
