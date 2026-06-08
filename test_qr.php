<?php
require_once 'admin_API/QrCodeGenerator.php';
require_once 'admin_API/produce_registration_form.php';

header('Content-Type: text/plain');

$src = 'C:/Pridens_trading_co/uploads/registration_template.docx';
$dst = 'C:/Pridens_trading_co/uploads/test_qr_output.docx';
if (!file_exists($src)) {
    echo "Template missing\n";
    exit;
}
copy($src, $dst);

$zip = new ZipArchive();
if ($zip->open($dst) !== true) {
    echo "Failed to open DOCX\n";
    exit;
}

injectQrCodeIntoDocx($zip, 'REG-TEST123', 'rId50');
$zip->close();

// Reopen to inspect
$zip2 = new ZipArchive();
$zip2->open($dst);

echo "--- Files list (relevant) ---\n";
$files = ['_rels/header3.xml.rels','word/header3.xml','word/media/qr_series.png'];
foreach ($files as $f) {
    $content = $zip2->getFromName('word/' . $f);
    if ($content === false) {
        echo "$f: NOT FOUND\n";
    } else {
        echo "$f: FOUND" . (strpos($f, '.png') !== false ? ' (size '.strlen($content).' bytes)' : '') . "\n";
        if (strpos($f, 'header3.xml') !== false) {
            $hasAnchor = strpos($content, '<wp:anchor') !== false;
            $hasInline = strpos($content, '<wp:inline') !== false;
            echo "   anchor present: ".($hasAnchor?'YES':'NO')."\n";
            echo "   inline present: ".($hasInline?'YES':'NO')."\n";
        }
    }
}

$zip2->close();
unlink($dst);
?>
