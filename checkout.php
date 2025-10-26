<?php
// checkout.php - Checkout and Order Processing
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config.php';

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['email'];
$user_contact = $_SESSION['contact'];

// Handle Buy Now (single item checkout)
$buy_now = false;
$cart_items = [];
$total = 0;

if (isset($_GET['buy_now']) && isset($_GET['item_id'])) {
    $buy_now = true;
    $item_id = intval($_GET['item_id']);
    $quantity = isset($_GET['quantity']) ? intval($_GET['quantity']) : 1;
    
    $stmt = $conn->prepare("SELECT id, name, price, image FROM menu_items WHERE id = ? AND available = 1");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $item = $result->fetch_assoc();
        $subtotal = $item['price'] * $quantity;
        $total = $subtotal;
        
        $cart_items[] = [
            'id' => $item['id'],
            'name' => $item['name'],
            'price' => $item['price'],
            'image' => $item['image'],
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
    $stmt->close();
} else {
    // Regular checkout from cart
    if (empty($_SESSION['cart'])) {
        header("Location: cart.php");
        exit();
    }
    
    $item_ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($item_ids), '?'));
    
    $sql = "SELECT id, name, price, image FROM menu_items WHERE id IN ($placeholders) AND available = 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(str_repeat('i', count($item_ids)), ...$item_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $quantity = $_SESSION['cart'][$row['id']];
        $subtotal = $row['price'] * $quantity;
        $total += $subtotal;
        
        $cart_items[] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'price' => $row['price'],
            'image' => $row['image'],
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
    $stmt->close();
}

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $payment_method = sanitize_input($_POST['payment_method']);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert order
        $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status, payment_method) VALUES (?, ?, 'pending', ?)");
        $stmt->bind_param("ids", $user_id, $total, $payment_method);
        $stmt->execute();
        $order_id = $conn->insert_id;
        $stmt->close();
        
        // Insert order items
        $stmt = $conn->prepare("INSERT INTO order_items (order_id, menu_item_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
        
        foreach ($cart_items as $item) {
            $stmt->bind_param("iiidd", $order_id, $item['id'], $item['quantity'], $item['price'], $item['subtotal']);
            $stmt->execute();
        }
        $stmt->close();
        
        // Insert transaction record
        $stmt = $conn->prepare("INSERT INTO transactions (order_id, user_id, amount, payment_method) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iids", $order_id, $user_id, $total, $payment_method);
        $stmt->execute();
        $stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        // Clear cart if not buy now
        if (!$buy_now) {
            $_SESSION['cart'] = [];
        }
        
        // Redirect to order confirmation
        header("Location: order-confirmation.php?order_id=" . $order_id);
        exit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "Failed to place order. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Canteen Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: #1f2937;
    min-height: 100vh;
    position: relative;
    overflow-x: hidden;
}

/* Animated background shapes */
body::before,
body::after {
    content: '';
    position: fixed;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    animation: float 25s infinite ease-in-out;
    z-index: 0;
}

body::before {
    width: 500px;
    height: 500px;
    top: -250px;
    right: -250px;
    animation-delay: -5s;
}

body::after {
    width: 400px;
    height: 400px;
    bottom: -200px;
    left: -200px;
    animation-delay: -12s;
}

@keyframes float {
    0%, 100% {
        transform: translate(0, 0) rotate(0deg);
    }
    33% {
        transform: translate(40px, -60px) rotate(120deg);
    }
    66% {
        transform: translate(-30px, 30px) rotate(240deg);
    }
}

.header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    padding: 20px 50px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 100;
    animation: slideInDown 0.6s ease-out;
}

.header::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #667eea 100%);
    background-size: 200% 100%;
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}

.logo {
    font-size: 1.8em;
    font-weight: 800;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-decoration: none;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 20px;
    position: relative;
    z-index: 1;
}

.page-title {
    text-align: center;
    color: white;
    font-size: 2.5em;
    margin-bottom: 35px;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
    animation: fadeInUp 0.6s ease-out;
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 30px;
}

.section {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    padding: 35px;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
    animation: fadeInUp 0.7s ease-out;
    position: relative;
    overflow: hidden;
}

.section::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 150px;
    height: 150px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    opacity: 0.05;
    border-radius: 0 20px 0 100%;
}

.section h3 {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 25px;
    font-size: 1.4em;
    font-weight: 700;
    position: relative;
    padding-bottom: 15px;
}

.section h3::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    width: 60px;
    height: 4px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    border-radius: 2px;
}

.order-item {
    display: flex;
    gap: 20px;
    padding: 20px;
    border-bottom: 1px solid #e5e7eb;
    align-items: center;
    transition: all 0.3s ease;
    border-radius: 12px;
}

.order-item:hover {
    background: #f8f9fa;
    transform: translateX(5px);
}

.order-item:last-child {
    border-bottom: none;
}

.order-item img {
    width: 90px;
    height: 90px;
    object-fit: cover;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s ease;
}

.order-item:hover img {
    transform: scale(1.05);
}

.item-info {
    flex: 1;
}

.item-info h4 {
    margin-bottom: 8px;
    color: #1f2937;
    font-size: 1.1em;
}

.item-info .price {
    color: #10b981;
    font-weight: 700;
    font-size: 1.2em;
}

.customer-info {
    margin-bottom: 25px;
}

.info-row {
    display: flex;
    justify-content: space-between;
    padding: 15px 0;
    border-bottom: 1px solid #e5e7eb;
    transition: background 0.3s ease;
}

.info-row:hover {
    background: #f8f9fa;
    padding-left: 10px;
    padding-right: 10px;
    border-radius: 8px;
}

.info-label {
    font-weight: 600;
    color: #6b7280;
}

.info-value {
    font-weight: 500;
    color: #1f2937;
}

