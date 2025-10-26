<?php
// add-to-cart.php - AJAX Handler for Adding Items to Cart
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit();
}

// Validate POST data
if (!isset($_POST['item_id']) || !isset($_POST['quantity'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit();
}

$item_id = intval($_POST['item_id']);
$quantity = intval($_POST['quantity']);

// Validate quantity
if ($quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid quantity']);
    exit();
}

// Include database to verify item exists
require_once 'config.php';

// Check if item exists and is available
$stmt = $conn->prepare("SELECT id, name FROM menu_items WHERE id = ? AND available = 1");
$stmt->bind_param("i", $item_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Item not available']);
    exit();
}

$item = $result->fetch_assoc();
$stmt->close();

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add or update item in cart
if (isset($_SESSION['cart'][$item_id])) {
    $_SESSION['cart'][$item_id] += $quantity;
} else {
    $_SESSION['cart'][$item_id] = $quantity;
}

// Get total cart count
$cart_count = array_sum($_SESSION['cart']);

echo json_encode([
    'success' => true, 
    'message' => 'Item added to cart successfully',
    'cart_count' => $cart_count,
    'item_name' => $item['name']
]);
?>