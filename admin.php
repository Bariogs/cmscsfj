<?php
// admin.php - Admin Dashboard
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Include database configuration
require_once 'config.php';

// ---------------- GET PAYMENT DETAILS ---------------- 
// Note: This logic is a simulation and should be handled by a proper order processing system.
$order_id = $_GET['order_id'] ?? null;
$amount = $_GET['amount'] ?? 0;
$payment_method = $_GET['method'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

// ---------------- SAVE TO TRANSACTIONS ---------------- 
if ($order_id && $amount > 0 && $user_id) {
    // Check if the order has not been completed yet (e.g., status is 'pending' in a real setup)
    // The current admin.php logic is a bit simplistic, assuming a payment is an order completion.
    // We'll keep the INSERT, but in a real system, this would update an order status.
    $stmt = $conn->prepare("INSERT INTO transactions (order_id, user_id, amount, payment_method) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iids", $order_id, $user_id, $amount, $payment_method);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success'] = "Payment recorded successfully!";
}

// SIMULATION: Initialize pending orders array in session if it doesn't exist (Mirrors logic in pending_order.php)
if (!isset($_SESSION['pending_orders'])) {
    $_SESSION['pending_orders'] = [];
}

// Get statistics
$total_users_query = "SELECT COUNT(*) as count FROM users";
$total_users = $conn->query($total_users_query)->fetch_assoc()['count'];

$total_orders_query = "SELECT COUNT(*) as count FROM orders";
$total_orders = $conn->query($total_orders_query)->fetch_assoc()['count'];

// ---------------- CALCULATE TOTAL REVENUE ---------------- 
$revenue_query = "SELECT COALESCE(SUM(amount), 0) AS total_revenue, COUNT(*) AS total_payments FROM transactions";
$revenue_result = $conn->query($revenue_query);
$revenue = $revenue_result->fetch_assoc();

// **MODIFIED LOGIC START: Get pending orders count from the session simulation**
// Filter the session list to only count 'Pending' status orders (typically cash on pickup)
$session_pending_orders_count = array_filter($_SESSION['pending_orders'], function($order) {
    return $order['status'] === 'Pending';
});
// Redefine $pending_orders using the session count instead of the database query.
$pending_orders = count($session_pending_orders_count);

// **MODIFIED LOGIC END**

// Get recent orders
$recent_orders_query = "SELECT o.id, u.name as customer_name, o.total_amount, o.status, o.order_date 
                        FROM orders o 
                        JOIN users u ON o.user_id = u.id 
                        ORDER BY o.order_date DESC 
                        LIMIT 10";
$recent_orders = $conn->query($recent_orders_query);

// Get recent transactions
$recent_transactions_query = "SELECT t.id, u.name as customer_name, t.amount, t.payment_method, t.transaction_date, t.order_id
                               FROM transactions t
                               JOIN users u ON t.user_id = u.id
                               ORDER BY t.transaction_date DESC
                               LIMIT 5";
$recent_transactions = $conn->query($recent_transactions_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Canteen Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
   
    <style>
       :root {
    --primary-blue: #667eea;
    --primary-hover: #5568d3;
    --success-green: #10b981;
    --warning-orange: #f59e0b;
    --danger-red: #ef4444;
    --text-dark: #1f2937;
    --background-light: #f3f4f6;
    --border-light: #e5e7eb;
    --purple: #8b5cf6;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: var(--text-dark);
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

.header-actions {
    display: flex;
    gap: 20px;
    align-items: center;
}

.logout-btn {
    padding: 12px 24px;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
    border: none;
    border-radius: 50px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
    position: relative;
    overflow: hidden;
}

.logout-btn::before {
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

.logout-btn:hover::before {
    width: 200px;
    height: 200px;
}

.logout-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(239, 68, 68, 0.4);
}

.container {
    max-width: 1400px;
    margin: 30px auto;
    padding: 0 20px;
    position: relative;
    z-index: 1;
}

.alert {
    padding: 18px 24px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-weight: 600;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    animation: slideInDown 0.5s ease-out;
    border-left: 4px solid;
}

.alert-success {
    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    color: #065f46;
    border-color: var(--success-green);
}

.welcome-section {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    padding: 40px;
    border-radius: 20px;
    margin-bottom: 30px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
    animation: fadeInUp 0.6s ease-out;
    position: relative;
    overflow: hidden;
}

.welcome-section::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 200px;
    height: 200px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    opacity: 0.1;
    border-radius: 0 20px 0 100%;
}

.welcome-section h1 {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 10px;
    font-size: 2.5em;
    animation: slideInLeft 0.7s ease-out;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 25px;
    margin-bottom: 35px;
}

.stat-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    padding: 30px;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
    animation: fadeInUp 0.6s ease-out backwards;
}

.stat-card:nth-child(1) { animation-delay: 0.1s; }
.stat-card:nth-child(2) { animation-delay: 0.2s; }
.stat-card:nth-child(3) { animation-delay: 0.3s; }
.stat-card:nth-child(4) { animation-delay: 0.4s; }
.stat-card:nth-child(5) { animation-delay: 0.5s; }

.stat-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, transparent, currentColor, transparent);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.stat-card:hover::before {
    opacity: 1;
}

