<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!empty($data['email']) && !empty($data['password']) && !empty($data['firstName']) && !empty($data['lastName'])) {
    
    $email = $data['email'];
    $password = $data['password'];
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $firstName = $data['firstName'];
    $lastName = $data['lastName'];
    $fullName = trim($firstName . ' ' . $lastName);
    
    // Check if email exists
    $stmtCheck = $pdo->prepare("SELECT account_id FROM subscriber_user WHERE email = ?");
    $stmtCheck->execute([$email]);
    if ($stmtCheck->rowCount() > 0) {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "Email is already registered."]);
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Generate unique Account ID: PR-XXXXXXX
        $stmtId = $pdo->query("SELECT account_id FROM subscribers WHERE account_id REGEXP '^PR-[0-9]+$' ORDER BY CAST(SUBSTRING(account_id, 4) AS UNSIGNED) DESC LIMIT 1");
        $lastId = $stmtId->fetchColumn();
        $nextNum = 1;
        if ($lastId && preg_match('/PR-(\d+)/', $lastId, $matches)) {
            $nextNum = intval($matches[1]) + 1;
        }
        $newAccountId = 'PR-' . str_pad($nextNum, 7, '0', STR_PAD_LEFT);

        // Map inputs
        $referralCode = $data['agentCode'] ?? null;
        $middleName = $data['middleName'] ?? null;
        $suffix = $data['suffix'] ?? null;
        $dob = $data['dob'] ?? null;
        $pob = $data['pob'] ?? null;
        $gender = $data['gender'] ?? null;
        $civilStatus = $data['civilStatus'] ?? null;
        $nationality = $data['nationality'] ?? 'Filipino';
        $occupation = $data['occupation'] ?? null;
        $sourceOfIncome = $data['sourceOfIncome'] ?? null;
        $monthlyIncome = $data['monthlyIncome'] ?? null;
        $phone = $data['phone'] ?? null;
        $houseNo = $data['houseNo'] ?? null;
        $province = $data['province'] ?? null;
        $city = $data['city'] ?? null;
        $barangay = $data['barangay'] ?? null;
        $zipCode = $data['zipCode'] ?? null;
        $initials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
        
        // Mobile registration doesn't have a plan yet, so it's a basic account setup
        $plan_id = null;
        $insurance_status = 'N/A';
        $billing_day = null;
        $si_number = 'PRE-REG-' . time(); // Pre-registration dummy SI
        
        $source = $data['source'] ?? null;
        $is_email_verified = ($source === 'google') ? 1 : 0;

        $sqlSub = "INSERT INTO subscribers (
            account_id, referral_code, last_name, first_name, middle_name, suffix,
            date_of_birth, place_of_birth, gender, civil_status, nationality,
            occupation, source_of_income, monthly_income, email, contact_number,
            address_house_street, address_region, address_city, address_barangay, address_zip_code,
            privacy_policy_ack, sales_invoice_number, plan_id, billing_day, subscription_status, insurance_status, joined_date, avatar_initials, is_email_verified
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, 'Pending', ?, CURDATE(), ?, ?)";

        $stmtSub = $pdo->prepare($sqlSub);
        $stmtSub->execute([
            $newAccountId, $referralCode, $lastName, $firstName, $middleName, $suffix,
            $dob, $pob, $gender, $civilStatus, $nationality,
            $occupation, $sourceOfIncome, $monthlyIncome, $email, $phone,
            $houseNo, $province, $city, $barangay, $zipCode,
            $si_number, $plan_id, $billing_day, $insurance_status, $initials, $is_email_verified
        ]);

        // Create Authentication Account in subscriber_user
        $stmtUser = $pdo->prepare("INSERT INTO subscriber_user (account_id, email, password_hash) VALUES (?, ?, ?)");
        $stmtUser->execute([$newAccountId, $email, $passwordHash]);

        // Insert Beneficiaries
        if (!empty($data['beneficiaries']) && is_array($data['beneficiaries'])) {
            $stmtBen = $pdo->prepare("INSERT INTO subscriber_beneficiary (account_id, full_name, date_of_birth, relation, contact_number) VALUES (?, ?, ?, ?, ?)");
            foreach ($data['beneficiaries'] as $ben) {
                if (empty($ben['name'])) continue;
                $stmtBen->execute([
                    $newAccountId,
                    $ben['name'],
                    $ben['dob'],
                    $ben['relation'],
                    $ben['phone'] ?? ''
                ]);
            }
        }

        $pdo->commit();
        
        echo json_encode([
            "success" => true, 
            "message" => "Account created successfully.",
            "user" => [
                "id" => $newAccountId,
                "account_id" => $newAccountId,
                "email" => $email,
                "full_name" => $fullName,
                "role" => "subscriber",
                "status" => "Pending",
                "is_email_verified" => (bool)$is_email_verified
            ]
        ]);

    } catch (PDOException $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Incomplete data. First name, last name, email, and password are required."]);
}
?>
