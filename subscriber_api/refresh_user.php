<?php
// Disable error reporting to prevent HTML leakage
error_reporting(0);
ini_set('display_errors', 0);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

try {
    require_once 'db_config.php';

    // If db_config.php failed but didn't die, check $conn
    if (!isset($conn) || $conn->connect_error) {
        throw new Exception("Database connection failed");
    }

    $data = json_decode(file_get_contents("php://input"));

    if (!empty($data->account_id)) {
        $accountId = $conn->real_escape_string($data->account_id);

        $query = "SELECT s.account_id, s.first_name, s.last_name, s.email, s.subscription_status, s.points, s.p_vouchers, s.joined_date, s.card_theme as user_theme, p.plan_name, p.card_theme as plan_theme 
                  FROM subscribers s 
                  LEFT JOIN subscription_plans p ON s.plan_id = p.id 
                  WHERE s.account_id = '$accountId'";
        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            $subscriber = $result->fetch_assoc();
            $fullName = trim($subscriber['first_name'] . " " . $subscriber['last_name']);
            
            $effectiveThemeStr = !empty($subscriber['user_theme']) ? $subscriber['user_theme'] : $subscriber['plan_theme'];
            $theme = null;
            if (!empty($effectiveThemeStr)) {
                $theme = json_decode($effectiveThemeStr, true);
            }

            echo json_encode([
                "success" => true,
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
            echo json_encode(["success" => false, "message" => "Subscriber not found."]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Account ID is required."]);
    }

    if (isset($conn)) {
        $conn->close();
    }

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