.stat-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
}

.stat-card h3 {
    font-size: 0.85em;
    color: #666;
    margin-bottom: 12px;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 600;
}

.stat-card .value {
    font-size: 2.8em;
    font-weight: 800;
    margin-bottom: 8px;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
}

.stat-card .subtitle {
    font-size: 0.85em;
    color: #666;
    font-weight: 500;
}

.stat-card.blue .value { color: #667eea; }
.stat-card.green .value { color: var(--success-green); }
.stat-card.orange .value { color: var(--warning-orange); }
.stat-card.red .value { color: var(--danger-red); }
.stat-card.purple .value { color: var(--purple); }

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 35px;
}

.action-btn {
    padding: 18px 24px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    text-decoration: none;
    text-align: center;
    border-radius: 12px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    position: relative;
    overflow: hidden;
    animation: fadeInUp 0.6s ease-out backwards;
}

.action-btn::before {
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

.action-btn:hover::before {
    width: 300px;
    height: 300px;
}

.action-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
}

.data-section {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    padding: 35px;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
    margin-bottom: 35px;
    animation: fadeInUp 0.7s ease-out;
}

.data-section h2 {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 25px;
    font-size: 1.8em;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid var(--border-light);
}

th {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    font-weight: 700;
    color: var(--text-dark);
    text-transform: uppercase;
    font-size: 0.85em;
    letter-spacing: 0.5px;
}

tbody tr {
    transition: all 0.3s ease;
}

tbody tr:hover {
    background: #f8f9fa;
    transform: scale(1.01);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}

.status-badge {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-block;
}

.status-pending { 
    background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
    color: #92400e; 
}

.status-confirmed { 
    background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
    color: #1e40af; 
}

.status-preparing { 
    background: linear-gradient(135deg, #fce7f3 0%, #fbcfe8 100%);
    color: #9f1239; 
}

.status-ready { 
    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    color: #065f46; 
}

.status-completed { 
    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    color: #065f46; 
}

.status-cancelled { 
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: #991b1b; 
}

.payment-badge {
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 700;
    background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
    color: #3730a3;
    display: inline-block;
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

@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Responsive design */
@media (max-width: 768px) {
    .header {
        flex-direction: column;
        gap: 15px;
        padding: 20px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .quick-actions {
        grid-template-columns: 1fr;
    }

    table {
        font-size: 0.85em;
    }

    th, td {
        padding: 10px;
    }

    .welcome-section h1 {
        font-size: 1.8em;
    }

    .stat-card .value {
        font-size: 2.2em;
    }
}
    </style>
</head>
<body>

<div class="header">
    <a href="admin.php" class="logo">Canteen Admin 🍴</a>
    <div class="header-actions">
        <span>Welcome, Admin!</span>
        <form action="logout.php" method="POST" style="display: inline;">
            <button type="submit" class="logout-btn">Logout</button>
        </form>
    </div>
</div>

<div class="container">
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php 
            echo $_SESSION['success']; 
            unset($_SESSION['success']);
            ?>
        </div>
    <?php endif; ?>

    <div class="welcome-section">
        <h1>Admin Dashboard</h1>
        <p>Manage your canteen operations from this central hub.</p>
    </div>

    <div class="stats-grid">
        <div class="stat-card blue">
            <h3>Total Users</h3>
            <div class="value"><?php echo number_format($total_users); ?></div>
            <p class="subtitle">Registered customers</p>
        </div>

        

        

        

        
    </div>

    <div class="quick-actions">
        <a href="add-new.php" class="action-btn add-new">➕ Add New Product</a>
       
        <a href="pending_order.php" class="action-btn pending">🔔 Pending Cash Orders (<?php echo number_format($pending_orders); ?>)</a>
    </div>

    <div class="data-section">
        <h2>💰 Recent Transactions</h2>
        <?php if ($recent_transactions && $recent_transactions->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($transaction = $recent_transactions->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo str_pad($transaction['id'], 6, '0', STR_PAD_LEFT); ?></td>
                    <td>#<?php echo str_pad($transaction['order_id'], 6, '0', STR_PAD_LEFT); ?></td>
                    <td><?php echo htmlspecialchars($transaction['customer_name']); ?></td>
                    <td>₱<?php echo number_format($transaction['amount'], 2); ?></td>
                    <td>
                        <span class="payment-badge">
                            <?php echo strtoupper(htmlspecialchars($transaction['payment_method'])); ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y H:i', strtotime($transaction['transaction_date'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p>No transactions yet.</p>
        <?php endif; ?>
    </div>

    <div class="data-section">
        <h2>📋 Recent Orders</h2>
        <?php if ($recent_orders->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = $recent_orders->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $order['id']; ?></td>
                    <td><?php echo htmlspecialchars($order['customer_name']); ?></td>
                    <td>₱<?php echo number_format($order['total_amount'], 2); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </td>
                    <td><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p>No orders yet.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>