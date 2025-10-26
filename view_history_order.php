<?php
// view_history_order.php - NEW FILE to handle order history and display completion notification
session_start();

// Redirect if not logged in (assuming a user role or guest session)
if (!isset($_SESSION['user_id']) && !isset($_SESSION['last_payment'])) {
    // Optionally redirect to login or homepage if no activity is tracked
    // header("Location: index.php"); 
    // exit();
}

// SIMULATION SETUP: Initialize history list if it doesn't exist
if (!isset($_SESSION['order_history'])) {
    $_SESSION['order_history'] = [];
}

// ---------------- NEW: HANDLE ORDER DELETION ----------------
if (isset($_GET['delete_order_id'])) {
    $delete_id = $_GET['delete_order_id'];
    
    // Find and remove the order from the history
    foreach ($_SESSION['order_history'] as $key => $order) {
        // We use the ID and date as a unique identifier for simulation
        // In a real system, you would use a unique database primary key
        if (isset($order['id']) && $order['id'] == $delete_id) {
            unset($_SESSION['order_history'][$key]);
            break; // Stop after finding the first match
        }
    }
    // Re-index the array after deletion
    $_SESSION['order_history'] = array_values($_SESSION['order_history']);
    
    // Redirect to clear the GET parameter and prevent accidental re-deletion
    header("Location: view_history_order.php");
    exit();
}
// ---------------- END NEW DELETION HANDLER ----------------

// ---------------- HANDLE ORDER COMPLETION NOTIFICATION ----------------
$completion_notification = null;
if (isset($_SESSION['completed_notification'])) {
    // 1. Capture the notification data
    $completion_notification = $_SESSION['completed_notification'];
    
    // 2. Add the completed order to the history list for persistent display (Simulation)
    // NOTE: In a real system, this order would be fetched from a database.
    $completion_notification['status'] = 'Completed (Cash)';
    
    // Assign a unique ID if it doesn't have one for the delete function to work
    if (!isset($completion_notification['id'])) {
        // Simple, non-robust ID for simulation: based on time
        $completion_notification['id'] = time() . mt_rand(100, 999); 
    }
    $_SESSION['order_history'][] = $completion_notification;
    
    // 3. Clear the session variable so the notification only shows once
    unset($_SESSION['completed_notification']);
}

// ---------------- HANDLE ONLINE PAYMENT HISTORY ----------------
// Move the last online payment (if any) to history list
if (isset($_SESSION['last_payment'])) {
    $last_online_payment = $_SESSION['last_payment'];
    
    // Check if it's already in the history (to prevent duplicates on refresh)
    $is_duplicate = false;
    foreach ($_SESSION['order_history'] as $history_item) {
        // Simple check based on date/amount (not robust, but for simulation)
        if (isset($history_item['payment_date']) && $history_item['payment_date'] === $last_online_payment['payment_date']) {
             $is_duplicate = true;
             break;
        }
    }
    
    if (!$is_duplicate) {
        $last_online_payment['status'] = 'Completed (' . ucfirst($last_online_payment['payment_method']) . ')';
        
        // Assign a unique ID if it doesn't have one for the delete function to work
        if (!isset($last_online_payment['id'])) {
             // Simple, non-robust ID for simulation: based on time
            $last_online_payment['id'] = time() . mt_rand(100, 999);
        }
        
        $_SESSION['order_history'][] = $last_online_payment;
    }
    
    unset($_SESSION['last_payment']);
}

// Sort history by date descending
usort($_SESSION['order_history'], function($a, $b) {
    return strtotime($b['date'] ?? $b['payment_date'] ?? '1970-01-01') - strtotime($a['date'] ?? $a['payment_date'] ?? '1970-01-01');
});

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order History</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        /* Enhanced Orders Page Styles */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #f4f7f6 0%, #e8eef2 100%);
    margin: 0;
    padding: 0;
    min-height: 100vh;
}

/* Header Styles */
.header {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    padding: 25px 20px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
    position: sticky;
    top: 0;
    z-index: 1000;
}

.header h1 {
    margin: 0;
    font-size: 2em;
    font-weight: 600;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
}

.header p {
    margin: 8px 0 0;
    font-size: 0.95em;
    opacity: 0.95;
}

/* Container */
.container {
    max-width: 1000px;
    margin: 40px auto;
    padding: 30px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    animation: fadeIn 0.5s ease-out;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Page Header */
h2 {
    color: #343a40;
    border-bottom: 3px solid #007bff;
    padding-bottom: 12px;
    margin-bottom: 30px;
    font-size: 1.8em;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 12px;
}

/* Filter Tabs */
.filter-tabs {
    display: flex;
    gap: 10px;
    margin-bottom: 25px;
    flex-wrap: wrap;
}

.tab-btn {
    padding: 10px 20px;
    border: 2px solid #dee2e6;
    background: white;
    color: #495057;
    border-radius: 25px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s;
    font-size: 0.9em;
    font-family: 'Poppins', sans-serif;
}

.tab-btn:hover {
    border-color: #007bff;
    color: #007bff;
    background: #f8f9fa;
}

.tab-btn.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
}

