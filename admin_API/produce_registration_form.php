<?php

/**
 * produce_registration_form.php
 * 
 * Specifically fixed for QR codes inside floating Text Boxes.
 */

if (defined('CLI_MODE')) {
    return;
}

header('Content-Type: application/json');
require_once 'db.php';
require_once 'QrCodeGenerator.php';

// Suppress error display to prevent corrupting JSON output
ini_set('display_errors', 0);
error_reporting(E_ALL);

/**
 * Stage 1 — Textbox replacement:
 * This is the critical fix. It detects the Text Box container and replaces 
 * the entire thing with an anchored image to avoid clipping issues.
 */
function replaceQrTextboxWithAnchoredImage(string $xml, string $rId, int $emuSize = 720000): string
{
    // Matches the run containing a drawing with a text box that has QR_CODE.
    // The template uses DrawingML directly (<wps:wsp>) without mc:AlternateContent.
    $pat = '/<w:r\b[^>]*>(?:<w:rPr>.*?<\/w:rPr>)?<w:drawing\b[^>]*>.*?QR_CODE.*?<\/w:drawing><\/w:r>/s';

    return preg_replace_callback($pat, function (array $m) use ($rId, $emuSize): string {
        $block = $m[0];

        // Try to extract the original position (wp:posOffset) so the QR lands where the box was
        $relH = 'page'; $posH = '0'; $relV = 'page'; $posV = '0';
        if (preg_match('/<wp:positionH\s+relativeFrom="([^"]+)"[^>]*>\s*<wp:posOffset>(-?\d+)<\/wp:posOffset>/s', $block, $mH)) {
            $relH = $mH[1]; $posH = $mH[2];
        }
        if (preg_match('/<wp:positionV\s+relativeFrom="([^"]+)"[^>]*>\s*<wp:posOffset>(-?\d+)<\/wp:posOffset>/s', $block, $mV)) {
            $relV = $mV[1]; $posV = $mV[2];
        }

        // Return a fresh anchored image block
        return '<w:r>'
            . '<w:drawing>'
            . '<wp:anchor distT="0" distB="0" distL="0" distR="0" simplePos="0" relativeHeight="251709440" behindDoc="0" locked="0" layoutInCell="1" allowOverlap="1" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing">'
            . '<wp:simplePos x="0" y="0"/>'
            . '<wp:positionH relativeFrom="' . $relH . '"><wp:posOffset>' . $posH . '</wp:posOffset></wp:positionH>'
            . '<wp:positionV relativeFrom="' . $relV . '"><wp:posOffset>' . $posV . '</wp:posOffset></wp:positionV>'
            . '<wp:extent cx="' . $emuSize . '" cy="' . $emuSize . '"/>'
            . '<wp:effectExtent l="0" t="0" r="0" b="0"/><wp:wrapNone/>'
            . '<wp:docPr id="' . rand(1000, 9999) . '" name="QR_Anchored"/>'
            . '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
            . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            .   '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .     '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
            .       '<pic:nvPicPr><pic:cNvPr id="' . rand(1000, 9999) . '" name="QR_Series"/><pic:cNvPicPr/></pic:nvPicPr>'
            .       '<pic:blipFill>'
            .         '<a:blip r:embed="' . $rId . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/>'
            .         '<a:stretch><a:fillRect/></a:stretch>'
            .       '</pic:blipFill>'
            .       '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $emuSize . '" cy="' . $emuSize . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
            .     '</pic:pic>'
            .   '</a:graphicData>'
            . '</a:graphic>'
            . '</wp:anchor>'
            . '</w:drawing>'
            . '</w:r>';
    }, $xml);
}

/**
 * Stage 2 — Defragmentation:
 * Cleans up {{QR_CODE}} in case Word split the text across multiple runs.
 */
function defragmentAndReplace(string $xml, string $placeholder, string $replacement): string
{
    $pat = '/<w:r\b[^>]*>(?:<w:rPr>.*?<\/w:rPr>)?<w:t[^>]*>\{\{<\/w:t><\/w:r>'
         . '(?:(?!<\/?(?:w:p|mc:AlternateContent|w:drawing|w:txbxContent|v:shape)\b).)*?'
         . '<w:r\b[^>]*>(?:<w:rPr>.*?<\/w:rPr>)?<w:t[^>]*>\}\}<\/w:t><\/w:r>/s';

    $xml = preg_replace_callback($pat, function (array $m) use ($placeholder, $replacement): string {
        return (strpos($m[0], 'QR_CODE') !== false) ? $replacement : $m[0];
    }, $xml);

    return str_replace($placeholder, $replacement, $xml);
}

