<?php
// user.php - User Dashboard
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: login.php");
    exit();
}

// Include database configuration
require_once 'config.php';

// Get user information
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['email'];
$user_contact = $_SESSION['contact'];
$profile_image = $_SESSION['profile_image'] ?? 'default-profile.png';

// Handle search if submitted
$search_query = '';
if (isset($_GET['query'])) {
    $search_query = sanitize_input($_GET['query']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Canteen Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Enhanced Dashboard - Modern & Professional Design */

/* --- 1. Global Variables & Body (Enhanced) --- */
:root {
    --primary-blue: #1d4ed8;
    --primary-hover: #1e40af;
    --primary-light: #3b82f6;
    --success-green: #10b981;
    --success-hover: #059669;
    --danger-red: #dc3545;
    --danger-hover: #c82333;
    --warning-yellow: #f59e0b;
    --info-blue: #3b82f6;
    --text-dark: #1f2937;
    --text-muted: #6b7280;
    --background-light: #f9fafb;
    --background-white: #ffffff;
    --border-light: #e5e7eb;
    --border-medium: #d1d5db;
    --radius-pill: 50px;
    --radius-card: 12px;
    --radius-btn: 8px;
    --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
    --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
    --shadow-lg: 0 10px 30px rgba(0, 0, 0, 0.15);
    --shadow-xl: 0 20px 40px rgba(0, 0, 0, 0.2);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, var(--background-light) 0%, #e5e7eb 100%);
    color: var(--text-dark);
    line-height: 1.6;
    min-height: 100vh;
}

/* ------------------ NAVIGATION BAR (HEADER) (Enhanced) ------------------ */
.header {
    background: linear-gradient(135deg, var(--background-white) 0%, #fefefe 100%);
    padding: 15px 50px;
    box-shadow: var(--shadow-md);
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    z-index: 999;
    backdrop-filter: blur(10px);
    border-bottom: 1px solid var(--border-light);
}

/* Logo with Animation */
.logo {
    font-size: 1.8em;
    font-weight: 800;
    color: var(--primary-blue);
    text-decoration: none;
    letter-spacing: -0.5px;
    position: relative;
    transition: all 0.3s;
}

.logo:hover {
    color: var(--primary-light);
    transform: scale(1.05);
}

.logo::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--primary-blue), var(--primary-light));
    transition: width 0.3s ease;
}

.logo:hover::after {
    width: 100%;
}

/* Search Bar and Button (Enhanced with Icon Support) */
.search-container {
    display: flex;
    align-items: center;
    background: var(--background-white);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
    border: 2px solid transparent;
    border-radius: var(--radius-pill);
    overflow: hidden;
    transition: all 0.3s;
}

.search-container:focus-within {
    border-color: var(--primary-blue);
    box-shadow: 0 4px 12px rgba(29, 78, 216, 0.15);
    transform: translateY(-1px);
}

.search-container input[type="text"] {
    padding: 12px 20px;
    border: none;
    outline: none;
    width: 350px;
    font-size: 0.95em;
    background: transparent;
    color: var(--text-dark);
    font-family: 'Poppins', sans-serif;
}

.search-container input[type="text"]::placeholder {
    color: var(--text-muted);
}

.search-container button {
    padding: 12px 24px;
    background: linear-gradient(135deg, var(--primary-blue), var(--primary-hover));
    color: white;
    border: none;
    cursor: pointer;
    font-size: 0.95em;
    font-weight: 600;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Poppins', sans-serif;
}

.search-container button:hover {
    background: linear-gradient(135deg, var(--primary-hover), #1e3a8a);
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(29, 78, 216, 0.3);
}

.search-container button:active {
    transform: scale(0.98);
}

/* ------------------ USER ICONS CONTAINER (Enhanced) ------------------ */
.user-actions {
    display: flex;
    gap: 20px;
    align-items: center;
    position: relative;
}

/* Notification Badge */
.notification-badge {
    position: relative;
}

.notification-badge::after {
    content: attr(data-count);
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--danger-red);
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7em;
    font-weight: 700;
    border: 2px solid white;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.1); }
}

