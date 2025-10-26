<?php
// ------------------- DATABASE CONNECTION -------------------
$host = "localhost";
$user = "root"; // default XAMPP username
$pass = "";
$dbname = "canteen_db";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ------------------- FETCH LATEST MENU ITEM -------------------
$search = "";
$sql = "SELECT * FROM menu_items WHERE available = 1 ORDER BY id DESC LIMIT 1";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = trim($_GET['search']);
    $sql = "SELECT * FROM menu_items 
            WHERE (name LIKE ? OR category LIKE ?) AND available = 1 
            ORDER BY id DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $param = "%" . $search . "%";
    $stmt->bind_param("ss", $param, $param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Latest Product - Canteen</title>
    <style>
       /* Enhanced Menu Page Styles */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    margin: 0;
    padding: 0;
    min-height: 100vh;
}

/* Header Styles */
header {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    padding: 20px 30px;
    text-align: center;
    box-shadow: 0 2px 15px rgba(0, 123, 255, 0.3);
    position: sticky;
    top: 0;
    z-index: 1000;
}

header h1 {
    font-size: 2em;
    font-weight: 600;
    margin-bottom: 5px;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
}

header p {
    font-size: 0.95em;
    opacity: 0.95;
    margin-top: 5px;
}

/* Search and Filter Bar */
.filter-bar {
    max-width: 1200px;
    margin: 30px auto 20px;
    padding: 0 20px;
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
}

.search-box {
    flex: 1;
    min-width: 250px;
    max-width: 400px;
    position: relative;
}

.search-box input {
    width: 100%;
    padding: 12px 45px 12px 20px;
    border: 2px solid #dee2e6;
    border-radius: 25px;
    font-size: 0.95em;
    transition: all 0.3s;
    background: white;
}

.search-box input:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 4px rgba(0, 123, 255, 0.1);
}

.search-icon {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    font-size: 1.2em;
}

.category-filter {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-btn {
    padding: 10px 20px;
    border: 2px solid #007bff;
    background: white;
    color: #007bff;
    border-radius: 20px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s;
    font-size: 0.9em;
}

.filter-btn:hover {
    background: #007bff;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0, 123, 255, 0.2);
}

.filter-btn.active {
    background: #007bff;
    color: white;
}

/* Menu Container */
.menu-container {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 30px;
    max-width: 1200px;
    margin: 0 auto;
    padding: 30px 20px;
    min-height: calc(100vh - 200px);
}

/* Menu Card */
.menu-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    transition: all 0.3s ease;
    position: relative;
    animation: fadeInUp 0.5s ease-out;
}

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

.menu-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
}

/* Image Container */
.menu-card-image {
    position: relative;
    width: 100%;
    height: 220px;
    overflow: hidden;
    background: #f8f9fa;
}

.menu-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}

.menu-card:hover img {
    transform: scale(1.1);
}

/* Badge Overlay */
.badge {
    position: absolute;
    top: 15px;
    right: 15px;
    background: #ff4757;
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 0.8em;
    font-weight: 600;
    z-index: 10;
    box-shadow: 0 2px 8px rgba(255, 71, 87, 0.4);
}

.badge.new {
    background: #28a745;
}

.badge.popular {
    background: #ffc107;
    color: #333;
}

.badge.sale {
    background: #ff4757;
}

/* Favorite Button */
.favorite-btn {
    position: absolute;
    top: 15px;
    left: 15px;
    background: rgba(255, 255, 255, 0.9);
    border: none;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2em;
    transition: all 0.3s;
    z-index: 10;
}

.favorite-btn:hover {
    background: white;
    transform: scale(1.1);
}

.favorite-btn.active {
    color: #ff4757;
}

/* Menu Info */
.menu-info {
    padding: 20px;
    text-align: center;
}

.menu-category {
    color: #6c757d;
    font-size: 0.85em;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 8px;
    font-weight: 600;
}

.menu-info h3 {
    margin: 10px 0;
    color: #333;
    font-size: 1.3em;
    font-weight: 600;
    min-height: 32px;
}

