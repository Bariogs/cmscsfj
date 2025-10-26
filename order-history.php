<?php
session_start();

// Retrieve the last order (if any)
$order = $_SESSION['last_order'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Order History - Canteen Management System</title>
<style>
    body {
        font-family: "Segoe UI", sans-serif;
        background: #f8f9fa;
        margin: 0;
        padding: 0;
    }
    header {
        background: #007bff;
        color: white;
        text-align: center;
        padding: 20px 0;
    }
    .container {
        max-width: 500px;
        margin: 40px auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        padding: 25px;
    }
    h2 {
        text-align: center;
        color: #333;
    }
    .receipt {
        background: #e9f7ef;
        border-left: 5px solid #28a745;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 15px;
    }
    .receipt p {
        margin: 5px 0;
    }
    .back-btn {
        margin-top: 10px;
        background: #6c757d;
        color: white;
        border: none;
        width: 100%;
        padding: 10px;
        border-radius: 8px;
        font-size: 15px;
        cursor: pointer;
    }
    .back-btn:hover {
        background: #5a6268;
    }
</style>
</head>
<body>

<header>
    <h1>📜 Order History</h1>
</header>

<div class="container">
    <?php if ($order): ?>
        <h2>Last Payment Receipt</h2>
        <div class="receipt">
            <p><strong>Receipt No:</strong> <?= htmlspecialchars($order['receipt_no']) ?></p>
            <p><strong>Product:</strong> <?= htmlspecialchars($order['product_name']) ?></p>
            <p><strong>Price:</strong> ₱<?= number_format($order['price'], 2) ?></p>
            <p><strong>Payment Method:</strong> <?= ucfirst($order['payment_method']) ?></p>
            <p><strong>Status:</strong> <?= htmlspecialchars($order['status']) ?></p>
            <p><strong>Payment Date:</strong> <?= htmlspecialchars($order['payment_date']) ?></p>
        </div>
    <?php else: ?>
        <p style="text-align:center;">No recent orders found.</p>
    <?php endif; ?>

    <button class="back-btn" onclick="window.location.href='user.php'">⬅ Back to User</button>
</div>

</body>
</html>