/* Profile Button Styling (Enhanced) */
.profile-button {
    background: var(--background-light);
    border: 2px solid transparent;
    cursor: pointer;
    font-size: 1.6em;
    color: var(--text-dark);
    padding: 10px;
    border-radius: 50%;
    transition: all 0.3s;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
}

.profile-button:hover {
    color: var(--primary-blue);
    background-color: #dbeafe;
    border-color: var(--primary-blue);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.profile-button.active {
    color: var(--primary-blue);
    background-color: #dbeafe;
    border-color: var(--primary-blue);
    box-shadow: 0 0 0 4px rgba(29, 78, 216, 0.1);
}

/* Cart Button with Badge */
.cart-button {
    position: relative;
    background: var(--background-light);
    border: 2px solid transparent;
    cursor: pointer;
    font-size: 1.6em;
    color: var(--text-dark);
    padding: 10px;
    border-radius: 50%;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
}

.cart-button:hover {
    color: var(--success-green);
    background-color: #d1fae5;
    border-color: var(--success-green);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.cart-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--danger-red);
    color: white;
    border-radius: 50%;
    width: 22px;
    height: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.6em;
    font-weight: 700;
    border: 2px solid white;
}

/* Order History Button Style (Enhanced) */
.history-button {
    text-decoration: none;
    padding: 12px 24px;
    background: linear-gradient(135deg, var(--success-green), var(--success-hover));
    color: white;
    border-radius: var(--radius-pill);
    font-size: 0.95em;
    font-weight: 600;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25);
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.history-button:hover {
    background: linear-gradient(135deg, var(--success-hover), #047857);
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.35);
    transform: translateY(-2px);
}

.history-button:active {
    transform: translateY(0);
}

/* ------------------ PROFILE INFO MODAL (Dropdown Style) (Enhanced) ------------------ */
#profileInfo {
    position: absolute;
    top: 60px;
    right: 0;
    background: linear-gradient(135deg, var(--background-white) 0%, #fefefe 100%);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-lg);
    width: 320px;
    padding: 25px;
    z-index: 1000;
    display: none;
    text-align: left;
    transform-origin: top right;
    animation: scaleIn 0.2s ease-out;
}

@keyframes scaleIn {
    from { 
        opacity: 0; 
        transform: scale(0.9) translateY(-10px); 
    }
    to { 
        opacity: 1; 
        transform: scale(1) translateY(0); 
    }
}

#profileInfo::before {
    content: '';
    position: absolute;
    top: -8px;
    right: 20px;
    width: 0;
    height: 0;
    border-left: 8px solid transparent;
    border-right: 8px solid transparent;
    border-bottom: 8px solid white;
}

#profileInfo h4 {
    margin-top: 0;
    color: var(--primary-blue);
    border-bottom: 2px solid var(--primary-blue);
    padding-bottom: 12px;
    margin-bottom: 20px;
    font-size: 1.3em;
    display: flex;
    align-items: center;
    gap: 10px;
}

.profile-header {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--border-light);
}

.profile-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary-blue), var(--primary-light));
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5em;
    font-weight: 700;
}

.profile-name {
    flex: 1;
}

.profile-name h5 {
    font-size: 1.1em;
    color: var(--text-dark);
    margin-bottom: 3px;
}

.profile-name span {
    font-size: 0.85em;
    color: var(--text-muted);
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding: 8px 0;
    transition: background 0.2s;
}

.detail-item:hover {
    background: var(--background-light);
    padding: 8px 10px;
    margin: 0 -10px 12px;
    border-radius: var(--radius-btn);
}

.detail-label {
    font-weight: 600;
    color: var(--text-muted);
    flex-shrink: 0;
    margin-right: 15px;
    font-size: 0.9em;
    display: flex;
    align-items: center;
    gap: 8px;
}

.detail-value {
    color: var(--text-dark);
    text-align: right;
    word-break: break-word;
    font-size: 0.9em;
    font-weight: 500;
}