/**
 * Register PNG support in the DOCX manifest.
 */
function ensurePngContentType(ZipArchive $docZip): void
{
    $xmlPath = '[Content_Types].xml';
    $xml = $docZip->getFromName($xmlPath);
    if (!$xml) return;
    if (strpos($xml, 'Extension="png"') === false) {
        $xml = str_replace('</Types>', '<Default Extension="png" ContentType="image/png"/></Types>', $xml);
        $docZip->addFromString($xmlPath, $xml);
    }
}

/**
 * Ensures relationship files (especially for headers/footers) are updated correctly.
 */
function getOrAddRelationship(ZipArchive $docZip, string $xmlPath, string $target): string
{
    $pathParts = explode('/', $xmlPath);
    $filename = array_pop($pathParts);
    $relsFile = implode('/', $pathParts) . '/_rels/' . $filename . '.rels';

    $relsXml = $docZip->getFromName($relsFile);
    if ($relsXml === false) {
        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>';
    }

    if (preg_match('/Target="' . preg_quote($target, '/') . '"\s+Id="([^"]+)"/', $relsXml, $m)) {
        return $m[1];
    }

    $rId = 'rIdQr' . rand(10000, 99999);
    $newRel = '<Relationship Id="' . $rId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="' . $target . '"/>';
    $relsXml = str_replace('</Relationships>', $newRel . '</Relationships>', $relsXml);
    $docZip->addFromString($relsFile, $relsXml);

    return $rId;
}

/**
 * Injects QR PNG into DOCX and performs deep scan for placeholders.
 */
function injectQrCodeIntoDocx(ZipArchive $docZip, string $seriesLabel): void
{
    $qrPng = QrCodeGenerator::generatePng($seriesLabel, 6, 2);
    if (!$qrPng) return;

    $imageTarget = 'media/qr_series.png';
    $docZip->addFromString('word/' . $imageTarget, $qrPng);
    ensurePngContentType($docZip);

    $emuSize = 720000; // 2cm square

    // Deep scan all document parts (body, headers, footers)
    for ($i = 0; $i < $docZip->numFiles; $i++) {
        $name = $docZip->getNameIndex($i);
        if (preg_match('/word\/(document|header|footer)\d*\.xml$/', $name)) {
            $content = $docZip->getFromName($name);
            if (strpos($content, 'QR_CODE') !== false || strpos($content, '{{') !== false) {
                
                $rId = getOrAddRelationship($docZip, $name, $imageTarget);
                
                // First: Replace anchored Text Boxes
                $content = replaceQrTextboxWithAnchoredImage($content, $rId, $emuSize);
                
                // Second: Replace any standard inline runs
                $inlineReplacement = '<w:r><w:drawing><wp:inline distT="0" distB="0" distL="0" distR="0" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing">'
                    . '<wp:extent cx="' . $emuSize . '" cy="' . $emuSize . '"/><wp:docPr id="' . rand(1, 999) . '" name="QR"/>'
                    . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
                    . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
                    . '<pic:blipFill><a:blip r:embed="' . $rId . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
                    . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $emuSize . '" cy="' . $emuSize . '"/></a:xfrm><a:prstGeom prst="rect"/></pic:spPr>'
                    . '</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>';

                $content = defragmentAndReplace($content, '{{QR_CODE}}', $inlineReplacement);
                $docZip->addFromString($name, $content);
            }
        }
    }
}

// ==========================================
// BATCH PROCESSING LOGIC
// ==========================================

$bulk = $_POST['bulk'] ?? 0;

