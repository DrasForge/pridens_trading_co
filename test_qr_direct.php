<?php
// test_qr_direct.php – CLI test for QR code injection
// This script copies the registration template, injects a QR code, and reports debug info.

// Define a constant to tell produce_registration_form.php it is running in CLI mode
if (!defined('CLI_MODE')) {
    define('CLI_MODE', true);
}

require_once __DIR__ . '/admin_API/QrCodeGenerator.php';
require_once __DIR__ . '/admin_API/produce_registration_form.php'; // provides replaceQrTextboxWithAnchoredImage, defragmentAndReplace, injectQrCodeIntoDocx

$template = __DIR__ . '/uploads/registration_template.docx';
if (!file_exists($template)) {
    die("Template not found at $template\n");
}

// Output path for the generated file
$outPath = __DIR__ . '/test_direct_output.docx';
// If a previous run left the file behind, delete it first to avoid copy/rename conflicts
if (file_exists($outPath)) {
    @unlink($outPath);
}
// Copy the template to a fresh working file
if (!copy($template, $outPath)) {
    die("Failed to copy template to $outPath\n");
}

$zip = new ZipArchive();
if ($zip->open($outPath) !== true) {
    die("Failed to open $outPath as zip\n");
}

$series = 'TEST-QR-001';
$rId    = 'rId99';
injectQrCodeIntoDocx($zip, $series, $rId);
$zip->close();

// ---------- Debug output ----------
$zip = new ZipArchive();
if ($zip->open($outPath) !== true) {
    die("Failed to reopen $outPath for inspection\n");
}

$files = [];
for ($i = 0; $i < $zip->numFiles; $i++) {
    $files[] = $zip->getNameIndex($i);
}
if (in_array('word/media/qr_series.png', $files)) {
    echo "Image qr_series.png present in DOCX.\n";
} else {
    echo "Image qr_series.png NOT FOUND in DOCX.\n";
}

// Look for an anchored or inline drawing in all header/footer parts
$found = false;
$parts = [
    'header1.xml', 'header2.xml', 'header3.xml',
    'footer1.xml', 'footer2.xml', 'footer3.xml',
];
foreach ($parts as $part) {
    $path = "word/{$part}";
    $xml  = $zip->getFromName($path);
    if ($xml && (strpos($xml, 'wp:anchor') !== false || strpos($xml, 'wp:inline') !== false)) {
        $type = (strpos($xml, 'wp:anchor') !== false) ? 'anchor' : 'inline';
        echo "QR drawing ($type) found in {$part}.\n";
        $found = true;
        // break; // uncomment if you only want the first match
    }
}
if (!$found) {
    echo "No QR drawing (anchor or inline) found in any header/footer XML.\n";
}

$zip->close();

echo "Injection completed. Output written to $outPath\n";
?>
