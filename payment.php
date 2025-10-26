<?php
// payment.php - REVISED for consolidated order processing
session_start();

$payment_message = null; // Variable to hold success/error messages

// ---------------- FETCH PRODUCT (Prioritize POST data from search.php) ----------------
$product = [
    'id' => 1,
    'name' => 'Chicken Adobo Meal (Default)',
    'price' => 120.00,
    'image' => 'https://upload.wikimedia.org/wikipedia/commons/3/3a/Chicken_adobo.jpg'
];

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["name"]) && isset($_POST["price"]) && isset($_POST["image"])) {
    // If product details are passed from search.php's 'Buy' form, use them.
    $product['id'] = $_POST['menu_id'] ?? 1; // Use ID if available
    $product['name'] = htmlspecialchars($_POST['name']);
    $product['price'] = (float)$_POST['price'];
    $product['image'] = htmlspecialchars($_POST['image']);
    
    // Store the product details in session temporarily in case of redirect or refresh
    $_SESSION['current_product'] = $product;
    
} elseif (isset($_SESSION['current_product'])) {
    // If the page is refreshed or a payment method is selected, use the stored session data
    $product = $_SESSION['current_product'];
}

// --- ADDED: Check for flash message from successful transaction ---
// Note: This message is now set by pending_order.php after processing the order via redirect.
if (isset($_SESSION['payment_success_message'])) {
    $payment_message = $_SESSION['payment_success_message'];
    unset($_SESSION['payment_success_message']); // Clear the message after retrieving
}