if ($bulk == 1) {
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 25;
    $templatePath = '../uploads/registration_template.docx';
    
    if (!file_exists($templatePath)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Template not found.']); exit;
    }

    $outputDir = '../uploads/generated/';
    if (!is_dir($outputDir)) mkdir($outputDir, 0777, true);

    $stmtMax = $pdo->query("SELECT MAX(series_number) AS max_series FROM registration_forms");
    $maxRow = $stmtMax->fetch();
    $startSeries = ($maxRow && $maxRow['max_series']) ? ($maxRow['max_series'] + 1) : 100001;
    $endSeries = $startSeries + $quantity - 1;

    $zipPath = $outputDir . 'bulk_registration_' . $startSeries . '.zip';
    $bulkZip = new ZipArchive();
    $bulkZip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    $generatedFiles = [];

    for ($s = $startSeries; $s <= $endSeries; $s++) {
        $outPath = $outputDir . 'registration_' . $s . '.docx';
        copy($templatePath, $outPath);

        $doc = new ZipArchive();
        if ($doc->open($outPath) === true) {
            $replacements = [
                '{{SERIES_NUMBER}}' => (string)$s,
                '{{SUBSCRIBER_ID}}' => '', '{{FULL_NAME}}' => '', '{{EMAIL}}' => '', '{{PHONE}}' => ''
            ];

            // Replace standard text in all parts
            for ($i = 0; $i < $doc->numFiles; $i++) {
                $name = $doc->getNameIndex($i);
                if (preg_match('/word\/(document|header|footer)\d*\.xml$/', $name)) {
                    $xml = $doc->getFromName($name);
                    foreach ($replacements as $k => $v) {
                        $xml = str_replace($k, htmlspecialchars($v, ENT_XML1, 'UTF-8'), $xml);
                    }
                    $doc->addFromString($name, $xml);
                }
            }

            injectQrCodeIntoDocx($doc, 'REG-' . $s);
            $doc->close();

            $bulkZip->addFile($outPath, 'registration_' . $s . '.docx');
            $generatedFiles[] = ['series' => $s, 'path' => $outPath];
        }
    }
    $bulkZip->close();

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO registration_forms (subscriber_id, series_number, file_path, status) VALUES (NULL, ?, ?, 'Unused')");
    foreach ($generatedFiles as $f) $stmt->execute([$f['series'], $f['path']]);
    $pdo->commit();

    echo json_encode(['status' => 'success', 'download_url' => str_replace('../', '', $zipPath)]);
    exit;
}

// INDIVIDUAL MODE
$subscriberId = $_POST['subscriber_id'] ?? null;
if ($subscriberId) {
    $stmt = $pdo->prepare("SELECT * FROM subscribers WHERE account_id = ?");
    $stmt->execute([$subscriberId]);
    $sub = $stmt->fetch();
    if (!$sub) { echo json_encode(['status' => 'error', 'message' => 'Subscriber not found']); exit; }

    $stmtMax = $pdo->query("SELECT MAX(series_number) AS max_series FROM registration_forms");
    $maxRow = $stmtMax->fetch();
    $nextS = ($maxRow && $maxRow['max_series']) ? ($maxRow['max_series'] + 1) : 100001;

    $templatePath = '../uploads/registration_template.docx';
    $outPath = '../uploads/generated/registration_' . $nextS . '.docx';
    copy($templatePath, $outPath);

    $doc = new ZipArchive();
    if ($doc->open($outPath) === true) {
        $fullName = trim($sub['first_name'] . ' ' . $sub['last_name']);
        $replacements = [
            '{{SUBSCRIBER_ID}}' => (string)$sub['account_id'],
            '{{FULL_NAME}}' => $fullName,
            '{{EMAIL}}' => $sub['email'],
            '{{PHONE}}' => $sub['contact_number'],
            '{{SERIES_NUMBER}}' => (string)$nextS
        ];

        for ($i = 0; $i < $doc->numFiles; $i++) {
            $name = $doc->getNameIndex($i);
            if (preg_match('/word\/(document|header|footer)\d*\.xml$/', $name)) {
                $xml = $doc->getFromName($name);
                foreach ($replacements as $k => $v) $xml = str_replace($k, htmlspecialchars($v, ENT_XML1, 'UTF-8'), $xml);
                $doc->addFromString($name, $xml);
            }
        }

        injectQrCodeIntoDocx($doc, 'REG-' . $nextS);
        $doc->close();

        $stmt = $pdo->prepare("INSERT INTO registration_forms (subscriber_id, series_number, file_path, status) VALUES (?, ?, ?, 'Used')");
        $stmt->execute([$subscriberId, $nextS, $outPath]);

        echo json_encode(['status' => 'success', 'download_url' => str_replace('../', '', $outPath)]);
    }
}