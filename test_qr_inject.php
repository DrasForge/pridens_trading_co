<?php
require_once 'admin_API/produce_registration_form.php'; // pulls in functions
// Load template
$zip = new ZipArchive();
$templatePath = __DIR__ . '/uploads/registration_template.docx';
if (!file_exists($templatePath)) {
    die('Template not found');
}
if ($zip->open($templatePath) !== true) {
    die('Failed to open template');
}
// Use the injection function (we need to include the function definitions)
// Since produce_registration_form.php defines injectQrCodeIntoDocx, we can call it directly
$seriesLabel = 'TEST123';
$rId = 'rId99';
injectQrCodeIntoDocx($zip, $seriesLabel, $rId);
$zip->close();
// Save output
$outputPath = __DIR__ . '/test_output.docx';
copy($templatePath, $outputPath); // actually we need to write changed zip - easier: reopen and write
$zip2 = new ZipArchive();
if ($zip2->open($outputPath, ZipArchive::CREATE) === true) {
    // Overwrite all entries from modified zip (we need to extract all from original then modify?)
    // Simpler: reopen template, modify then save as new file
}
?>
