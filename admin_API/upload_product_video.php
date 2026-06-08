<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Ensure upload directory exists
$uploadDir = 'uploads/videos/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (!isset($_FILES['video'])) {
    echo json_encode(['success' => false, 'message' => 'No video file uploaded.']);
    exit;
}

$file = $_FILES['video'];
$fileName = time() . '_' . basename($file['name']);
$targetPath = $uploadDir . $fileName;

// Check file type (basic check)
$allowedTypes = ['video/mp4', 'video/webm', 'video/quicktime'];
if (!in_array($file['type'], $allowedTypes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only MP4, WebM, and MOV are allowed.']);
    exit;
}

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    // Attempt compression with FFmpeg
    $compressedFileName = 'compressed_' . $fileName;
    $compressedPath = $uploadDir . $compressedFileName;
    
    // Check if FFmpeg is available
    $ffmpegCheck = shell_exec('ffmpeg -version');
    $isFFmpegAvailable = strpos($ffmpegCheck, 'ffmpeg version') !== false;

    if ($isFFmpegAvailable) {
        // Algorithm to minimize file size without affecting quality
        $command = "ffmpeg -i " . escapeshellarg($targetPath) . " -vcodec libx264 -crf 28 -preset fast " . escapeshellarg($compressedPath) . " 2>&1";
        exec($command, $output, $returnVar);

        if ($returnVar === 0) {
            unlink($targetPath);
            $finalPath = $compressedPath;
        } else {
            $finalPath = $targetPath;
        }
    } else {
        $finalPath = $targetPath;
    }

    // Return the URL pointing to the video player wrapper
    $videoUrl = "../admin_API/video_player.php?file=" . $finalPath;

    echo json_encode([
        'success' => true,
        'message' => 'Video uploaded successfully.',
        'url' => $videoUrl
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
}
?>
