<?php
// pending_order.php - FINAL UPDATED CODE
session_start();

// Check if user is logged in as admin (Simulation)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // This line is commented out for development/testing, uncomment in production
    // header("Location: login.php");
    // exit();
}

// SIMULATION SETUP: Initialize a pending orders array in session if it doesn't exist
if (!isset($_SESSION['pending_orders'])) {
    $_SESSION['pending_orders'] = [];
}

// SIMULATION SETUP: Initialize an order counter (for unique Order ID)
if (!isset($_SESSION['order_counter'])) {
    $_SESSION['order_counter'] = 1001; // Start from a high number
}

// ---------------- HANDLE NEW PENDING/COMPLETED ORDER (from payment.php) ----------------
if (isset($_GET['product']) && isset($_GET['amount']) && isset($_GET['method']) && isset($_GET['image'])) {
    
    // Unique Order ID
    $order_id = $_SESSION['order_counter']++;
    // Menu Item ID (sent from payment.php)
    $product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0; 
    
    // Determine the status from the URL, defaulting to 'Pending'
    $status = isset($_GET['status']) ? htmlspecialchars($_GET['status']) : 'Pending';
    $payment_method = htmlspecialchars($_GET['method']);
    $total_amount = (float)$_GET['amount'];
    $product_name = htmlspecialchars($_GET['product']);

    $new_order = [
        'id' => $order_id, // Unique Order ID
        'product_id' => $product_id, // Menu Item ID
        'customer_name' => 'Guest/Current User', // Placeholder
        'product_name' => $product_name,
        'amount' => $total_amount,
        'payment_method' => $payment_method,
        'product_image' => htmlspecialchars($_GET['image']), // Storing Image URL
        'status' => $status, // Use the dynamically set status
        'order_date' => date("Y-m-d H:i:s")
    ];
    
    // Add new order to the simulated list
    $_SESSION['pending_orders'][] = $new_order;
    
    // --- KEY CHANGE: SET THE SUCCESS MESSAGE IN SESSION BEFORE REDIRECTING BACK ---
    if ($payment_method === 'cash') {
        $_SESSION['payment_success_message'] = "✅ Order placed! Payment of ₱" . number_format($total_amount, 2) . " is due on pickup. You can now leave this page.";
    } else {
        $_SESSION['payment_success_message'] = "✅ Payment complete! Your order for " . htmlspecialchars($product_name) . " is confirmed. You can now leave this page.";
    }
    
    // --- KEY CHANGE: REDIRECT BACK TO payment.php ---
    if (isset($_GET['redirect_back']) && $_GET['redirect_back'] === 'true') {
        header("Location: payment.php");
        exit();
    }
    
    // Default redirect to clear GET parameters (used when accessed directly)
    header("Location: pending_order.php?status=new_order");
    exit();
}

