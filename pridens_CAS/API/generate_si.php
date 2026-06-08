<?php
require_once 'security.php';
header('Content-Type: application/json');

$db = new PDO("mysql:host=localhost;dbname=pridens_cas_db", "root", "");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf($_POST['csrf_token'])) {
        die(json_encode(['error' => 'CSRF Token Mismatch']));
    }

    $db->beginTransaction();
    try {
        // 1. Get Next Sequential SI Number
        $stmt = $db->query("SELECT MAX(id) FROM cas_invoices");
        $next_id = ($stmt->fetchColumn() ?: 0) + 1;
        $si_number = "PRIDENS-" . str_pad($next_id, 7, "0", STR_PAD_LEFT);

        // 2. Calculations
        $gross = $_POST['total_amount'];
        $vatable = round($gross / 1.12, 2);
        $vat = $gross - $vatable;

        // 3. Insert Header
        $ins = $db->prepare("INSERT INTO cas_invoices (si_number, customer_name, tender_type, gross_amount, vatable_sales, vat_amount, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->execute([$si_number, $_POST['customer'], $_POST['tender'], $gross, $vatable, $vat, 'Admin_User']);
        $invoice_id = $db->lastInsertId();

        // 4. Insert Items (Registration + 1st Month)
        $items = json_decode($_POST['items'], true);
        $item_stmt = $db->prepare("INSERT INTO cas_invoice_items (invoice_id, description, amount) VALUES (?, ?, ?)");
        foreach ($items as $item) {
            $item_stmt->execute([$invoice_id, $item['name'], $item['price']]);
        }

        // 5. Audit Log
        log_audit($db, "Generated SI: $si_number for $gross pesos via " . $_POST['tender']);

        $db->commit();
        echo json_encode(['status' => 'success', 'si_number' => $si_number]);

    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
}