.payment-methods {
    margin: 25px 0;
}

.payment-option {
    display: flex;
    align-items: center;
    padding: 18px 20px;
    border: 2px solid #e5e7eb;
    border-radius: 12px;
    margin-bottom: 15px;
    cursor: pointer;
    transition: all 0.3s ease;
    background: white;
}

.payment-option:hover {
    border-color: #667eea;
    background: linear-gradient(135deg, #f0f4ff 0%, #f8f9ff 100%);
    transform: translateX(5px);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.2);
}

.payment-option.selected {
    border-color: #667eea;
    background: linear-gradient(135deg, #e0e7ff 0%, #eef2ff 100%);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.payment-option input[type="radio"] {
    margin-right: 15px;
    width: 22px;
    height: 22px;
    cursor: pointer;
    accent-color: #667eea;
}

.payment-option label {
    cursor: pointer;
    font-weight: 600;
    font-size: 1.05em;
    color: #1f2937;
}

.order-summary {
    margin-top: 25px;
    padding-top: 20px;
    border-top: 2px solid #e5e7eb;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px solid #e5e7eb;
    font-size: 1.05em;
}

.summary-row:last-child {
    border-bottom: none;
}

.summary-row.total {
    font-size: 1.5em;
    font-weight: 800;
    color: #1f2937;
    border-bottom: none;
    margin-top: 15px;
    padding-top: 15px;
    border-top: 2px solid #667eea;
}

.summary-row.total .amount {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.place-order-btn {
    width: 100%;
    padding: 18px;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
    border: none;
    border-radius: 50px;
    font-size: 1.15em;
    font-weight: 700;
    cursor: pointer;
    margin-top: 25px;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
    position: relative;
    overflow: hidden;
}

.place-order-btn::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.place-order-btn:hover::before {
    width: 300px;
    height: 300px;
}

.place-order-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(16, 185, 129, 0.4);
}

.place-order-btn:active {
    transform: translateY(0);
}

.alert {
    padding: 18px 24px;
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #991b1b;
    border-radius: 12px;
    margin-bottom: 25px;
    font-weight: 600;
    border-left: 4px solid #ef4444;
    animation: slideInDown 0.5s ease-out;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2);
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translateY(-30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Progress indicator */
.checkout-progress {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-bottom: 30px;
    animation: fadeInUp 0.6s ease-out;
}

.progress-step {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    color: white;
    transition: all 0.3s ease;
}

.progress-step.active {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
    transform: scale(1.1);
}

/* Responsive design */
@media (max-width: 768px) {
    .header {
        padding: 20px;
    }

    .checkout-grid {
        grid-template-columns: 1fr;
    }

    .order-item {
        flex-direction: column;
        text-align: center;
    }

    .page-title {
        font-size: 2em;
    }

    .section {
        padding: 25px;
    }

    .summary-row.total {
        font-size: 1.3em;
    }
}
    </style>
</head>
<body>

<div class="header">
    <a href="user.php" class="logo">Canteen 🍴</a>
</div>

<div class="container">
    <h1 class="page-title">Checkout 🛒</h1>

    <?php if (isset($error_message)): ?>
    <div class="alert"><?php echo htmlspecialchars($error_message); ?></div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
    <div class="section">
        <p style="text-align: center; padding: 30px;">No items to checkout.</p>
        <a href="menu.php" style="display: block; text-align: center; color: #3b82f6;">Browse Menu</a>
    </div>
    <?php else: ?>
    
    <form method="POST">
        <div class="checkout-grid">
            <div>
                <!-- Customer Information -->
                <div class="section customer-info">
                    <h3>Customer Information</h3>
                    <div class="info-row">
                        <span class="info-label">Name:</span>
                        <span><?php echo htmlspecialchars($user_name); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span><?php echo htmlspecialchars($user_email); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Contact:</span>
                        <span><?php echo htmlspecialchars($user_contact); ?></span>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="section">
                    <h3>Order Items</h3>
                    <?php foreach ($cart_items as $item): ?>
                    <div class="order-item">
                        <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             onerror="this.src='images/default-food.png'">
                        <div class="item-info">
                            <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                            <p class="price">₱<?php echo number_format($item['price'], 2); ?> × <?php echo $item['quantity']; ?></p>
                            <p style="color: #6b7280; font-size: 0.9em;">
                                Subtotal: ₱<?php echo number_format($item['subtotal'], 2); ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Payment Method -->
                <div class="section">
                    <h3>Payment Method</h3>
                    <div class="payment-methods">
                        <div class="payment-option">
                            <input type="radio" id="cash" name="payment_method" value="Cash" required checked>
                            <label for="cash">💵 Cash on Pickup</label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" id="gcash" name="payment_method" value="GCash" required>
                            <label for="gcash">📱 GCash</label>
                        </div>
                        <div class="payment-option">
                            <input type="radio" id="card" name="payment_method" value="Card" required>
                            <label for="card">💳 Debit/Credit Card</label>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="section">
                <h3>Order Summary</h3>
                <div class="order-summary">
                    <div class="summary-row">
                        <span>Items (<?php echo count($cart_items); ?>)</span>
                        <span>₱<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>₱<?php echo number_format($total, 2); ?></span>
                    </div>
                </div>

                <button type="submit" name="place_order" class="place-order-btn">
                    Place Order
                </button>

                <a href="<?php echo $buy_now ? 'menu.php' : 'cart.php'; ?>" 
                   style="display: block; text-align: center; margin-top: 15px; color: #6b7280; text-decoration: none;">
                    ← Back to <?php echo $buy_now ? 'Menu' : 'Cart'; ?>
                </a>
            </div>
        </div>
    </form>

    <?php endif; ?>
</div>

</body>
</html>