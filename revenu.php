<?php
session_start();

$payment_data = null;
$message = "";

// 1. CHECK FOR PAYMENT DATA IN SESSION
if (isset($_SESSION['last_payment'])) {
    $payment_data = $_SESSION['last_payment'];

    // 2. CHECK IF THIS TRANSACTION HAS ALREADY BEEN PROCESSED/ADDED
    if (!isset($_SESSION['added_to_revenue'])) {
        
        // ------------------ CRITICAL SERVER-SIDE LOGIC ------------------
        // In a live system, this is where you would:
        // ❌ CONNECT TO DATABASE and INSERT the transaction into a 'transactions' table.
        // ❌ SEND CONFIRMATION EMAIL
        // ❌ UPDATE INVENTORY/FULFILL ORDER
        // ----------------------------------------------------------------
        
        // For this demo, we'll confirm it's "processed"
        $message = "✅ Success! The transaction has been recorded as revenue.";

        // 3. SET FLAG: Mark the transaction as processed so a refresh doesn't duplicate the entry
        $_SESSION['added_to_revenue'] = true;

    } else {
        $message = "⚠️ Payment already processed and recorded.";
    }

} else {
    // No payment data found, likely accessed directly
    $message = "❌ Error: No recent payment transaction found.";
}

// Clear the 'last_payment' session data to ensure it's not reused by accident
unset($_SESSION['last_payment']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Revenue Recording - Canteen System</title>
<style>
    body { font-family: "Segoe UI", sans-serif; background: #e9ecef; }
    .container {
        max-width: 500px;
        margin: 50px auto;
        background: white;
        padding: 30px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        text-align: center;
    }
    .status-box {
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
        font-weight: bold;
    }
    .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
    .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    .details p {
        background: #f8f9fa;
        padding: 10px;
        border-radius: 4px;
        text-align: left;
        margin-bottom: 10px;
    }
    .details strong {
        display: inline-block;
        width: 150px;
    }
    .back-btn {
        margin-top: 20px;
        background: #007bff;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }
    .back-btn:hover { background: #0056b3; }
</style>
</head>
<body>

<div class="container">
    <h1>Thank You! Transaction Complete.</h1>
    <div class="status-box <?= (strpos($message, 'Success') !== false ? 'success' : (strpos($message, 'Warning') !== false ? 'warning' : 'error')) ?>">
        <?= htmlspecialchars($message) ?>
    </div>

    <?php if ($payment_data): ?>
        <h2>Order Details</h2>
        <div class="details">
            <p><strong>Product:</strong> <?= htmlspecialchars($payment_data['product_name']) ?></p>
            <p><strong>Amount:</strong> ₱<?= number_format($payment_data['amount'], 2) ?></p>
            <p><strong>Method:</strong> <?= ucfirst(htmlspecialchars($payment_data['payment_method'])) ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars($payment_data['payment_date']) ?></p>
            <p><strong>Status:</strong> <span style="color: green;"><?= strtoupper(htmlspecialchars($payment_data['status'])) ?></span></p>
        </div>
    <?php endif; ?>

    <a href="user.php" class="back-btn">Go Back to User Dashboard</a>
</div>

</body>
</html>