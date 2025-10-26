<?php
// order-confirmation.php - Order Confirmation Page
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if order_id is provided
if (!isset($_GET['order_id'])) {
    header("Location: menu.php");
    exit();
}

require_once 'config.php';

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id']);

// Get order details
$sql = "SELECT o.*, u.name as customer_name, u.email, u.contact 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: menu.php");
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();

// Get order items
$sql = "SELECT oi.*, mi.name, mi.image 
        FROM order_items oi 
        JOIN menu_items mi ON oi.menu_item_id = mi.id 
        WHERE oi.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order_items = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Canteen Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f4f7f9;
            color: #1f2937;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .confirmation-container {
            max-width: 800px;
            width: 100%;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            padding: 50px;
            text-align: center;
        }

        .success-icon {
            width: 100px;
            height: 100px;
            background: #10b981;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            font-size: 60px;
            animation: scaleIn 0.5s ease-out;
        }

        @keyframes scaleIn {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }

        h1 {
            color: #10b981;
            font-size: 2.5em;
            margin-bottom: 15px;
        }

        .order-number {
            font-size: 1.3em;
            color: #6b7280;
            margin-bottom: 30px;
        }

        .order-number span {
            color: #1d4ed8;
            font-weight: 700;
        }

        .order-details {
            background: #f9fafb;
            padding: 30px;
            border-radius: 8px;
            margin: 30px 0;
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #6b7280;
        }

        .detail-value {
            color: #1f2937;
        }

        .order-items {
            margin: 30px 0;
        }

        .order-items h3 {
            color: #1d4ed8;
            margin-bottom: 20px;
            text-align: left;
        }

        .order-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
            margin-bottom: 10px;
            text-align: left;
        }

        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .item-details {
            flex: 1;
        }

        .item-details h4 {
            margin-bottom: 5px;
            font-size: 1em;
        }

        .item-details p {
            color: #6b7280;
            font-size: 0.9em;
        }

        .total-amount {
            font-size: 1.8em;
            font-weight: 700;
            color: #10b981;
            margin: 30px 0;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 50px;
            font-size: 1.05em;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-block;
        }

        .btn-primary {
            background: #1d4ed8;
            color: white;
        }

        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #10b981;
            color: white;
        }

        .btn-secondary:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        .status-badge {
            display: inline-block;
            padding: 8px 20px;
            background: #fef3c7;
            color: #92400e;
            border-radius: 50px;
            font-weight: 600;
            margin: 20px 0;
        }

        @media (max-width: 768px) {
            .confirmation-container {
                padding: 30px 20px;
            }

            h1 {
                font-size: 2em;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }

            .order-item {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
        }
    </style>
</head>
<body>

<div class="confirmation-container">
    <div class="success-icon">✓</div>
    
    <h1>Order Placed Successfully!</h1>
    
    <p class="order-number">
        Order Number: <span>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
    </p>

    <span class="status-badge">
        <?php echo ucfirst($order['status']); ?>
    </span>

    <div class="order-details">
        <div class="detail-row">
            <span class="detail-label">Customer Name:</span>
            <span class="detail-value"><?php echo htmlspecialchars($order['customer_name']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Email:</span>
            <span class="detail-value"><?php echo htmlspecialchars($order['email']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Contact:</span>
            <span class="detail-value"><?php echo htmlspecialchars($order['contact']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Payment Method:</span>
            <span class="detail-value"><?php echo htmlspecialchars($order['payment_method']); ?></span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Order Date:</span>
            <span class="detail-value"><?php echo date('F d, Y - h:i A', strtotime($order['order_date'])); ?></span>
        </div>
    </div>

    <div class="order-items">
        <h3>Order Items</h3>
        <?php foreach ($order_items as $item): ?>
        <div class="order-item">
            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                 onerror="this.src='images/default-food.png'">
            <div class="item-details">
                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                <p>₱<?php echo number_format($item['price'], 2); ?> × <?php echo $item['quantity']; ?> = 
                   ₱<?php echo number_format($item['subtotal'], 2); ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="total-amount">
        Total: ₱<?php echo number_format($order['total_amount'], 2); ?>
    </div>

    <p style="color: #6b7280; margin: 20px 0;">
        Thank you for your order! You will receive a confirmation email shortly.
        Please proceed to the canteen counter to pick up your order.
    </p>

    <div class="action-buttons">
        <a href="order-history.php" class="btn btn-primary">View Order History</a>
        <a href="menu.php" class="btn btn-secondary">Continue Shopping</a>
    </div>
</div>


<script>
// Prevent going back to checkout after successful order
window.history.pushState(null, "", window.location.href);        
window.onpopstate = function() {
    window.history.pushState(null, "", window.location.href);
};
</script>

</body>