<?php
// add-product.php - Handle product addition
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Include database configuration
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = trim($_POST['product_name']);
    $product_price = floatval($_POST['product_price']);
    $product_description = trim($_POST['product_description']);
    
    // Validate inputs
    if (empty($product_name) || $product_price <= 0) {
        $_SESSION['error'] = "Please provide valid product name and price.";
        header("Location: admin.php");
        exit();
    }
    
    // Handle file upload
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = $_FILES['product_image']['type'];
        $file_size = $_FILES['product_image']['size'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        // Validate file type
        if (!in_array($file_type, $allowed_types)) {
            $_SESSION['error'] = "Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.";
            header("Location: admin.php");
            exit();
        }
        
        // Validate file size
        if ($file_size > $max_size) {
            $_SESSION['error'] = "File size too large. Maximum size is 5MB.";
            header("Location: admin.php");
            exit();
        }
        
        // Create uploads directory if it doesn't exist
        $upload_dir = 'uploads/products/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Generate unique filename
        $file_extension = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $unique_filename = uniqid('product_', true) . '.' . $file_extension;
        $upload_path = $upload_dir . $unique_filename;
        
        // Move uploaded file
        if (move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_path)) {
            // Insert product into database
            $stmt = $conn->prepare("INSERT INTO products (name, description, price, image_path, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())");
            $stmt->bind_param("ssds", $product_name, $product_description, $product_price, $upload_path);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Product added successfully!";
            } else {
                // Delete uploaded file if database insert fails
                unlink($upload_path);
                $_SESSION['error'] = "Failed to add product to database: " . $conn->error;
            }
            
            $stmt->close();
        } else {
            $_SESSION['error'] = "Failed to upload image.";
        }
    } else {
        $_SESSION['error'] = "Please upload a product image.";
    }
    
    header("Location: admin.php");
    exit();
} else {
    header("Location: admin.php");
    exit();
}
?>