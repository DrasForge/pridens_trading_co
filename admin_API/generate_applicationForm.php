<?php
// 1. Headers & Debugging
header("Access-Control-Allow-Origin: *");
error_reporting(E_ALL);
ini_set('display_errors', 1);

use setasign\Fpdi\Tcpdf\Fpdi;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/db.php'; 

if (!isset($pdo)) {
    header('Content-Type: application/json');
    die(json_encode(['status' => 'error', 'message' => 'Database connection failed.']));
}

// --- HELPER: GET NEXT SERIAL (PTCF-01-XXXX) ---
function getNextSerialNumber($pdo) {
    $prefix = "PTCF-01-";
    $stmt = $pdo->prepare("SELECT form_series_id FROM subscriber_forms WHERE form_series_id LIKE :prefix ORDER BY form_series_id DESC LIMIT 1");
    $stmt->execute(['prefix' => $prefix . '%']);
    $lastId = $stmt->fetchColumn();
    
    if ($lastId) {
        $number = (int)substr($lastId, -4);
        $nextNumber = $number + 1;
    } else {
        $nextNumber = 1;
    }
    return $prefix . str_pad($nextNumber, 4, "0", STR_PAD_LEFT);
}

// --- ACTION 1: REAL-TIME ELIGIBILITY CHECK (GET) ---
if (isset($_GET['check_agent'])) {
    header('Content-Type: application/json');
    $agentId = $_GET['check_agent'];
    try {
        // 1. Verify Agent Exists
        $stmt = $pdo->prepare("SELECT first_name, last_name FROM agents WHERE agent_id = ?");
        $stmt->execute([$agentId]);
        $agent = $stmt->fetch();
        
        if (!$agent) {
            echo json_encode(['status' => 'error', 'message' => 'Agent ID not found.']);
            exit;
        }

        

        // 2. LOGIC: Count Unused Forms
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subscriber_forms WHERE agent_id = ? AND form_status = 'unused'");
        $stmt->execute([$agentId]);
        $unusedCount = (int)$stmt->fetchColumn();

        // 3. LOGIC: Eligibility Rule (Unused must be <= 5)
        if ($unusedCount > 5) {
            echo json_encode([
                'status' => 'error', 
                'message' => "Ineligible: You still have $unusedCount unused forms. Please use them until you have 5 or fewer remaining before requesting more."
            ]);
            exit;
        }

        echo json_encode([
            'status' => 'success', 
            'name' => $agent['first_name'] . ' ' . $agent['last_name'], 
            'message' => "Eligible to request. (Current unused forms: $unusedCount)"
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

// --- ACTION 1.5: LEDGER LIST (GET) ---
if (isset($_GET['ledger'])) {
    header('Content-Type: application/json');
    try {
        // Return recent rows from subscriber_forms (existing table)
        // Some installs use form_series_id as the primary key instead of an auto-increment `id` column.
        // Select only the existing columns from `subscriber_forms` to avoid unknown-column errors.
        $stmt = $pdo->prepare("SELECT form_series_id, account_id, agent_id, form_status, date_generated, generated_by FROM subscriber_forms ORDER BY date_generated DESC LIMIT 200");
        $stmt->execute();
        $rows = $stmt->fetchAll();

        echo json_encode(['status' => 'success', 'data' => $rows]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

// --- ACTION 2: PDF GENERATION (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $agentId = $_POST['agentId'];
    $quantity = (int)$_POST['quantity'];
    $adminId = 1; // Replace with $_SESSION['admin_id'] if available
    $templatePath = __DIR__ . '/template.pdf'; 

    // Server-side validation
    if ($quantity < 1 || $quantity > 10) {
        header('Content-Type: application/json');
        die(json_encode(['status' => 'error', 'message' => 'You can only request between 1 and 10 forms at a time.']));
    }

    if (!file_exists($templatePath)) {
        header('Content-Type: application/json');
        die(json_encode(['status' => 'error', 'message' => 'template.pdf missing.']));
    }

    $pdf = new Fpdi('P', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);

    try {
        $pdo->beginTransaction();

        // Ensure ledger table exists (idempotent)
        $pdo->exec("CREATE TABLE IF NOT EXISTS form_generation_ledger (
            id INT AUTO_INCREMENT PRIMARY KEY,
            agent_id VARCHAR(64) NOT NULL,
            generated_by INT NULL,
            quantity INT NOT NULL,
            first_serial VARCHAR(64) NULL,
            last_serial VARCHAR(64) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Re-verify eligibility one last time before processing
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM subscriber_forms WHERE agent_id = ? AND form_status = 'unused'");
        $stmt->execute([$agentId]);
        if ($stmt->fetchColumn() > 5) {
            throw new Exception("Request blocked: Unused form limit exceeded.");
        }

        $pageCount = $pdf->setSourceFile($templatePath);

        // capture first serial for ledger (will be the first generated)
        $firstSerial = null;
        $lastSerial = null;

        for ($i = 0; $i < $quantity; $i++) {
            $currentSN = getNextSerialNumber($pdo);

            if ($firstSerial === null) { $firstSerial = $currentSN; }
            $lastSerial = $currentSN;

            // 1. DB Insert into subscriber_forms
            $insert = $pdo->prepare("INSERT INTO subscriber_forms (form_series_id, agent_id, generated_by, form_status) VALUES (?, ?, ?, 'unused')");
            $insert->execute([$currentSN, $agentId, $adminId]);

            // 2. QR Gen (Temp File Method)
            $qrCode = QrCode::create($currentSN)->setSize(300)->setMargin(0);
            $writer = new PngWriter();
            $tempPath = __DIR__ . '/temp_qr_' . bin2hex(random_bytes(5)) . '.png';
            $writer->write($qrCode)->saveToFile($tempPath);

            // 3. PDF Gen
            for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
                $tplIdx = $pdf->importPage($pageNo);
                $pdf->AddPage();
                $pdf->useTemplate($tplIdx, 0, 0, 210);

                if ($pageNo === 1) {
                    $pdf->SetFont('helvetica', '', 7);
                    $pdf->SetXY(157, 5); 
                    $pdf->Cell(35, 6, $currentSN, 0, 0, 'C');
                    $pdf->Image($tempPath, 190, 6, 15, 15, 'PNG');
                }
            }
            if (file_exists($tempPath)) { unlink($tempPath); }
        }

        // Insert a single ledger row summarizing this generation request
        $ledger = $pdo->prepare("INSERT INTO form_generation_ledger (agent_id, generated_by, quantity, first_serial, last_serial) VALUES (?, ?, ?, ?, ?)");
        $ledger->execute([$agentId, $adminId, $quantity, $firstSerial, $lastSerial]);

        $pdo->commit();
        ob_end_clean();
        header('Content-Type: application/pdf');
        $pdf->Output('Forms_' . $agentId . '.pdf', 'I');
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}