// ---------------- HANDLE ORDER COMPLETION ----------------
if (isset($_POST['complete_order_id'])) {
    
    $order_id_to_complete = (int)$_POST['complete_order_id'];
    
    $completed_order = null;
    $order_index = -1;

    // Find the order in the session list
    foreach ($_SESSION['pending_orders'] as $index => $order) {
        if ($order['id'] === $order_id_to_complete) {
            $completed_order = $order;
            $order_index = $index;
            break;
        }
    }

    if ($completed_order) {
        // 1. SIMULATION: Remove from pending list
        array_splice($_SESSION['pending_orders'], $order_index, 1);
        
        // 2. SET SESSION DATA FOR HISTORY NOTIFICATION (for the user)
        $_SESSION['completed_notification'] = [
            'id' => $completed_order['id'],
            'product_id' => $completed_order['product_id'] ?? 0,
            'product_name' => $completed_order['product_name'],
            'amount' => $completed_order['amount'],
            'product_image' => $completed_order['product_image'], // PASSING IMAGE
            'date' => date('M d, Y H:i:s')
        ];
        
        // 3. Set a flash message for the admin page
        $_SESSION['success'] = "Order #" . str_pad($completed_order['id'], 6, '0', STR_PAD_LEFT) . " for " . htmlspecialchars($completed_order['product_name']) . " has been successfully completed and moved to history!";

        // 4. Redirect back to pending_order.php to clear POST data and show success message
        header("Location: pending_order.php");
        exit();
    }
    
    // Fallback redirect
    header("Location: pending_order.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Orders - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
       /* Enhanced Admin Dashboard Styles */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background-color: #f4f7f6;
    color: #333;
    line-height: 1.6;
}

/* Header Styles */
.header {
    background: linear-gradient(135deg, #343a40, #495057);
    color: white;
    padding: 15px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.15);
    position: sticky;
    top: 0;
    z-index: 1000;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 15px;
}

.header a {
    color: white;
    text-decoration: none;
    font-size: 1.5em;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: opacity 0.3s;
}

.header a:hover {
    opacity: 0.9;
}

.header-right {
    display: flex;
    align-items: center;
    gap: 20px;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.9em;
}

.user-avatar {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    background: #28a745;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.9em;
}

.logout-btn {
    background: #dc3545;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s;
    font-family: 'Poppins', sans-serif;
}

.logout-btn:hover {
    background: #c82333;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
}

/* Container */
.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 30px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

/* Dashboard Header */
.dashboard-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

h1 {
    color: #dc3545;
    border-bottom: 3px solid #dc3545;
    padding-bottom: 10px;
    margin-bottom: 0;
    font-size: 2em;
    display: inline-block;
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s;
}

.stat-card:nth-child(2) {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
}

.stat-card:nth-child(3) {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
}

.stat-card:nth-child(4) {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-label {
    font-size: 0.9em;
    opacity: 0.9;
    margin-bottom: 5px;
}

.stat-value {
    font-size: 2em;
    font-weight: 700;
}

/* Search and Filter */
.search-filter-bar {
    display: flex;
    gap: 15px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.search-box {
    flex: 1;
    min-width: 250px;
    position: relative;
}

.search-box input {
    width: 100%;
    padding: 12px 15px 12px 45px;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    font-family: 'Poppins', sans-serif;
    font-size: 0.95em;
    transition: all 0.3s;
}

.search-box input:focus {
    outline: none;
    border-color: #28a745;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.search-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
}

.filter-group {
    display: flex;
    gap: 10px;
    align-items: center;
}

.filter-select {
    padding: 12px 15px;
    border: 2px solid #dee2e6;
    border-radius: 8px;
    font-family: 'Poppins', sans-serif;
    font-size: 0.95em;
    cursor: pointer;
    transition: all 0.3s;
    background: white;
}

.filter-select:focus {
    outline: none;
    border-color: #28a745;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

.refresh-btn {
    background: #007bff;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s;
    font-family: 'Poppins', sans-serif;
    display: flex;
    align-items: center;
    gap: 8px;
}

.refresh-btn:hover {
    background: #0056b3;
    transform: rotate(180deg);
}

/* Alert Messages */
.alert-success {
    padding: 15px 20px;
    margin-bottom: 20px;
    background-color: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
    border-radius: 8px;
    font-weight: 500;
    text-align: center;
    animation: slideDown 0.4s ease-out;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.alert-info {
    padding: 15px 20px;
    margin-bottom: 20px;
    background-color: #d1ecf1;
    color: #0c5460;
    border: 1px solid #bee5eb;
    border-radius: 8px;
    font-weight: 500;
}

.alert-warning {
    padding: 15px 20px;
    margin-bottom: 20px;
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
    border-radius: 8px;
    font-weight: 500;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Table Styles */
.table-wrapper {
    overflow-x: auto;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    background: white;
}

thead {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
}

th {
    text-align: left;
    padding: 15px;
    color: #343a40;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
    white-space: nowrap;
}

td {
    text-align: left;
    padding: 15px;
    border-bottom: 1px solid #f1f3f5;
    vertical-align: middle;
}

tbody tr {
    transition: all 0.2s;
}

tbody tr:hover {
    background-color: #f8f9fa;
    transform: scale(1.01);
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

td img {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
    border: 2px solid #e9ecef;
    transition: transform 0.3s;
}

td img:hover {
    transform: scale(1.5);
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    z-index: 10;
}

/* Status Badges */
.status-badge {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85em;
    font-weight: 600;
    display: inline-block;
}

.status-pending {
    background-color: #fff3cd;
    color: #856404;
}

.status-processing {
    background-color: #cfe2ff;
    color: #084298;
}

.status-completed {
    background-color: #d1e7dd;
    color: #0f5132;
}

.status-cancelled {
    background-color: #f8d7da;
    color: #842029;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.action-btn {
    background-color: #28a745;
    color: white;
    border: none;
    padding: 8px 14px;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s;
    font-weight: 500;
    font-size: 0.9em;
    font-family: 'Poppins', sans-serif;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.action-btn:hover {
    background-color: #1e7e34;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
}

.action-btn:active {
    transform: translateY(0);
}

.action-btn.view {
    background-color: #007bff;
}

.action-btn.view:hover {
    background-color: #0056b3;
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

.action-btn.delete {
    background-color: #dc3545;
}

.action-btn.delete:hover {
    background-color: #c82333;
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.3);
}

.action-btn.edit {
    background-color: #ffc107;
    color: #212529;
}

.action-btn.edit:hover {
    background-color: #e0a800;
    box-shadow: 0 4px 12px rgba(255, 193, 7, 0.3);
}

/* Pagination */
.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 30px;
    flex-wrap: wrap;
}

.page-btn {
    padding: 10px 15px;
    border: 2px solid #dee2e6;
    background: white;
    color: #495057;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.3s;
    font-weight: 500;
    font-family: 'Poppins', sans-serif;
}

.page-btn:hover {
    border-color: #28a745;
    color: #28a745;
    background: #f8f9fa;
}

.page-btn.active {
    background: #28a745;
    color: white;
    border-color: #28a745;
}

.page-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #6c757d;
}

.empty-state-icon {
    font-size: 4em;
    margin-bottom: 20px;
    opacity: 0.5;
}

.empty-state h3 {
    color: #495057;
    margin-bottom: 10px;
}

/* Loading Spinner */
.loading {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 40px;
}

.spinner {
    width: 50px;
    height: 50px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #28a745;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive Design */
@media (max-width: 768px) {
    .header {
        flex-direction: column;
        gap: 15px;
        padding: 15px;
    }
    
    .header-left, .header-right {
        width: 100%;
        justify-content: space-between;
    }
    
    .container {
        margin: 15px;
        padding: 20px;
    }
    
    h1 {
        font-size: 1.5em;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .search-filter-bar {
        flex-direction: column;
    }
    
    .search-box {
        width: 100%;
    }
    
    table {
        font-size: 0.9em;
    }
    
    th, td {
        padding: 10px;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .action-btn {
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .header a {
        font-size: 1.2em;
    }
    
    .stat-value {
        font-size: 1.5em;
    }
    
    td img {
        width: 40px;
        height: 40px;
    }
}
    </style>
</head>
<body>

<div class="header">
    <a href="admin.php">⬅ Back to Admin Dashboard</a>
    <span>Cash Order Management</span>
</div>

<div class="container">
    <h1>🔔 Pending & Completed Orders</h1>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php 
            echo $_SESSION['success']; 
            unset($_SESSION['success']);
            ?>
        </div>
    <?php endif; ?>

    <?php 
    // SIMULATION: Get the list of pending orders
    // Filter the list to only show 'Pending' status orders (for cash payments)
    $pending_orders = array_filter($_SESSION['pending_orders'] ?? [], function($order) {
        return $order['status'] === 'Pending';
    });
    
    // SIMULATION: Get the list of completed orders (for online payments)
    $completed_orders = array_filter($_SESSION['pending_orders'] ?? [], function($order) {
        return $order['status'] === 'Completed';
    });

    if (!empty($pending_orders) || !empty($completed_orders)): 
    ?>
    
    <?php if (!empty($completed_orders)): ?>
    <h2 style="color: #007bff; border-bottom: 2px solid #007bff; padding-bottom: 5px; margin-top: 30px;">✅ Completed Online Orders (Ready for Pickup)</h2>
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Product Image</th> 
                <th>Product</th>
                <th>Amount</th>
                <th>Payment Method</th>
                <th>Order Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($completed_orders as $order): ?>
            <tr style="background-color: #e6f7ff;">
                <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                <td><img src="<?php echo htmlspecialchars($order['product_image']); ?>" alt="Product"></td> 
                <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                <td>₱<?php echo number_format($order['amount'], 2); ?></td>
                <td><?php echo strtoupper(htmlspecialchars($order['payment_method'])); ?></td>
                <td><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></td>
                <td style="font-weight: bold; color: #28a745;"><?php echo htmlspecialchars($order['status']); ?></td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="complete_order_id" value="<?php echo $order['id']; ?>">
                        <button type="submit" class="action-btn">Served/Picked Up</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    
    <h2 style="color: #dc3545; border-bottom: 2px solid #dc3545; padding-bottom: 5px; margin-top: 30px;">💵 Cash Orders (Pending Payment/Preparation)</h2>
    <?php if (!empty($pending_orders)): ?>
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Product Image</th> 
                <th>Product</th>
                <th>Amount</th>
                <th>Payment Method</th>
                <th>Order Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pending_orders as $order): ?>
            <tr>
                <td>#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                <td><img src="<?php echo htmlspecialchars($order['product_image']); ?>" alt="Product"></td> 
                <td><?php echo htmlspecialchars($order['product_name']); ?></td>
                <td>₱<?php echo number_format($order['amount'], 2); ?></td>
                <td><?php echo strtoupper(htmlspecialchars($order['payment_method'])); ?></td>
                <td><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="complete_order_id" value="<?php echo $order['id']; ?>">
                        <button type="submit" class="action-btn">Order Complete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p style="text-align: center; font-size: 1.2em; color: #6c757d; padding: 20px; border: 1px dashed #ced4da; border-radius: 8px;">
        **No pending cash orders at the moment!**
    </p>
    <?php endif; ?>
    
    <?php else: ?>
    <p style="text-align: center; font-size: 1.2em; color: #6c757d; padding: 20px; border: 1px dashed #ced4da; border-radius: 8px;">
        ✅ **No pending or completed orders yet!**
    </p>
    <?php endif; ?>
</div>

</body>
</html>