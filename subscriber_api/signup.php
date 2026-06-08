<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'db_config.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->email) && !empty($data->firstName) && !empty($data->lastName)) {
    
    $email = $conn->real_escape_string($data->email);
    $firstName = $conn->real_escape_string($data->firstName);
    $lastName = $conn->real_escape_string($data->lastName);
    $middleName = isset($data->middleName) ? $conn->real_escape_string($data->middleName) : null;
    $suffix = isset($data->suffix) ? $conn->real_escape_string($data->suffix) : null;
    $fullName = trim($firstName . " " . ($middleName ? $middleName . " " : "") . $lastName . ($suffix ? " " . $suffix : ""));
    
    $dob = isset($data->dob) ? $conn->real_escape_string($data->dob) : null;
    $pob = isset($data->pob) ? $conn->real_escape_string($data->pob) : null;
    $gender = isset($data->gender) ? $conn->real_escape_string($data->gender) : null;
    $civilStatus = isset($data->civilStatus) ? $conn->real_escape_string($data->civilStatus) : null;
    $nationality = isset($data->nationality) ? $conn->real_escape_string($data->nationality) : 'Filipino';
    $occupation = isset($data->occupation) ? $conn->real_escape_string($data->occupation) : null;
    
    $phone = isset($data->phone) ? $conn->real_escape_string($data->phone) : null;
    $sourceOfIncome = isset($data->sourceOfIncome) ? $conn->real_escape_string($data->sourceOfIncome) : null;
    $monthlyIncome = isset($data->monthlyIncome) ? floatval($data->monthlyIncome) : 0;
    
    $addressLine = isset($data->houseNo) ? $conn->real_escape_string($data->houseNo) : null;
    $province = isset($data->province) ? $conn->real_escape_string($data->province) : null;
    $city = isset($data->city) ? $conn->real_escape_string($data->city) : null;
    $barangay = isset($data->barangay) ? $conn->real_escape_string($data->barangay) : null;
    $zipCode = isset($data->zipCode) ? $conn->real_escape_string($data->zipCode) : null;
    
    $agentCode = isset($data->agentCode) ? $conn->real_escape_string($data->agentCode) : null;
    $beneficiaries = isset($data->beneficiaries) ? json_encode($data->beneficiaries) : '[]';
    
    // Check if email exists
    $check_query = "SELECT id FROM users WHERE email = '$email'";
    if ($conn->query($check_query)->num_rows > 0) {
        http_response_code(409);
        echo json_encode(["success" => false, "message" => "Email is already registered."]);
        exit();
    }

    // Generate UUIDs
    $userId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000, mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff));
    $subscriberId = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000, mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff));

    // Handle password (optional for Google login, but let's hash if provided)
    $passwordHash = isset($data->password) ? password_hash($data->password, PASSWORD_DEFAULT) : password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

    $conn->begin_transaction();

    try {
        // Insert User
        $user_sql = "INSERT INTO users (id, email, password_hash, role, full_name, is_active) VALUES ('$userId', '$email', '$passwordHash', 'subscriber', '$fullName', 1)";
        $conn->query($user_sql);

        // Insert Subscriber
        $sub_sql = "INSERT INTO subscribers (
            id, account_id, first_name, last_name, middle_name, suffix, 
            dob, pob, gender, civil_status, nationality, occupation, 
            email, phone, source_of_income, monthly_income,
            address_line, province, municipality, barangay, zip_code,
            referred_by, beneficiaries, status
        ) VALUES (
            '$subscriberId', '$userId', '$firstName', '$lastName', '$middleName', '$suffix',
            '$dob', '$pob', '$gender', '$civilStatus', '$nationality', '$occupation',
            '$email', '$phone', '$sourceOfIncome', $monthlyIncome,
            '$addressLine', '$province', '$city', '$barangay', '$zipCode',
            '$agentCode', '$beneficiaries', 'pending'
        )";
        
        if (!$conn->query($sub_sql)) {
            throw new Exception($conn->error);
        }

        $conn->commit();
        
        echo json_encode([
            "success" => true, 
            "message" => "Account created successfully.",
            "user" => [
                "id" => $userId,
                "email" => $email,
                "full_name" => $fullName,
                "role" => "subscriber",
                "status" => "pending"
            ]
        ]);

    } catch (Exception $e) {
        $conn->rollback();
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    }

} else {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Incomplete data. First name, last name, and email are required."]);
}

$conn->close();
?>

