<?php
// ------------------- DATABASE CONNECTION -------------------
$host = "localhost";
$user = "root"; // default XAMPP username
$pass = "";
$dbname = "canteen_db";

$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ------------------- ADD PRODUCT FUNCTIONALITY -------------------
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Safely check if form fields exist
    $name = isset($_POST['name']) ? trim($_POST['name']) : "";
    $description = isset($_POST['description']) ? trim($_POST['description']) : "";
    $price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $category = isset($_POST['category']) ? trim($_POST['category']) : "";
    $available = isset($_POST['available']) ? 1 : 0;

    // Image upload handling
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $image_path = "default-food.png"; // Default image

    if (isset($_FILES["image"]) && !empty($_FILES["image"]["name"])) {
        $image_name = basename($_FILES["image"]["name"]);
        $target_file = $target_dir . time() . "_" . $image_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        $check = getimagesize($_FILES["image"]["tmp_name"]);
        if ($check !== false) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image_path = $target_file;
            }
        }
    }

    // Validation
    if (!empty($name) && $price > 0 && !empty($category)) {
        // Prepare statement
        $stmt = $conn->prepare("INSERT INTO menu_items (name, description, price, category, image, available) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdssi", $name, $description, $price, $category, $image_path, $available);

        if ($stmt->execute()) {
            $message = "<p style='color:green;'>✅ New menu item added successfully!</p>";
        } else {
            $message = "<p style='color:red;'>❌ Database Error: " . $stmt->error . "</p>";
        }
        $stmt->close();
    } else {
        $message = "<p style='color:red;'>⚠️ Please fill in all required fields properly.</p>";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New Menu Item</title>
    <style>
       * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 40px 20px;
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
    animation: float 20s infinite ease-in-out;
    z-index: 0;
}

body::before {
    width: 400px;
    height: 400px;
    top: -200px;
    right: -200px;
    animation-delay: -5s;
}

body::after {
    width: 300px;
    height: 300px;
    bottom: -150px;
    left: -150px;
    animation-delay: -10s;
}

@keyframes float {
    0%, 100% {
        transform: translate(0, 0) rotate(0deg);
    }
    33% {
        transform: translate(30px, -50px) rotate(120deg);
    }
    66% {
        transform: translate(-20px, 20px) rotate(240deg);
    }
}

.container {
    background: white;
    padding: 40px 45px;
    border-radius: 20px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    width: 100%;
    max-width: 480px;
    animation: fadeInUp 0.6s ease-out;
    position: relative;
    z-index: 1;
    overflow: hidden;
}

/* Decorative corner accent */
.container::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    opacity: 0.1;
    border-radius: 0 20px 0 100%;
}

/* Decorative line under header */
.container::after {
    content: '';
    position: absolute;
    top: 80px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 4px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    border-radius: 2px;
}

h2 {
    text-align: center;
    color: #333;
    font-size: 28px;
    margin-bottom: 35px;
    animation: slideInDown 0.7s ease-out;
    position: relative;
    padding-bottom: 15px;
}

label {
    display: block;
    margin-top: 20px;
    font-weight: 600;
    color: #333;
    font-size: 14px;
    position: relative;
    padding-left: 8px;
    transition: color 0.3s ease;
}

label::before {
    content: '▸';
    position: absolute;
    left: -5px;
    color: #667eea;
    font-weight: bold;
}

input[type="text"], 
input[type="number"], 
textarea, 
select {
    width: 100%;
    padding: 14px 18px;
    border: 2px solid #e0e0e0;
    border-radius: 10px;
    margin-top: 8px;
    font-size: 15px;
    transition: all 0.3s ease;
    background: #f8f9fa;
    font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}

input[type="text"]:focus, 
input[type="number"]:focus, 
textarea:focus, 
select:focus {
    outline: none;
    border-color: #667eea;
    background: white;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    transform: translateY(-2px);
}

textarea {
    resize: vertical;
    min-height: 100px;
}

select {
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23333' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 18px center;
    padding-right: 45px;
}

input[type="file"] {
    margin-top: 8px;
    padding: 10px;
    border: 2px dashed #e0e0e0;
    border-radius: 10px;
    background: #f8f9fa;
    transition: all 0.3s ease;
    cursor: pointer;
    width: 100%;
}

input[type="file"]:hover {
    border-color: #667eea;
    background: white;
}

input[type="file"]::file-selector-button {
    padding: 8px 16px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    margin-right: 10px;
    transition: all 0.3s ease;
}

input[type="file"]::file-selector-button:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
}

button {
    margin-top: 30px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    padding: 16px;
    width: 100%;
    color: white;
    font-size: 16px;
    font-weight: 700;
    border-radius: 10px;
    cursor: pointer;
    text-transform: uppercase;
    letter-spacing: 1px;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

button::before {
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

button:hover::before {
    width: 300px;
    height: 300px;
}

button:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
}

button:active {
    transform: translateY(0);
}

.message {
    text-align: center;
    margin-bottom: 20px;
    padding: 12px;
    border-radius: 10px;
    font-weight: 600;
    animation: slideInDown 0.5s ease-out;
}

.message.success {
    background: #d3f9d8;
    color: #2b8a3e;
    border: 2px solid #51cf66;
}

.message.error {
    background: #ffe3e3;
    color: #c92a2a;
    border: 2px solid #ff6b6b;
}

.message.info {
    background: #e7f5ff;
    color: #1971c2;
    border: 2px solid #339af0;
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
        transform: translateY(-20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Input placeholder styling */
input::placeholder,
textarea::placeholder {
    color: #999;
}

/* Validation styling */
input:invalid:not(:placeholder-shown),
textarea:invalid:not(:placeholder-shown) {
    border-color: #ff6b6b;
}

input:valid:not(:placeholder-shown),
textarea:valid:not(:placeholder-shown) {
    border-color: #51cf66;
}

/* Loading state for button */
button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

button:disabled:hover {
    transform: none;
}

/* Responsive design */
@media (max-width: 768px) {
    body {
        padding: 20px 15px;
    }

    .container {
        padding: 30px 25px;
        max-width: 100%;
    }

    h2 {
        font-size: 24px;
        margin-bottom: 25px;
    }

    input[type="text"], 
    input[type="number"], 
    textarea, 
    select {
        font-size: 14px;
    }

    button {
        font-size: 14px;
        padding: 14px;
    }
}
    </style>
</head>
<body>

<div class="container">
    <h2>➕ Add New Menu Item</h2>
    <div class="message"><?= $message ?></div>

    <form method="POST" enctype="multipart/form-data">
        <label>Product Name *</label>
        <input type="text" name="name" required>

        <label>Description</label>
        <textarea name="description" rows="3"></textarea>

        <label>Price (₱) *</label>
        <input type="number" step="0.01" name="price" required>

        <label>Category *</label>
        <select name="category" required>
            <option value="">-- Select Category --</option>
            <option>Main Course</option>
            <option>Noodles</option>
            <option>Appetizer</option>
            <option>Breakfast</option>
            <option>Beverage</option>
            <option>Dessert</option>
        </select>

        <label>Product Image</label>
        <input type="file" name="image" accept="image/*">

        <label>
            <input type="checkbox" name="available" checked> Available
        </label>

        <button type="submit">Add Menu Item</button>
    </form>
</div>

</body>
</html>
