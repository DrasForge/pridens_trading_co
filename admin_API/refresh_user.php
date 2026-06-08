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

        $query = "SELECT s.account_id, s.first_name, s.last_name, s.email, s.avatar_url, s.subscription_status, s.points, s.p_vouchers, s.joined_date, s.card_theme as user_theme, s.billing_day, s.is_email_verified, p.plan_name, p.card_theme as plan_theme, su.passkey 
                  FROM subscribers s 
                  LEFT JOIN subscription_plans p ON s.plan_id = p.id 
                  LEFT JOIN subscriber_user su ON s.account_id = su.account_id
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

            // Fetch Latest Billing Status
            $billingQuery = "SELECT status, billing_month FROM subscriber_billing_history 
                             WHERE account_id = '$accountId' 
                             ORDER BY id DESC LIMIT 1";
            $billingResult = $conn->query($billingQuery);
            $billing = $billingResult ? $billingResult->fetch_assoc() : null;

            $paymentStatus = "Paid"; // Default good standing
            $billingDay = (int)$subscriber['billing_day'];
            $today = (int)date('d');
            $currentMonth = date('F Y');

            $daysUntilDue = $billingDay - $today;

            if ($billing && $billing['status'] === 'Overdue') {
                $paymentStatus = "Overdue";
            } else if ($billing && $billing['status'] === 'Paid' && $billing['billing_month'] === $currentMonth) {
                // Already paid for this current month
                $paymentStatus = "Paid";
            } else {
                // Has NOT paid for the current month (either pending, or last paid was a previous month)
                if ($today > $billingDay) {
                    $paymentStatus = "Overdue"; // Passed the billing day without paying this month
                } else if ($today == $billingDay) {
                    $paymentStatus = "Due Today";
                } else {
                    // Today is before the billing day
                    if ($daysUntilDue <= 7) {
                        $paymentStatus = "Incoming";
                    } else {
                        // More than 7 days away, still considered in good standing for now
                        $paymentStatus = "Paid"; 
                    }
                }
            }

            // Calculate Exact Next Payment Date and Days Left
            $todayDate = new DateTime();
            $todayDate->setTime(0,0,0);
            
            $nextPaymentDate = new DateTime();
            $nextPaymentDate->setTime(0,0,0);
            $lastDayOfMonth = (int)$nextPaymentDate->format('t');
            $targetDay = $billingDay > $lastDayOfMonth ? $lastDayOfMonth : $billingDay;
            $nextPaymentDate->setDate((int)$nextPaymentDate->format('Y'), (int)$nextPaymentDate->format('m'), $targetDay);

            if ($billing && $billing['status'] === 'Paid' && $billing['billing_month'] === $currentMonth) {
                $nextPaymentDate->modify('+1 month');
                $lastDayOfNextMonth = (int)$nextPaymentDate->format('t');
                $targetDayNext = $billingDay > $lastDayOfNextMonth ? $lastDayOfNextMonth : $billingDay;
                $nextPaymentDate->setDate((int)$nextPaymentDate->format('Y'), (int)$nextPaymentDate->format('m'), $targetDayNext);
            }

            $interval = $todayDate->diff($nextPaymentDate);
            $daysLeftRaw = (int)$interval->format('%R%a');
            
            if ($daysLeftRaw < 0) {
                $daysLeftText = "Overdue by " . abs($daysLeftRaw) . " days";
            } else if ($daysLeftRaw == 0) {
                $daysLeftText = "Due Today";
            } else {
                $daysLeftText = $daysLeftRaw . " days left";
            }

            echo json_encode([
                "success" => true,
                "user" => [
                    "id" => $subscriber['account_id'],
                    "email" => $subscriber['email'],
                    "role" => "subscriber",
                    "full_name" => $fullName,
                    "first_name" => $subscriber['first_name'],
                    "avatar_url" => $subscriber['avatar_url'],
                    "status" => $subscriber['subscription_status'],
                    "insurance_status" => $subscriber['insurance_status'],
                    "plan_name" => $subscriber['plan_name'],
                    "billing_day" => $subscriber['billing_day'],
                    "payment_status" => $paymentStatus,
                    "next_payment_date" => $nextPaymentDate->format('M j, Y'),
                    "days_left_text" => $daysLeftText,
                    "payment_status" => $paymentStatus,
                    "billing_day" => $billingDay,
                    "points" => (int)$subscriber['points'],
                    "p_vouchers" => (int)$subscriber['p_vouchers'],
                    "joined_date" => $subscriber['joined_date'],
                    "plan_name" => $subscriber['plan_name'] ?? 'BASIC SUBSCRIBER',
                    "card_theme" => $theme,
                    "is_email_verified" => (bool)$subscriber['is_email_verified'],
                    "has_passkey" => !empty($subscriber['passkey'])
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
