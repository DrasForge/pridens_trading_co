<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

$target_dir = "uploads/card_bg/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

if (isset($_FILES["background_image"])) {
    $file = $_FILES["background_image"];
    $filename = time() . '_' . basename($file["name"]);
    $target_file = $target_dir . $filename;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Check if image file is a actual image or fake image
    $check = getimagesize($file["tmp_name"]);
    if($check !== false) {
        // Allow certain file formats
        if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg" && $imageFileType != "webp" ) {
            echo json_encode(["success" => false, "message" => "Sorry, only JPG, JPEG, PNG & WEBP files are allowed."]);
            exit;
        }

        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            // Return relative path for portability, and full URL for preview
            $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
            $full_url = $protocol . "://" . $_SERVER['HTTP_HOST'] . "/admin_API/" . $target_file;
            $relative_path = "admin_API/" . $target_file;
            
            echo json_encode([
                "success" => true,
                "url" => $relative_path,
                "preview_url" => $full_url,
                "filename" => $filename
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Sorry, there was an error uploading your file."]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "File is not an image."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "No file uploaded."]);
}
?>