.tab-count {
    background: rgba(255, 255, 255, 0.3);
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 0.85em;
    margin-left: 5px;
}

/* Completion Alert */
.alert-complete {
    padding: 20px 25px;
    margin-bottom: 30px;
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
    border: 2px solid #c3e6cb;
    border-radius: 12px;
    font-weight: 500;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.15);
    animation: slideDown 0.5s ease-out;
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

.alert-complete .info {
    display: flex;
    align-items: center;
    gap: 15px;
    flex: 1;
}

.alert-complete .icon {
    font-size: 2em;
    animation: bounce 1s ease-out;
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% {
        transform: translateY(0);
    }
    40% {
        transform: translateY(-10px);
    }
    60% {
        transform: translateY(-5px);
    }
}

.alert-complete img {
    width: 70px;
    height: 70px;
    object-fit: cover;
    border-radius: 8px;
    border: 2px solid #28a745;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
}

.alert-complete .details {
    flex: 1;
}

.alert-complete .order-id {
    font-weight: 700;
    font-size: 1.1em;
    margin-bottom: 5px;
}

.alert-complete .order-date {
    font-size: 0.9em;
    opacity: 0.9;
}

.close-alert {
    background: rgba(21, 87, 36, 0.1);
    border: none;
    color: #155724;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 1.2em;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.close-alert:hover {
    background: rgba(21, 87, 36, 0.2);
    transform: rotate(90deg);
}

/* Order List */
.order-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

/* Order Item Card */
.order-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px;
    border: 2px solid #e9ecef;
    border-radius: 12px;
    background: #ffffff;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.order-item::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    height: 100%;
    width: 4px;
    background: #007bff;
    transform: scaleY(0);
    transition: transform 0.3s ease;
}

.order-item:hover {
    border-color: #007bff;
    box-shadow: 0 6px 20px rgba(0, 123, 255, 0.1);
    transform: translateX(5px);
}

.order-item:hover::before {
    transform: scaleY(1);
}

/* Order Details Section */
.order-item-details {
    display: flex;
    align-items: center;
    gap: 20px;
    flex: 1;
}

.order-item-details img {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 12px;
    border: 2px solid #e9ecef;
    transition: transform 0.3s;
    cursor: pointer;
}

.order-item-details img:hover {
    transform: scale(1.1);
    border-color: #007bff;
}

.order-info {
    flex: 1;
}

.order-name {
    font-size: 1.1em;
    font-weight: 600;
    color: #343a40;
    margin-bottom: 5px;
}

.order-meta {
    display: flex;
    flex-direction: column;
    gap: 5px;
    font-size: 0.9em;
    color: #6c757d;
}

.order-id-label {
    font-weight: 500;
    color: #495057;
}

.order-date {
    display: flex;
    align-items: center;
    gap: 5px;
}

.order-price {
    font-size: 1.3em;
    font-weight: 700;
    color: #007bff;
    margin: 0 20px;
}

/* Status Badge */
.status-badge {
    padding: 8px 16px;
    border-radius: 20px;
    font-size: 0.85em;
    font-weight: 600;
    color: white;
    background-color: #28a745;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
}

