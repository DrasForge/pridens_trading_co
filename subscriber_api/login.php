<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'db_config.php';

// Get JSON POST data
$data = json_decode(file_get_contents("php://input"));

if (!empty($data->email) && !empty($data->password)) {
    $email = $conn->real_escape_string($data->email);
    $password = $data->password;

    // --- LOGIN AGAINST SUBSCRIBERS TABLE DIRECTLY ---
    $query = "SELECT s.account_id, s.first_name, s.last_name, s.email, s.password_hash, s.subscription_status, s.points, s.p_vouchers, s.joined_date, s.card_theme as user_theme, p.plan_name, p.card_theme as plan_theme 
              FROM subscribers s 
              LEFT JOIN subscription_plans p ON s.plan_id = p.id 
              WHERE s.email = '$email'";
    $result = $conn->query($query);

    if ($result === false) {
        http_response_code(500);
        echo json_encode(["success" => false, "message" => "Database query failed: " . $conn->error]);
        exit();
    }

    if ($result->num_rows > 0) {
        $subscriber = $result->fetch_assoc();
        
        // Ensure they have a password set
        if (!empty($subscriber['password_hash'])) {
            if (password_verify($password, $subscriber['password_hash'])) {
                $fullName = trim($subscriber['first_name'] . " " . $subscriber['last_name']);
                
                // Determine effective theme: user theme first, then plan theme
                $effectiveThemeStr = !empty($subscriber['user_theme']) ? $subscriber['user_theme'] : $subscriber['plan_theme'];
                $theme = null;
                if (!empty($effectiveThemeStr)) {
                    $theme = json_decode($effectiveThemeStr, true);
                }

                echo json_encode([
                    "success" => true,
                    "message" => "Login successful.",
                    "user" => [
                        "id" => $subscriber['account_id'],
                        "email" => $subscriber['email'],
                        "role" => "subscriber",
                        "full_name" => $fullName,
                        "first_name" => $subscriber['first_name'],
                        "status" => $subscriber['subscription_status'],
                        "points" => (int)$subscriber['points'],
                        "p_vouchers" => (int)$subscriber['p_vouchers'],
                        "joined_date" => $subscriber['joined_date'],
                        "plan_name" => $subscriber['plan_name'] ?? 'BASIC SUBSCRIBER',
                        "card_theme" => $theme
                    ]
                ]);
            } else {
                http_response_code(401);
                echo json_encode(["success" => false, "message" => "Invalid password."]);
            }
        } else {
            http_response_code(403);
            echo json_encode(["success" => false, "message" => "Your account has not been fully setup. No password is set."]);
        }
    } else {
        http_response_code(404);
        echo json_encode(["success" => false, "message" => "Email not recognized. You are not a registered subscriber."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Incomplete data. Please provide email and password."]);
}

$conn->close();
?>