.menu-info p {
    color: #6c757d;
    font-size: 0.9em;
    line-height: 1.6;
    min-height: 45px;
    margin: 10px 0;
}

/* Rating */
.rating {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    margin: 10px 0;
}

.stars {
    color: #ffc107;
    font-size: 1em;
}

.rating-count {
    color: #6c757d;
    font-size: 0.85em;
    margin-left: 5px;
}

/* Price Section */
.price-section {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin: 15px 0;
}

.menu-info .price {
    font-weight: 700;
    color: #007bff;
    font-size: 1.5em;
    margin: 0;
}

.old-price {
    color: #adb5bd;
    text-decoration: line-through;
    font-size: 1em;
}

/* Button Container */
.button-group {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

/* Buy Button */
.buy-btn {
    flex: 1;
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    padding: 12px 24px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    font-size: 1em;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.2);
}

.buy-btn:hover {
    background: linear-gradient(135deg, #218838, #1aa179);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
}

.buy-btn:active {
    transform: translateY(0);
}

/* Quick View Button */
.quick-view-btn {
    background: #007bff;
    color: white;
    padding: 12px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s;
}

.quick-view-btn:hover {
    background: #0056b3;
}

/* No Results */
.no-results {
    text-align: center;
    color: #6c757d;
    font-size: 1.2em;
    margin: 60px 20px;
    padding: 40px;
    background: white;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    grid-column: 1 / -1;
}

.no-results-icon {
    font-size: 4em;
    margin-bottom: 20px;
    opacity: 0.5;
}

.no-results h3 {
    color: #495057;
    margin-bottom: 10px;
}

/* Loading State */
.loading {
    grid-column: 1 / -1;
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

/* Cart Badge (if header has cart icon) */
.cart-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #ff4757;
    color: white;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75em;
    font-weight: 700;
}

/* Responsive Design */
@media (max-width: 768px) {
    header h1 {
        font-size: 1.5em;
    }
    
    .menu-container {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
        padding: 20px 15px;
    }
    
    .filter-bar {
        flex-direction: column;
        padding: 0 15px;
    }
    
    .search-box {
        width: 100%;
        max-width: 100%;
    }
    
    .category-filter {
        width: 100%;
        justify-content: center;
    }
    
    .menu-card-image {
        height: 180px;
    }
    
    .menu-info h3 {
        font-size: 1.1em;
    }
    
    .button-group {
        flex-direction: column;
    }
}

@media (max-width: 480px) {
    .menu-container {
        grid-template-columns: 1fr;
    }
    
    header {
        padding: 15px 20px;
    }
    
    .filter-btn {
        padding: 8px 16px;
        font-size: 0.85em;
    }
    
    .menu-info .price {
        font-size: 1.3em;
    }
}
    </style>
</head>
<body>

<header>
    <h1>🍽️ Latest Menu Item</h1>
</header>

<div class="menu-container">
<?php
if ($result && $result->num_rows > 0):
    $row = $result->fetch_assoc();
?>
    <div class="menu-card">
        <img src="<?= htmlspecialchars($row['image']) ?>" alt="<?= htmlspecialchars($row['name']) ?>">
        <div class="menu-info">
            <h3><?= htmlspecialchars($row['name']) ?></h3>
            <p><?= htmlspecialchars($row['description']) ?></p>
            <div class="price">₱<?= number_format($row['price'], 2) ?></div>

            <form method="POST" action="payment.php">
                <input type="hidden" name="menu_id" value="<?= $row['id'] ?>">
                <input type="hidden" name="name" value="<?= htmlspecialchars($row['name']) ?>">
                <input type="hidden" name="price" value="<?= $row['price'] ?>">
                <input type="hidden" name="image" value="<?= htmlspecialchars($row['image']) ?>">
                <button type="submit" class="buy-btn">Buy</button>
            </form>
        </div>
    </div>
<?php
else:
    echo "<div class='no-results'>😕 No products found.</div>";
endif;
?>
</div>

</body>
</html>