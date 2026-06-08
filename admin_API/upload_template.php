<?php
header('Content-Type: application/json');
require_once 'db.php';

// Enable error logging but suppress display in JSON output
ini_set('display_errors', 0);
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

if (!isset($_FILES['template_file']) || $_FILES['template_file']['error'] !== UPLOAD_ERR_OK) {
    $errCode = isset($_FILES['template_file']) ? $_FILES['template_file']['error'] : 'No file uploaded';
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Failed to upload file. Error code: ' . $errCode]);
    exit();
}

$file = $_FILES['template_file'];
$fileName = $file['name'];
$fileTmp = $file['tmp_name'];
$ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

// Validate that it is a .docx file
if ($ext !== 'docx') {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid file format. Please upload a valid Word Document (.docx).']);
    exit();
}

$uploadDir = '../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$destPath = $uploadDir . 'registration_template.docx';

if (move_uploaded_file($fileTmp, $destPath)) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Registration form template (.docx) uploaded successfully!'
    ]);
} else {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Failed to save the uploaded file to destination path.']);
}
