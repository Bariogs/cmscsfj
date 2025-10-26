<?php
// cart.php - Shopping Cart Page
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database configuration
require_once 'config.php';

$user_id = $_SESSION['user_id'];

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_quantity'])) {
        $item_id = intval($_POST['item_id']);
        $quantity = intval($_POST['quantity']);
        
        if ($quantity > 0) {
            $_SESSION['cart'][$item_id] = $quantity;
        } else {
            unset($_SESSION['cart'][$item_id]);
        }
    } elseif (isset($_POST['remove_item'])) {
        $item_id = intval($_POST['item_id']);
        unset($_SESSION['cart'][$item_id]);
    } elseif (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Redirect to prevent form resubmission
    header("Location: cart.php");
    exit();
}

// Get cart items from database
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $item_ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($item_ids), '?'));
    
    $sql = "SELECT id, name, price, image FROM menu_items WHERE id IN ($placeholders)";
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - Canteen Management System</title>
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
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-title {
            text-align: center;
            color: #3b82f6;
            font-size: 2.2em;
            margin-bottom: 30px;
        }

        .cart-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        .cart-items {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .empty-cart {
            text-align: center;
            padding: 50px;
            color: #6b7280;
        }

        .empty-cart h3 {
            font-size: 1.5em;
            margin-bottom: 20px;
        }

        .cart-item {
            display: flex;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
            align-items: center;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
        }

        .item-details {
            flex: 1;
        }

        .item-details h4 {
            font-size: 1.1em;
            margin-bottom: 5px;
            color: #1f2937;
        }

        .item-details .price {
            color: #10b981;
            font-weight: 700;
            font-size: 1.2em;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-controls button {
            width: 35px;
            height: 35px;
            border: none;
            background: #3b82f6;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1.2em;
            transition: all 0.2s;
        }

        .quantity-controls button:hover {
            background: #2563eb;
        }

        .quantity-controls input {
            width: 60px;
            text-align: center;
            padding: 8px;
            border: 1px solid #e5e7eb;
            border-radius: 5px;
            font-size: 1em;
        }

        .remove-btn {
            padding: 8px 15px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
        }

        .remove-btn:hover {
            background: #c82333;
        }

        .cart-summary {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            height: fit-content;
        }

        .cart-summary h3 {
            color: #3b82f6;
            margin-bottom: 20px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .summary-row.total {
            font-size: 1.3em;
            font-weight: 700;
            color: #1f2937;
            border-bottom: none;
            margin-top: 10px;
        }

        .checkout-btn {
            width: 100%;
            padding: 15px;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1.1em;
            font-weight: 700;
            cursor: pointer;
            margin-top: 20px;
            transition: all 0.2s;
        }

        .checkout-btn:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        .clear-cart-btn {
            width: 100%;
            padding: 10px;
            background: #6b7280;
            color: white;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.2s;
        }

        .clear-cart-btn:hover {
            background: #4b5563;
        }

        @media (max-width: 768px) {
            .cart-container {
                grid-template-columns: 1fr;
            }

            .cart-item {
                flex-direction: column;
                text-align: center;
            }

            .cart-item img {
                width: 150px;
                height: 150px;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <a href="user.php" class="logo">Canteen 🍴</a>
    <a href="menu.php" class="header-link">← Back to Menu</a>
</div>

<div class="container">
    <h1 class="page-title">Shopping Cart 🛒</h1>

    <?php if (empty($cart_items)): ?>
    <div class="cart-items">
        <div class="empty-cart">
            <h3>Your cart is empty</h3>
            <p>Add some delicious items to your cart!</p>
            <a href="menu.php" class="header-link" style="display: inline-block; margin-top: 20px;">
                Browse Menu
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="cart-container">
        <div class="cart-items">
            <?php foreach ($cart_items as $item): ?>
            <div class="cart-item">
                <img src="<?php echo htmlspecialchars($item['image']); ?>" 
                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                     onerror="this.src='images/default-food.png'">
                
                <div class="item-details">
                    <h4><?php echo htmlspecialchars($item['name']); ?></h4>
                    <p class="price">₱<?php echo number_format($item['price'], 2); ?></p>
                    <p style="color: #6b7280; margin-top: 5px;">
                        Subtotal: ₱<?php echo number_format($item['subtotal'], 2); ?>
                    </p>
                </div>

                <form method="POST" class="quantity-controls">
                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                    <button type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">-</button>
                    <input type="number" id="qty-<?php echo $item['id']; ?>" 
                           value="<?php echo $item['quantity']; ?>" min="1" readonly>
                    <button type="button" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">+</button>
                </form>

                <form method="POST" style="display: inline;">
                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                    <button type="submit" name="remove_item" class="remove-btn" 
                            onclick="return confirm('Remove this item from cart?')">Remove</button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="cart-summary">
            <h3>Order Summary</h3>
            <div class="summary-row">
                <span>Items (<?php echo count($cart_items); ?>)</span>
                <span>₱<?php echo number_format($total, 2); ?></span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span>₱<?php echo number_format($total, 2); ?></span>
            </div>

            <form method="POST" action="checkout.php">
                <button type="submit" class="checkout-btn">Proceed to Checkout</button>
            </form>

            <form method="POST">
                <button type="submit" name="clear_cart" class="clear-cart-btn"
                        onclick="return confirm('Clear all items from cart?')">Clear Cart</button>
            </form>
        </div>
    </div>
    <?php endif;