// ---------------- HANDLE PAYMENT SUBMIT (When payment method is selected) ----------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["payment_method"])) {
    
    // 1. Capture Data using the determined $product
    $payment_method = $_POST["payment_method"];
    $total_amount = $product['price'];
    $product_name = $product['name'];
    $product_image = $product['image'];
    $product_id = $product['id'];

    // Determine Status
    $status = ($payment_method === 'cash') ? 'Pending' : 'Completed';

    // 2. Prepare URL parameters for sending to pending_order.php
    $order_details_query = http_build_query([
        'id' => $product_id, 
        'product' => $product_name,
        'amount' => $total_amount,
        'method' => $payment_method,
        'image' => $product_image,
        'status' => $status, // Pass the determined status
        'redirect_back' => 'true' // NEW FLAG: Tell pending_order.php to redirect back
    ]);
    
    // --- KEY CHANGE: CLEAR THE PRODUCT SESSION BEFORE REDIRECT ---
    unset($_SESSION['current_product']);
    
    // --- KEY CHANGE: USE HEADER REDIRECT FOR RELIABLE PROCESSING ---
    // Instead of background request, we redirect the user momentarily to pending_order.php
    // to process the order, and then pending_order.php will redirect them back here.
    $pending_order_url = 'pending_order.php?' . $order_details_query;
    header("Location: " . $pending_order_url);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Complete Payment - Canteen Management System</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
     :root {
            --primary-color: #007bff;
            --success-color: #28a745;
            --secondary-color: #6c757d;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --bg-light: #f2f4f7;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-light);
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        header {
            background: linear-gradient(135deg, var(--primary-color), #0056b3);
            color: white;
            text-align: center;
            padding: 20px 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        header h1 {
            margin: 0;
            font-size: 28px;
        }
        .container {
            max-width: 520px;
            margin: 40px auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
            padding: 30px;
            flex-grow: 1;
        }
        .alert {
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 8px;
            font-weight: 500;
            text-align: center;
            animation: slideDown 0.4s ease-out;
        }
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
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
        .product {
            text-align: center;
            margin-bottom: 25px;
            animation: fadeIn 0.5s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .product-image-wrapper {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
            border: 2px solid #e9ecef;
        }
        .product img {
            width: 100%;
            max-height: 240px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        .product-image-wrapper:hover img {
            transform: scale(1.05);
        }
        .product h2 {
            margin: 20px 0 10px;
            color: #333;
            font-size: 24px;
        }
        .product-description {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 15px;
        }
        .price {
            color: var(--primary-color);
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .payment-options {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-bottom: 20px;
        }
        label {
            display: flex;
            align-items: center;
            gap: 15px;
            background: #fcfdff;
            border: 2px solid #ddd;
            padding: 15px 18px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-weight: 500;
            position: relative;
        }
        label:hover {
            border-color: #adb5bd;
            background: #f8f9fa;
        }
        input[type="radio"] {
            transform: scale(1.3);
            cursor: pointer;
        }
        label:has(input:checked) {
            background: #eaf2ff;
            border-color: var(--primary-color);
            box-shadow: 0 0 8px rgba(0, 123, 255, 0.3);
        }
        label:has(input:checked)::after {
            content: '✓';
            position: absolute;
            right: 15px;
            color: var(--primary-color);
            font-weight: bold;
            font-size: 18px;
        }
        .payment-icon {
            height: 35px;
            width: auto;
        }
        .order-summary {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 15px;
        }
        .summary-row.total {
            border-top: 2px solid #dee2e6;
            margin-top: 10px;
            padding-top: 15px;
            font-weight: 700;
            font-size: 18px;
            color: var(--primary-color);
        }
        .complete-btn {
            margin-top: 20px;
            background: var(--success-color);
            color: white;
            border: none;
            width: 100%;
            padding: 16px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .complete-btn:hover:not(:disabled) {
            background: #1e7e34;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }
        .complete-btn:active:not(:disabled) {
            transform: translateY(0);
        }
        .complete-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .btn-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-right: 10px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .complete-btn.loading .btn-spinner {
            display: inline-block;
        }
        .secondary-btn {
            margin-top: 12px;
            background: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .secondary-btn:hover {
            background: var(--primary-color);
            color: white;
        }
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 20px;
            color: #6c757d;
            font-size: 13px;
        }
        .security-badge svg {
            width: 16px;
            height: 16px;
        }
        @media (max-width: 576px) {
            .container {
                margin: 20px 15px;
                padding: 20px;
            }
            header h1 {
                font-size: 24px;
            }
        }
</style>
</head>
<body>

<header>
    <h1>💳 Secure Checkout</h1>
</header>

<div class="container">
    
    <?php 
    // Display the success message if payment was just processed
    if ($payment_message): 
    ?>
        <div class="alert-success">
            <?= $payment_message ?>
        </div>
    <?php endif; ?>

    <?php 
    // --- CONDITIONAL DISPLAY: Only show the product/form if a product is in session ---
    if (isset($_SESSION['current_product']) && !$payment_message): 
    ?>
    <div class="product">
        <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
        <h2><?= htmlspecialchars($product['name']) ?></h2>
        <p class="price">Total: **₱<?= number_format($product['price'], 2) ?>**</p>
    </div>

    <form method="POST">
        <h3>Choose Payment Method</h3>
        <div class="payment-options">
            <label>
                <input type="radio" name="payment_method" value="gcash" required>
                <img src="https://upload.wikimedia.org/wikipedia/commons/1/1b/GCash_logo.svg" class="gcash-logo" alt="GCash">
                GCash (Online Payment)
            </label>
            <label>
                <input type="radio" name="payment_method" value="cash" required>
                💵 Cash on Pickup / Counter
            </label>
        </div>

        <button type="submit" class="complete-btn">Complete Payment</button>
    </form>
    <?php elseif (!$payment_message): ?>
    <div class="product" style="text-align: center;">
        <h2 style="color: #6c757d; margin-top: 20px;">No pending payment.</h2>
        <p>Please select a menu item from the dashboard to proceed to checkout.</p>
    </div>
    <?php endif; ?>

    
    <a href="user.php" class="back-btn">⬅ Balik</a>
</div>

</body>
</html>