<?php
$file = $_GET['file'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        body, html { margin: 0; padding: 0; width: 100%; height: 100%; background: #000; overflow: hidden; }
        video { width: 100%; height: 100%; object-fit: contain; }
    </style>
</head>
<body>
    <?php if ($file): ?>
        <video src="<?php echo htmlspecialchars($file); ?>" controls></video>
    <?php else: ?>
        <div style="color: white; text-align: center; padding-top: 20px;">No video file specified.</div>
    <?php endif; ?>
</body>
</html>