.divider {
    height: 1px;
    background: var(--border-light);
    margin: 15px 0;
}

.profile-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 20px;
}

.action-link {
    padding: 10px 15px;
    background: var(--background-light);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-btn);
    text-decoration: none;
    color: var(--text-dark);
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 10px;
    transition: all 0.2s;
    font-size: 0.9em;
}

.action-link:hover {
    background: var(--primary-blue);
    color: white;
    border-color: var(--primary-blue);
    transform: translateX(5px);
}

.logout-btn {
    width: 100%;
    padding: 12px;
    margin-top: 15px;
    background: linear-gradient(135deg, var(--danger-red), var(--danger-hover));
    color: white;
    border: none;
    border-radius: var(--radius-btn);
    cursor: pointer;
    font-weight: 700;
    font-size: 0.95em;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(220, 53, 69, 0.25);
}

.logout-btn:hover {
    background: linear-gradient(135deg, var(--danger-hover), #bd2130);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(220, 53, 69, 0.35);
}

.logout-btn:active {
    transform: translateY(0);
}

/* ------------------ MAIN CONTENT (Enhanced) ------------------ */
.main-content {
    padding: 60px 20px;
    max-width: 1300px;
    margin: 0 auto;
}

/* Hero Section */
.hero-section {
    text-align: center;
    margin-bottom: 60px;
    animation: fadeInUp 0.6s ease-out;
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

.main-content h1 {
    color: var(--primary-blue);
    font-size: 3em;
    margin-bottom: 15px;
    font-weight: 800;
    background: linear-gradient(135deg, var(--primary-blue), var(--primary-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.main-content .subtitle {
    font-size: 1.2em;
    color: var(--text-muted);
    margin-bottom: 30px;
    max-width: 600px;
    margin-left: auto;
    margin-right: auto;
}

/* Stats Section */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 50px;
}

.stat-card {
    background: linear-gradient(135deg, var(--primary-blue), var(--primary-light));
    color: white;
    padding: 25px;
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-md);
    transition: all 0.3s;
    text-align: center;
}

.stat-card:nth-child(2) {
    background: linear-gradient(135deg, var(--success-green), var(--success-hover));
}

.stat-card:nth-child(3) {
    background: linear-gradient(135deg, var(--warning-yellow), #d97706);
}

.stat-card:nth-child(4) {
    background: linear-gradient(135deg, #8b5cf6, #7c3aed);
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-xl);
}

.stat-value {
    font-size: 2.5em;
    font-weight: 800;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.95em;
    opacity: 0.95;
    font-weight: 500;
}

/* Quick Actions Section */
.section-title {
    font-size: 2em;
    color: var(--text-dark);
    margin-bottom: 30px;
    font-weight: 700;
    text-align: center;
}

.quick-actions {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 25px;
    margin-top: 40px;
}

.action-card {
    background: var(--background-white);
    padding: 35px;
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-md);
    transition: all 0.3s;
    text-decoration: none;
    color: var(--text-dark);
    border: 2px solid transparent;
    position: relative;
    overflow: hidden;
}

.action-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-blue), var(--primary-light));
    transform: scaleX(0);
    transition: transform 0.3s;
}

.action-card:hover::before {
    transform: scaleX(1);
}

.action-card:hover {
    transform: translateY(-8px);
    box-shadow: var(--shadow-lg);
    border-color: var(--primary-blue);
}

.action-icon {
    font-size: 3em;
    margin-bottom: 15px;
    display: block;
}

.action-card h3 {
    color: var(--primary-blue);
    margin-bottom: 12px;
    font-size: 1.4em;
    font-weight: 700;
}

.action-card p {
    font-size: 0.95em;
    margin: 0;
    color: var(--text-muted);
    line-height: 1.6;
}

.action-arrow {
    margin-top: 15px;
    color: var(--primary-blue);
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: gap 0.3s;
}

.action-card:hover .action-arrow {
    gap: 10px;
}

