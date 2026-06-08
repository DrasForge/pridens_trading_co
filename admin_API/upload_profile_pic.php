<?php
// admin_API/upload_profile_pic.php
error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) return false;
    echo json_encode(['success' => false, 'message' => "PHP Error [$errno]: $errstr in $errfile on line $errline"]);
    exit();
});

try {
    require_once 'db.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit();
    }

    $account_id = $_POST['account_id'] ?? '';
    if (!$account_id) {
        echo json_encode(['success' => false, 'message' => 'Account ID is missing']);
        exit();
    }

    if (!isset($_FILES['avatar'])) {
        echo json_encode(['success' => false, 'message' => 'No file received']);
        exit();
    }

    $file = $_FILES['avatar'];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Upload error code: ' . $file['error']]);
        exit();
    }

    $base_dir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($base_dir)) {
        @mkdir($base_dir, 0777, true);
    }

    $upload_dir = $base_dir . DIRECTORY_SEPARATOR . 'avatars';
    if (!is_dir($upload_dir)) {
        @mkdir($upload_dir, 0777, true);
    }

    if (!is_dir($upload_dir)) {
        echo json_encode(['success' => false, 'message' => 'Failed to resolve or create avatars directory']);
        exit();
    }

    if (!is_writable($upload_dir)) {
        echo json_encode(['success' => false, 'message' => 'Avatars directory is not writable']);
        exit();
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
    $filename = $account_id . '_' . time() . '.' . $ext;
    $target_path = $upload_dir . DIRECTORY_SEPARATOR . $filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        // Path to store in DB (relative to site root if possible, or relative to admin_API)
        // We currently use 'uploads/avatars/filename' which is relative to admin_API
        $db_path = 'uploads/avatars/' . $filename;
        
        $stmt = $pdo->prepare("UPDATE subscribers SET avatar_url = ? WHERE account_id = ?");
        if ($stmt->execute([$db_path, $account_id])) {
            echo json_encode([
                'success' => true, 
                'message' => 'Success',
                'avatar_url' => $db_path
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'move_uploaded_file failed.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
} catch (Error $e) {
    echo json_encode(['success' => false, 'message' => 'Fatal Error: ' . $e->getMessage()]);
}
?>
