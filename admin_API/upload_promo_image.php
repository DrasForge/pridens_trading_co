<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['promo_image'])) {
    $targetDir = "uploads/promos/";
    
    // Create directory if it doesn't exist
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }
    
    $fileInfo = pathinfo($_FILES["promo_image"]["name"]);
    $extension = strtolower($fileInfo["extension"]);
    
    // Allow valid image extensions
    $allowedExts = ["jpg", "jpeg", "png", "webp", "gif"];
    if (!in_array($extension, $allowedExts)) {
        echo json_encode(["success" => false, "message" => "Invalid file format"]);
        exit;
    }
    
    // Generate unique name
    $newFileName = "promo_" . time() . "_" . rand(1000, 9999) . "." . $extension;
    $targetFile = $targetDir . $newFileName;
    
    if (move_uploaded_file($_FILES["promo_image"]["tmp_name"], $targetFile)) {
        // Return relative path so the mobile app can correctly resolve it based on its own IP config
        $fullUrl = "admin_API/" . $targetFile;
        
        echo json_encode([
            "success" => true, 
            "url" => $fullUrl
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to move uploaded file"]);
    }
} else {
    echo json_encode(["success" => false, "message" => "No file uploaded"]);
}
?>