/* Recent Activity Section */
.recent-activity {
    background: var(--background-white);
    padding: 30px;
    border-radius: var(--radius-card);
    box-shadow: var(--shadow-md);
    margin-top: 50px;
}

.activity-item {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border-bottom: 1px solid var(--border-light);
    transition: background 0.2s;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-item:hover {
    background: var(--background-light);
    border-radius: var(--radius-btn);
}

.activity-icon {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: var(--background-light);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3em;
}

.activity-details {
    flex: 1;
}

.activity-title {
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 3px;
}

.activity-time {
    font-size: 0.85em;
    color: var(--text-muted);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .main-content h1 {
        font-size: 2.5em;
    }
    
    .quick-actions {
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    }
}

@media (max-width: 768px) {
    .header {
        padding: 15px 20px;
        flex-wrap: wrap;
        gap: 15px;
    }

    .search-container {
        order: 3;
        width: 100%;
    }

    .search-container input[type="text"] {
        width: 100%;
    }

    .user-actions {
        gap: 12px;
    }

    .history-button {
        padding: 10px 18px;
        font-size: 0.85em;
    }

    #profileInfo {
        width: 280px;
        right: -10px;
    }

    .main-content {
        padding: 40px 15px;
    }

    .main-content h1 {
        font-size: 2em;
    }

    .main-content .subtitle {
        font-size: 1em;
    }

    .quick-actions {
        grid-template-columns: 1fr;
        gap: 20px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 480px) {
    .logo {
        font-size: 1.4em;
    }

    .profile-button,
    .cart-button {
        width: 40px;
        height: 40px;
        font-size: 1.3em;
    }

    #profileInfo {
        width: calc(100vw - 30px);
        right: 15px;
        left: 15px;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .stat-value {
        font-size: 2em;
    }
}
    </style>
</head>
<body>

<div class="header">
    <a href="user.php" class="logo">Canteen 🍽️</a>

    <form method="GET" action="search.php" class="search-container">
        <input type="text" name="query" id="searchInput" placeholder="Search menu items..." 
               value="<?php echo htmlspecialchars($search_query); ?>">
        <button type="submit" id="searchButton">Search</button>
    </form>
    
    <div class="user-actions">
        <a href="view_history_order.php" class="history-button">
            View Order History
        </a>

        <button class="profile-button" id="profileButton" aria-label="User Profile">
            👤
        </button>
        
        <div id="profileInfo">
            <h4><?php echo htmlspecialchars($user_name); ?>'s Profile</h4>
            
            <div class="detail-item">
                <span class="detail-label">Name:</span>
                <span class="detail-value"><?php echo htmlspecialchars($user_name); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Email:</span>
                <span class="detail-value"><?php echo htmlspecialchars($user_email); ?></span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Contact:</span>
                <span class="detail-value"><?php echo htmlspecialchars($user_contact); ?></span>
            </div>
            
            <form action="logout.php" method="POST" style="margin: 0;">
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </div>
    </div>
</div>

<div class="main-content">
    <h1>Welcome Back, <?php echo htmlspecialchars($user_name); ?>! 👋</h1>
    <p>What would you like to order today?</p>

    

        <a href="profile.php" class="action-card">
            <h3>👤 My Profile</h3>
            <p>Update your account information</p>
        </a>
    </div>
</div>

<script>
    const profileButton = document.getElementById('profileButton');
    const profileInfoPanel = document.getElementById('profileInfo');

    // Toggle profile dropdown
    profileButton.addEventListener('click', function(e) {
        e.stopPropagation();
        if (profileInfoPanel.style.display === 'block') {
            profileInfoPanel.style.display = 'none';
            profileButton.classList.remove('active');
        } else {
            profileInfoPanel.style.display = 'block';
            profileButton.classList.add('active');
        }
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        if (!profileButton.contains(event.target) && !profileInfoPanel.contains(event.target)) {
            profileInfoPanel.style.display = 'none';
            profileButton.classList.remove('active');
        }
    });
</script>

</body>
</html>