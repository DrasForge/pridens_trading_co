<?php require_once '../API/security.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Pridens CAS Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="sidebar">
        <h2>Pridens CAS</h2>
        <p>BIR Registered Module</p>
        <hr>
        <ul>
            <li>Dashboard</li>
            <li>Sales Journal</li>
            <li>Z-Reading Reports</li>
            <li>Audit Logs</li>
        </ul>
    </div>
    <div class="main-content">
        <div class="card">
            <h2>Process New Subscription Registration</h2>
            <p>Customer will pay: <strong>PHP 2,500.00</strong> (Reg Fee + 1st Month)</p>
            
            <form id="siForm">
                <input type="hidden" id="csrf" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="text" id="customer" placeholder="Subscriber Name" required style="width: 100%; padding: 10px; margin-bottom: 10px;">
                
                <label>Tender Type:</label>
                <select id="tender" style="width: 100%; padding: 10px; margin-bottom: 20px;">
                    <option value="Cash">Cash</option>
                    <option value="Xendit">Xendit (Online Gateway)</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                </select>

                <button type="button" class="btn-primary" onclick="generateSI()">Post Transaction & Issue SI</button>
            </form>
        </div>

        <div class="card" style="margin-top: 20px;">
            <h3>Today's Sequential Invoices</h3>
            <table id="siTable">
                <thead>
                    <tr>
                        <th>SI Number</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Tender</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- JS will populate this -->
                </tbody>
            </table>
        </div>
    </div>

    <script src="../assets/js/app.js"></script>
</body>
</html>