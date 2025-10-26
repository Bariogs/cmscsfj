<?php
// menu.php - Product Catalog View
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database configuration
require_once 'config.php';

// Get search query if exists
$search_query = isset($_GET['query']) ? sanitize_input($_GET['query']) : '';

// Build SQL query
if (!empty($search_query)) {
    $sql = "SELECT * FROM menu_items WHERE available = 1 AND name LIKE ? ORDER BY category, name";
    $stmt = $conn->prepare($sql);
    $search_param = "%{$search_query}%";
    $stmt->bind_param("s", $search_param);
} else {
    $sql = "SELECT * FROM menu_items WHERE available = 1 ORDER BY category, name";
    $stmt = $conn->prepare($sql);
}

$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get user info for header
$user_name = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Canteen Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ---------------------------------------- */
        /* GLOBAL STYLES */
        /* ---------------------------------------- */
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

        /* ---------------------------------------- */
        /* HEADER NAVIGATION */
        /* ---------------------------------------- */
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
            letter-spacing: -0.5px;
        }

        .search-container {
            display: flex;
            align-items: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            border-radius: 50px;
            overflow: hidden;
        }

        .search-container input[type="text"] {
            padding: 12px 20px;
            border: none;
            border-right: 1px solid #e5e7eb;
            outline: none;
            width: 350px;
            font-size: 1em;
        }

        .search-container button {
            padding: 12px 20px;
            background-color: #1d4ed8;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 1em;
            font-weight: 600;
            transition: all 0.2s;
        }

        .search-container button:hover {
            background-color: #1e40af;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .header-link {
            text-decoration: none;
            padding: 10px 20px;
            background-color: #10b981;
            color: white;
            border-radius: 50px;
            font-size: 0.95em;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
            transition: all 0.2s;
        }

        .header-link:hover {
            background-color: #059669;
            transform: translateY(-1px);
        }

        .cart-link {
            background-color: #f59e0b;
            box-shadow: 0 4px 10px rgba(245, 158, 11, 0.3);
        }

        .cart-link:hover {
            background-color: #d97706;
        }

        /* ---------------------------------------- */
        /* MAIN CONTENT */
        /* ---------------------------------------- */
        .container {
            max-width: 1280px;
            margin: 30px auto;
            padding: 0 24px;
        }

        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .page-header h2 {
            color: #3b82f6;
            font-weight: 700;
            font-size: 2.2em;
            letter-spacing: -0.5px;
            border-bottom: 2px solid #e0e7ff;
            padding-bottom: 15px;
            display: inline-block;
        }

        .category-filter {
            margin: 20px 0;
            text-align: center;
        }

        .category-filter button {
            padding: 10px 20px;
            margin: 5px;
            border: 2px solid #1d4ed8;
            background: white;
            color: #1d4ed8;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
        }

        .category-filter button:hover,
        .category-filter button.active {
            background: #1d4ed8;
            color: white;
        }

        #no-products-message {
            text-align: center;
            margin-top: 50px;
            padding: 30px;
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            font-size: 1.1em;
            color: #4b5563;
        }

        /* ---------------------------------------- */
        /* PRODUCT LIST STYLES */
        /* ---------------------------------------- */
        .product-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            padding: 0;
        }

        .product-card {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1);
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: 100%;
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .product-card:hover {
            transform: scale(1.02);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
        }

        .product-card img {
            width: 100%;
            max-height: 180px;
            object-fit: cover;
            border-radius: 8px;
            margin: 0 auto 15px;
            display: block;
            background-color: #f9fafb;
        }

        .product-card h4 {
            margin: 10px 0 5px;
            font-size: 1.15em;
            color: #1f2937;
            min-height: 3.5em;
            flex-grow: 1;
            font-weight: 600;
        }

        .product-card .category-badge {
            display: inline-block;
            padding: 4px 12px;
            background-color: #e0e7ff;
            color: #3b82f6;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .product-card p {
            color: #10b981;
            font-weight: 700;
            font-size: 1.6em;
            margin: 5px 0 20px;
            flex-shrink: 0;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: auto;
            flex-shrink: 0;
        }

        .add-to-cart-btn {
            padding: 12px 20px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 0.95em;
            font-weight: 600;
            transition: all 0.3s ease;
            background-color: #10b981;
            color: white;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.4);
            flex: 1;
        }

        .add-to-cart-btn:hover {
            background-color: #059669;
            box-shadow: 0 6px 15px rgba(16, 185, 129, 0.6);
            transform: translateY(-2px);
        }

        .buy-now-btn {
            padding: 12px 20px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 0.95em;
            font-weight: 600;
            transition: all 0.3s ease;
            background-color: #3b82f6;
            color: white;
            box-shadow: 0 4px 10px rgba(59, 130, 246, 0.4);
            flex: 1;
        }

        .buy-now-btn:hover {
            background-color: #2563eb;
            box-shadow: 0 6px 15px rgba(59, 130, 246, 0.6);
            transform: translateY(-2px);
        }

        /* ---------------------------------------- */
        /* MEDIA QUERIES for Responsiveness */
        /* ---------------------------------------- */
        @media (max-width: 768px) {
            .header {
                padding: 15px 20px;
                flex-wrap: wrap;
            }

            .search-container {
                order: 3;
                width: 100%;
                margin-top: 15px;
            }

            .search-container input[type="text"] {
                width: 100%;
            }

            .container {
                padding: 0 15px;
            }

            .product-list {
                grid-template-columns: 1fr;
            }

            .page-header h2 {
                font-size: 1.8em;
            }

            .product-card img {
                max-height: 150px;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>

<!-- Header Navigation -->
<div class="header">
    <a href="user.php" class="logo">Canteen 🍴</a>

    <form method="GET" action="menu.php" class="search-container">
        <input type="text" name="query" placeholder="Search menu items..." 
               value="<?php echo htmlspecialchars($search_query); ?>">
        <button type="submit">Search</button>
    </form>
    
    <div class="header-actions">
        <a href="cart.php" class="header-link cart-link">🛒 Cart</a>
        <a href="order-history.php" class="header-link">📦 Orders</a>
    </div>
</div>

<!-- Main Content -->
<div class="container">
    <div class="page-header">
        <h2>
            <?php 
            if (!empty($search_query)) {
                echo 'Search Results for: "' . htmlspecialchars($search_query) . '"';
            } else {
                echo 'Our Menu';
            }
            ?>
        </h2>
    </div>

    <!-- Category Filter -->
    <div class="category-filter">
        <button onclick="filterByCategory('all')" class="active" id="filter-all">All Items</button>
        <button onclick="filterByCategory('Breakfast')" id="filter-breakfast">Breakfast</button>
        <button onclick="filterByCategory('Main Course')" id="filter-main">Main Course</button>
        <button onclick="filterByCategory('Noodles')" id="filter-noodles">Noodles</button>
        <button onclick="filterByCategory('Appetizer')" id="filter-appetizer">Appetizer</button>
        <button onclick="filterByCategory('Dessert')" id="filter-dessert">Dessert</button>
        <button onclick="filterByCategory('Beverage')" id="filter-beverage">Beverage</button>
    </div>

    <?php if (count($products) > 0): ?>
    <div class="product-list" id="productList">
        <?php foreach ($products as $product): ?>
        <div class="product-card" data-category="<?php echo htmlspecialchars($product['category']); ?>">
            <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                 onerror="this.src='images/default-food.png'">
            <span class="category-badge"><?php echo htmlspecialchars($product['category']); ?></span>
            <h4><?php echo htmlspecialchars($product['name']); ?></h4>
            <?php if (!empty($product['description'])): ?>
            <p style="font-size: 0.9em; color: #6b7280; margin: 5px 0;">
                <?php echo htmlspecialchars($product['description']); ?>
            </p>
            <?php endif; ?>
            <p>₱<?php echo number_format($product['price'], 2); ?></p>
            <div class="action-buttons">
                <button class="add-to-cart-btn" 
                        onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>)">
                    Add to Cart
                </button>
                <button class="buy-now-btn" 
                        onclick="buyNow(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>', <?php echo $product['price']; ?>)">
                    Buy Now
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div id="no-products-message">
        <?php 
        if (!empty($search_query)) {
            echo 'Sorry, no products were found matching "' . htmlspecialchars($search_query) . '".';
        } else {
            echo 'No products available at the moment.';
        }
        ?>
    </div>
    <?php endif; ?>
</div>

<script>
// Category filtering
function filterByCategory(category) {
    const cards = document.querySelectorAll('.product-card');
    const buttons = document.querySelectorAll('.category-filter button');
    
    // Update active button
    buttons.forEach(btn => btn.classList.remove('active'));
    if (category === 'all') {
        document.getElementById('filter-all').classList.add('active');
    } else {
        event.target.classList.add('active');
    }
    
    // Filter cards
    cards.forEach(card => {
        if (category === 'all' || card.dataset.category === category) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

// Add to cart function
function addToCart(id, name, price) {
    // Send AJAX request to add item to cart
    fetch('add-to-cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `item_id=${id}&quantity=1`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`✅ ${name} added to cart!`);
        } else {
            alert('❌ Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('❌ Failed to add item to cart.');
    });
}

// Buy now function
function buyNow(id, name, price) {
    // Redirect to checkout with single item
    window.location.href = `checkout.php?item_id=${id}&quantity=1&buy_now=1`;
}

// Show success message if redirected from cart
<?php if (isset($_GET['added'])): ?>
alert('✅ Item added to cart successfully!');
window.history.replaceState({}, document.title, 'menu.php');
<?php endif; ?>
</script>

</body>
</html>