.status-pending {
    background: linear-gradient(135deg, #ffc107, #ffb300);
    color: #212529;
    box-shadow: 0 2px 8px rgba(255, 193, 7, 0.3);
}

.status-completed {
    background: linear-gradient(135deg, #28a745, #20c997);
    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
}

.status-cancelled {
    background: linear-gradient(135deg, #dc3545, #c82333);
    box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
}

.status-processing {
    background: linear-gradient(135deg, #007bff, #0056b3);
    box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
}

/* Order Actions */
.order-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* View Button */
.view-btn {
    background: #007bff;
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
    text-decoration: none;
    font-size: 0.9em;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
}

.view-btn:hover {
    background: #0056b3;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

/* Delete Button */
.delete-btn {
    background: linear-gradient(135deg, #dc3545, #c82333);
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
    text-decoration: none;
    font-size: 0.9em;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
}

.delete-btn:hover {
    background: linear-gradient(135deg, #c82333, #bd2130);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
}

.delete-btn:active {
    transform: translateY(0);
}

/* Reorder Button */
.reorder-btn {
    background: #28a745;
    color: white;
    border: none;
    padding: 10px 18px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
    font-size: 0.9em;
    transition: all 0.3s;
    font-family: 'Poppins', sans-serif;
}

.reorder-btn:hover {
    background: #218838;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
}

/* No Orders State */
.no-orders {
    text-align: center;
    padding: 60px 30px;
    color: #6c757d;
    border: 2px dashed #ced4da;
    border-radius: 12px;
    background: #f8f9fa;
}

.no-orders-icon {
    font-size: 4em;
    margin-bottom: 20px;
    opacity: 0.5;
}

.no-orders h3 {
    color: #495057;
    margin-bottom: 10px;
    font-size: 1.3em;
}

.no-orders p {
    margin-bottom: 20px;
    font-size: 0.95em;
}

.shop-now-btn {
    background: #007bff;
    color: white;
    border: none;
    padding: 12px 30px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 1em;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-block;
    margin-top: 15px;
}

.shop-now-btn:hover {
    background: #0056b3;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

/* Summary Section */
.order-summary {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-top: 30px;
    border: 2px solid #e9ecef;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    font-size: 1em;
}

.summary-row.total {
    border-top: 2px solid #dee2e6;
    margin-top: 10px;
    padding-top: 15px;
    font-weight: 700;
    font-size: 1.3em;
    color: #007bff;
}

/* Loading State */
.loading {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 60px;
}

.spinner {
    width: 50px;
    height: 50px;
    border: 4px solid #f3f3f3;
    border-top: 4px solid #007bff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        margin: 20px 15px;
        padding: 20px;
    }
    
    h2 {
        font-size: 1.5em;
    }
    
    .order-item {
        flex-direction: column;
        gap: 15px;
        padding: 15px;
    }
    
    .order-item-details {
        width: 100%;
        flex-direction: row;
    }
    
    .order-item-details img {
        width: 60px;
        height: 60px;
    }
    
    .order-price {
        margin: 10px 0;
        font-size: 1.2em;
    }
    
    .order-actions {
        width: 100%;
        justify-content: space-between;
    }
    
    .alert-complete {
        flex-direction: column;
        gap: 15px;
    }
    
    .alert-complete .info {
        flex-direction: column;
        text-align: center;
    }
    
    .filter-tabs {
        justify-content: center;
    }
}

@media (max-width: 480px) {
    .header h1 {
        font-size: 1.5em;
    }
    
    .order-item-details {
        flex-direction: column;
        text-align: center;
    }
    
    .order-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .view-btn,
    .delete-btn,
    .reorder-btn {
        width: 100%;
        justify-content: center;
    }
    
    .tab-btn {
        flex: 1;
        min-width: 120px;
    }
}
    </style>
</head>
<body>

<div class="header">
    <h1>📄 Your Order History</h1>
</div>

<div class="container">
    <a href="user.php" style="text-decoration: none; color: #007bff; font-weight: 600; display: block; margin-bottom: 20px;">
        ⬅ Back to Dashboard
    </a>

    <?php 
    // --- DISPLAY THE ORDER COMPLETION NOTIFICATION (USES THE ORDER ID FOR DELETION) ---
    if ($completion_notification): 
    ?>
        <div class="alert-complete">
            <div class="info">
                <img src="<?= htmlspecialchars($completion_notification['product_image'] ?? '') ?>" alt="Product">
                <div>
                    <div>🎉 **Order #<?= str_pad($completion_notification['id'] ?? '0', 6, '0', STR_PAD_LEFT); ?> Complete!**</div>
                    <small>Your order for **<?= htmlspecialchars($completion_notification['product_name'] ?? 'Item') ?>** is ready for pickup/was processed.</small>
                </div>
            </div>
            <div class="order-actions">
                <span style="font-size: 0.9em; color: #1e7e34;">Completed at <?= htmlspecialchars($completion_notification['date'] ?? '') ?></span>
                <a href="?delete_order_id=<?= htmlspecialchars($completion_notification['id'] ?? '') ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this completed order from history?');">
                    Dismiss
                </a>
            </div>
        </div>
    <?php 
    endif; 
    ?>

    <h2>Recent Orders</h2>

    <?php if (!empty($_SESSION['order_history'])): ?>
    <div class="order-list">
        <?php foreach ($_SESSION['order_history'] as $order): ?>
            <?php 
            // Check if ID exists, if not, skip this item for deletion logic (or assign one as done above)
            $order_id_safe = htmlspecialchars($order['id'] ?? 'N/A');
            $can_delete = $order_id_safe !== 'N/A';
            ?>
            <div class="order-item">
                <div class="order-item-details">
                    <img src="<?= htmlspecialchars($order['product_image'] ?? '') ?>" alt="Product">
                    <div>
                        <div style="font-weight: 600;">
                            <?= htmlspecialchars($order['product_name'] ?? 'Order Item') ?> 
                            (ID: #<?= str_pad($order_id_safe, 6, '0', STR_PAD_LEFT); ?>)
                        </div>
                        <small>
                            Amount: ₱<?= number_format($order['amount'] ?? 0, 2) ?> | 
                            Method: <?= strtoupper(htmlspecialchars($order['payment_method'] ?? 'N/A')) ?>
                        </small>
                    </div>
                </div>
                <div class="order-actions" style="text-align: right;">
                    <div>
                        <div class="status-badge">
                            <?= htmlspecialchars($order['status'] ?? 'Unknown') ?>
                        </div>
                        <small style="display: block; margin-top: 5px;">
                            Date: <?= date('M d, Y H:i', strtotime($order['date'] ?? $order['payment_date'] ?? 'now')) ?>
                        </small>
                    </div>
                    <?php if ($can_delete): ?>
                    <a href="?delete_order_id=<?= $order_id_safe ?>" class="delete-btn" onclick="return confirm('Are you sure you want to delete this order from history?');">
                        Delete
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <p class="no-orders">
            No orders found in your history yet. Start ordering now!
        </p>
    <?php endif; ?>

</div>

</body>
</html>