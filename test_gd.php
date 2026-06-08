<?php
// Inspect what's actually IN a generated DOCX
$src = 'C:/Pridens_trading_co/uploads/registration_template.docx';
$dst = 'C:/Pridens_trading_co/uploads/test_inspect.docx';
copy($src, $dst);

require_once 'admin_API/QrCodeGenerator.php';

// -- Inline defragmentAndReplace (current version)
function defragmentAndReplace(string $xml, string $placeholder, string $replacement): string
{
    $pat = '/<w:r\b[^>]*>(?:<w:rPr>(?:(?!<\/w:rPr>).)*?<\/w:rPr>)?<w:t[^>]*>\{\{<\/w:t><\/w:r>'
         . '(?:(?!<\/?(?:w:p|mc:AlternateContent|w:drawing|w:txbxContent|v:shape)\b).)*?'
         . '<w:r\b[^>]*>(?:<w:rPr>(?:(?!<\/w:rPr>).)*?<\/w:rPr>)?<w:t[^>]*>\}\}<\/w:t><\/w:r>/s';

    $xml = preg_replace_callback($pat, function (array $m) use ($placeholder, $replacement): string {
        preg_match_all('/<w:t[^>]*>(.*?)<\/w:t>/s', $m[0], $texts);
        $combined = implode('', $texts[1]);
        if ($combined === $placeholder) return $replacement;
        return $m[0];
    }, $xml);
    $xml = str_replace($placeholder, $replacement, $xml);
    return $xml;
}

// -- Inline injectQrCodeIntoDocx (current version)
function injectQrCodeIntoDocx(ZipArchive $docZip, string $seriesLabel, string $rId): void
{
    $qrPng = QrCodeGenerator::generatePng($seriesLabel, 6, 2);
    $hasImage = ($qrPng && strlen($qrPng) > 50 && substr($qrPng, 0, 4) === "\x89PNG");

    if ($hasImage) {
        $docZip->addFromString('word/media/qr_series.png', $qrPng);
    }

    if ($hasImage) {
        $relsFiles = [
            'word/_rels/document.xml.rels',
            'word/_rels/header1.xml.rels',
            'word/_rels/header2.xml.rels',
            'word/_rels/header3.xml.rels',
        ];
        $newRel = '<Relationship Id="' . $rId . '" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" '
            . 'Target="media/qr_series.png"/>';

        foreach ($relsFiles as $rf) {
            $relsXml = $docZip->getFromName($rf);
            if ($relsXml === false) {
                $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '</Relationships>';
            }
            if (strpos($relsXml, 'Id="' . $rId . '"') === false) {
                $relsXml = str_replace('</Relationships>', $newRel . '</Relationships>', $relsXml);
                $docZip->addFromString($rf, $relsXml);
            }
        }
    }

    $emuSize = 720000;
    if ($hasImage) {
        $replacement = '<w:r>'
            . '<w:drawing>'
            . '<wp:inline distT="0" distB="0" distL="0" distR="0"'
            . ' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing">'
            . '<wp:extent cx="' . $emuSize . '" cy="' . $emuSize . '"/>'
            . '<wp:effectExtent l="0" t="0" r="0" b="0"/>'
            . '<wp:docPr id="9001" name="QR_Series"/>'
            . '<wp:cNvGraphicFramePr>'
            .   '<a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/>'
            . '</wp:cNvGraphicFramePr>'
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            .   '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .     '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .       '<pic:nvPicPr>'
            .         '<pic:cNvPr id="9001" name="QR_Series"/>'
            .         '<pic:cNvPicPr/>'
            .       '</pic:nvPicPr>'
            .       '<pic:blipFill>'
            .         '<a:blip r:embed="' . $rId . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/>'
            .         '<a:stretch><a:fillRect/></a:stretch>'
            .       '</pic:blipFill>'
            .       '<pic:spPr>'
            .         '<a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $emuSize . '" cy="' . $emuSize . '"/></a:xfrm>'
            .         '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom>'
            .       '</pic:spPr>'
            .     '</pic:pic>'
            .   '</a:graphicData>'
            . '</a:graphic>'
            . '</wp:inline>'
            . '</w:drawing>'
            . '</w:r>';
    } else {
        $replacement = '<w:r><w:t>' . htmlspecialchars($seriesLabel, ENT_XML1, 'UTF-8') . '</w:t></w:r>';
    }

    $targets = [
        'word/document.xml',
        'word/header1.xml', 'word/header2.xml', 'word/header3.xml',
        'word/footer1.xml', 'word/footer2.xml', 'word/footer3.xml',
    ];
    foreach ($targets as $xmlFile) {
        $xmlContent = $docZip->getFromName($xmlFile);
        if ($xmlContent === false) continue;
        if (strpos($xmlContent, 'QR_CODE') === false && strpos($xmlContent, '{{QR') === false) continue;
        $updated = defragmentAndReplace($xmlContent, '{{QR_CODE}}', $replacement);
        if ($updated !== $xmlContent) {
            $docZip->addFromString($xmlFile, $updated);
        }
    }
}

header('Content-Type: text/plain');

$zip = new ZipArchive();
$zip->open($dst);

injectQrCodeIntoDocx($zip, 'REG-900099', 'rId50');
$zip->close();

// Re-open and inspect
$zip2 = new ZipArchive();
$zip2->open($dst);

echo "=== Files in DOCX ===\n";
for ($i = 0; $i < $zip2->count(); $i++) {
    $name = $zip2->getNameIndex($i);
    if (str_contains($name, 'rels') || str_contains($name, 'media')) {
        echo "  $name\n";
    }
}

echo "\n=== word/_rels/header3.xml.rels ===\n";
$h3rels = $zip2->getFromName('word/_rels/header3.xml.rels');
echo ($h3rels !== false ? $h3rels : "FILE NOT FOUND") . "\n";

echo "\n=== word/_rels/document.xml.rels (snippet) ===\n";
$docrels = $zip2->getFromName('word/_rels/document.xml.rels');
echo ($docrels !== false ? substr($docrels, 0, 500) : "FILE NOT FOUND") . "\n";

// Show QR_CODE presence in header3
$h3 = $zip2->getFromName('word/header3.xml');
echo "\n=== header3.xml QR-related snippets ===\n";
$pos = 0;
while (($pos = strpos($h3, 'rId50', $pos)) !== false) {
    $start = max(0, $pos - 80);
    echo "[rId50 at $pos]: " . substr($h3, $start, 200) . "\n\n";
    $pos += 5;
}

// Check media file
$png = $zip2->getFromName('word/media/qr_series.png');
echo "\n=== word/media/qr_series.png ===\n";
echo ($png !== false ? "EXISTS (" . strlen($png) . " bytes)" : "MISSING") . "\n";

$zip2->close();
unlink($dst);
echo "\nDone.\n";
