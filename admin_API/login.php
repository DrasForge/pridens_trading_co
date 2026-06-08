<?php
// admin_API/login.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-TOKEN');

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

// Unified Input Mapping
$username = $input['username'] ?? ($input['email'] ?? '');
$password = $input['password'] ?? '';
$isApp = isset($input['email']); // Mobile app sends 'email' instead of 'username'

// DEBUG LOGGING
$debug_log = __DIR__ . '/login_debug.log';
file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Login Attempt: isApp=" . ($isApp ? 'true' : 'false') . ", username=" . $username . "\n", FILE_APPEND);
file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Input Keys: " . implode(', ', array_keys($input ?: [])) . "\n", FILE_APPEND);

// CSRF check (only for web admin)
if (!$isApp) {
    $csrf_token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? '');
    if (empty($csrf_token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token']);
        exit();
    }
}

if (empty($username) || empty($password)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Credentials required']);
    exit();
}

require_once 'db.php';

try {
    if ($isApp) {
        // --- SUBSCRIBER LOGIN ---
        $stmt = $pdo->prepare("
            SELECT s.*, u.password_hash, u.passkey, p.plan_name, p.card_theme as plan_theme, s.card_theme as user_theme
            FROM subscribers s
            JOIN subscriber_user u ON s.account_id = u.account_id
            LEFT JOIN subscription_plans p ON s.plan_id = p.id
            WHERE s.email = ?
        ");
        $stmt->execute([$username]);
        $subscriber = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($subscriber) {
            if (password_verify($password, $subscriber['password_hash'])) {
                $fullName = trim($subscriber['first_name'] . ' ' . $subscriber['last_name']);
                
                // Fetch Latest Billing Status
                $billingStmt = $pdo->prepare("SELECT status, billing_month FROM subscriber_billing_history WHERE account_id = ? ORDER BY id DESC LIMIT 1");
                $billingStmt->execute([$subscriber['account_id']]);
                $billing = $billingStmt->fetch(PDO::FETCH_ASSOC);

                $paymentStatus = "Paid";
                $billingDay = (int)($subscriber['billing_day'] ?? 1);
                $today = (int)date('d');
                $currentMonth = date('F Y');

                $daysUntilDue = $billingDay - $today;

                if ($billing && $billing['status'] === 'Overdue') {
                    $paymentStatus = "Overdue";
                } else if ($billing && $billing['status'] === 'Paid' && $billing['billing_month'] === $currentMonth) {
                    $paymentStatus = "Paid";
                } else {
                    if ($today > $billingDay) {
                        $paymentStatus = "Overdue";
                    } else if ($today == $billingDay) {
                        $paymentStatus = "Due Today";
                    } else {
                        if ($daysUntilDue <= 7) {
                            $paymentStatus = "Incoming";
                        } else {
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

                // Effective theme logic
                $theme = $subscriber['user_theme'] ?: $subscriber['plan_theme'];
                if ($theme && is_string($theme)) {
                    $theme = json_decode($theme, true);
                }

                // Log security event
                $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
                $logStmt = $pdo->prepare("INSERT INTO subscriber_security_logs (account_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
                $logStmt->execute([$subscriber['account_id'], 'Login', 'Successful login from mobile app', $ip]);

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
                        "first_name" => $subscriber['first_name'],
                        "last_name" => $subscriber['last_name'],
                        "avatar_url" => $subscriber['avatar_url'],
                        "contact_number" => $subscriber['contact_number'],
                        "address_house_street" => $subscriber['address_house_street'],
                        "address_region" => $subscriber['address_region'],
                        "address_city" => $subscriber['address_city'],
                        "address_barangay" => $subscriber['address_barangay'],
                        "is_email_verified" => $subscriber['is_email_verified'],
                        "status" => $subscriber['subscription_status'],
                        "payment_status" => $paymentStatus,
                        "billing_day" => $billingDay,
                        "plan_name" => $subscriber['plan_name'] ?? 'BASIC SUBSCRIBER',
                        "card_theme" => $theme,
                        "has_passkey" => !empty($subscriber['passkey'])
                    ]
                ]);
            } else {
                file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Login Failed: Password mismatch for email: " . $username . "\n", FILE_APPEND);
                http_response_code(401);
                echo json_encode(["success" => false, "message" => "Invalid email or password"]);
            }
        } else {
            file_put_contents($debug_log, date('[Y-m-d H:i:s] ') . "Login Failed: User not found for email: " . $username . "\n", FILE_APPEND);
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Invalid email or password"]);
        }
    } else {
        // --- ADMIN LOGIN ---
        $stmt = $pdo->prepare('SELECT id, username, password_hash, first_name, last_name FROM admins WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_full_name'] = trim(($admin['first_name'] ?? '') . ' ' . ($admin['last_name'] ?? '')) ?: $admin['username'];
            
            echo json_encode(['status' => 'success', 'message' => 'Login successful', 'redirect' => 'dashboard.html']);
        } else {
            http_response_code(401);
            echo json_encode(['status' => 'error', 'message' => 'Invalid username or password']);
        }
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database error occurred.']);
}
?>
