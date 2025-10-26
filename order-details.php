<?php
// order-details.php - Detailed Order View
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if order_id is provided
if (!isset($_GET['order_id'])) {
    header("Location: order-history.php");
    exit();
}

require_once 'config.php';

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id']);

// Get order details
$sql = "SELECT o.* FROM orders o WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: order-history.php");
    exit();
}

$order = $result->fetch_assoc();
$stmt->close();

// Get order items with details
$sql = "SELECT oi.*, mi.name, mi.image, mi.description 
        FROM order_items oi 
        JOIN menu_items mi ON oi.menu_item_id = mi.id 
        WHERE oi.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();
$order_items = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get user info
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['email'];
$user_contact = $_SESSION['contact'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Canteen Management System</title>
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
        }

        .header {
            background-color: #ffffff;
            padding: 15px 50px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 999;
        }

        .logo {
            font-size: 1.8em;
            font-weight: 800;
            color: #1d4ed8;
            text-decoration: none;
        }

        .header-link {
            text-decoration: none;
            padding: 10px 20px;
            background-color: #10b981;
            color: white;
            border-radius: 50px;
            font-weight: 600;
            transition: all 0.2s;
        }

        .header-link:hover {
            background-color: #059669;
        }

        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-title {
            text-align: center;
            color: #3b82f6;
            font-size: 2.2em;
            margin-bottom: 10px;
        }

        .order-number {
            text-align: center;
            font-size: 1.3em;
            color: #6b7280;
            margin-bottom: 30px;
        }

        .order-number span {
            color: #1d4ed8;
            font-weight: 700;
        }

        .status-banner {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
            text-align: center;
        }

        .status-badge {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1.1em;
        }

        .status-pending { background: #fef3c7; color: #92400e; }
        .status-confirmed { background: #dbeafe; color: #1e40af; }
        .status-preparing { background: #fce7f3; color: #9f1239; }
        .status-ready { background: #d1fae5; color: #065f46; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        .section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .section h3 {
            color: #1d4ed8;
            margin-bottom: 20px;
            font-size: 1.3em;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #6b7280;
        }

        .info-value {
            color: #1f2937;
            text-align: right;
        }

        .items-section {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .items-section h3 {
            color: #1d4ed8;
            margin-bottom: 20px;
            font-size: 1.3em;
        }

        .order-item {
            display: flex;
            gap: 20px;
            padding: 20px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 15px;
            transition: all 0.2s;
        }

        .order-item:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .order-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
        }

        .item-info {
            flex: 1;
        }

        .item-info h4 {
            margin-bottom: 8px;
            color: #1f2937;
        }

        .item-info .description {
            color: #6b7280;
            font-size: 0.9em;
            margin-bottom: 10px;
        }

        .item-pricing {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .item-pricing .price {
            color: #10b981;
            font-weight: 600;
        }

        .item-pricing .quantity {
            color: #6b7280;
            font-size: 0.95em;
        }

        .total-section {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
        }

        .total-row.grand-total {
            font-size: 1.5em;
            font-weight: 700;
            color: #10b981;
            border-top: 2px solid #e5e7eb;
            padding-top: 15px;
            margin-top: 10px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 50px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s;
            font-size: 1.05em;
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

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .order-item {
                flex-direction: column;
                text-align: center;
            }

            .order-item img {
                margin: 0 auto;
            }

            .item-pricing {
                flex-direction: column;
                gap: 10px;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <a href="user.php" class="logo">Canteen 🍴</a>
    <a href="order-history.php" class="header-link">← Back to Orders</a>
</div>

<div class="container">
    <h1 class="page-title">Order Details</h1>
    <p class="order-number">
        Order Number: <span>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></span>
    </p>

    <div class="status-banner">
        <span class="status-badge status-<?php echo $order['status']; ?>">
            Status: <?php echo ucfirst($order['status']); ?>
        </span>
    </div>

    <div class="content-grid">
        <div class="section">
            <h3>Customer Information</h3>
            <div class="info-row">
                <span class="info-label">Name:</span>
                <span class="info-value"><?php echo htmlspecialchars($user_name); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Email:</span>
                <span class="info-value"><?php echo htmlspecialchars($user_email); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Contact:</span>
                <span class="info-value"><?php echo htmlspecialchars($user_contact); ?></span>
            </div>
        </div>

        <div class="section">
            <h3>Order Information</h3>
            <div class="info-row">
                <span class="info-label">Order Date:</span>
                <span class="info-value"><?php echo date('F d, Y', strtotime($order['order_date'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Order Time:</span>
                <span class="info-value"><?php echo date('h:i A', strtotime($order['order_date'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Payment Method:</span>
                <span class="info-value"><?php echo htmlspecialchars($order['payment_method']); ?></span>
            </div>
        </div>
    </div>

    <div class="items-section">
        <h3>Order Items</h3>
        <?php foreach ($order_items as $item): ?>
        <div class="order-item">
            <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                 alt="<?php echo htmlspecialchars($item['name']); ?>"
                 onerror="this.src='images/default-food.png'">
            <div class="item-info">
                <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                <?php if (!empty($item['description'])): ?>
                <p class="description"><?php echo htmlspecialchars($item['description']); ?></p>
                <?php endif; ?>
                <div class="item-pricing">
                    <span class="price">₱<?php echo number_format($item['price'], 2); ?> each</span>
                    <span class="quantity">Quantity: <?php echo $item['quantity']; ?></span>
                    <span class="price">Subtotal: ₱<?php echo number_format($item['subtotal'], 2); ?></span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <div class="total-section">
            <div class="total-row grand-total">
                <span>Total Amount:</span>
                <span>₱<?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
        </div>
    </div>

    <div class="action-buttons">
        <a href="order-history.php" class="btn btn-primary">Back to Order History</a>
        <a href="menu.php" class="btn btn-secondary">Order Again</a>
    </div>
</div>

</body>
</html>