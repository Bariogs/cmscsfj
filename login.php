<?php
// login.php - Canteen Management System Login/Signup Page
session_start();

// If user is already logged in, redirect to appropriate page
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: user.php");
    }
    exit();
}

// Include database configuration
require_once 'config.php';

$error_message = '';
$success_message = '';

// Check for logout message
if (isset($_SESSION['logout_message'])) {
    $success_message = $_SESSION['logout_message'];
    unset($_SESSION['logout_message']);
}

// Handle Login Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['loginEmail']);
    $password = trim($_POST['loginPassword']);
    
    if (empty($email) || empty($password)) {
        $error_message = "Please fill out both email and password fields.";
    } else {
        // Check for admin credentials
        if ($email === 'admin@gmail.com' && $password === '12345678910') {
            $_SESSION['user_id'] = 0;
            $_SESSION['user_name'] = 'Admin';
            $_SESSION['role'] = 'admin';
            $_SESSION['email'] = $email;
            header("Location: admin.php");
            exit();
        }
        
        // Check database for regular user
        $stmt = $conn->prepare("SELECT id, name, email, contact, password, profile_image FROM users WHERE email = ? OR name = ?");
        $stmt->bind_param("ss", $email, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['contact'] = $user['contact'];
                $_SESSION['profile_image'] = $user['profile_image'];
                $_SESSION['role'] = 'user';
                
                header("Location: user.php");
                exit();
            } else {
                $error_message = "Invalid credentials. Please try again.";
            }
        } else {
            $error_message = "Invalid credentials or user not registered.";
        }
        $stmt->close();
    }
}

// Handle Signup Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $email = trim($_POST['signupEmail']);
    $name = trim($_POST['signupName']);
    $contact = trim($_POST['signupContact']);
    $password = trim($_POST['signupPassword']);
    
    if (empty($email) || empty($name) || empty($contact) || empty($password)) {
        $error_message = "Please fill out all signup fields.";
    } elseif (strlen($password) < 6) {
        $error_message = "Password must be at least 6 characters long.";
    } else {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error_message = "This email is already registered. Please log in.";
        } else {
            // Hash password for security
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $default_profile = 'default-profile.png';
            
            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (email, name, contact, password, profile_image, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssss", $email, $name, $contact, $hashed_password, $default_profile);
            
            if ($stmt->execute()) {
                $success_message = "Account created successfully! You can now log in.";
            } else {
                $error_message = "Registration failed. Please try again.";
            }
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login / Sign Up - Canteen Management System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
       /* --- 1. Global Variables & Body (Refined) --- */
:root {
    --primary-blue: #667eea;
    --primary-hover: #5568d3;
    --secondary-purple: #764ba2;
    --background-color: #f5f7fa;
    --card-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
    --text-dark: #2c3e50;
    --input-border: #dcdfe6;
    --radius-large: 20px;
    --error-color: #ef4444;
    --success-color: #10b981;
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    color: var(--text-dark);
    position: relative;
    overflow: hidden;
}

/* Animated background shapes */
body::before,
body::after {
    content: '';
    position: fixed;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.1);
    animation: float 25s infinite ease-in-out;
    z-index: 0;
}

body::before {
    width: 500px;
    height: 500px;
    top: -250px;
    right: -250px;
    animation-delay: -5s;
}

body::after {
    width: 400px;
    height: 400px;
    bottom: -200px;
    left: -200px;
    animation-delay: -12s;
}

@keyframes float {
    0%, 100% {
        transform: translate(0, 0) rotate(0deg);
    }
    33% {
        transform: translate(40px, -60px) rotate(120deg);
    }
    66% {
        transform: translate(-30px, 30px) rotate(240deg);
    }
}

/* --- 2. Form Container (Enhanced) --- */
.auth-container {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    padding: 50px 55px;
    border-radius: var(--radius-large);
    box-shadow: var(--card-shadow);
    width: 100%;
    max-width: 450px;
    text-align: center;
    animation: fadeInScale 0.6s ease-out;
    position: relative;
    z-index: 1;
    overflow: hidden;
}

/* Decorative corner accent */
.auth-container::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 150px;
    height: 150px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    opacity: 0.1;
    border-radius: 0 20px 0 100%;
}

/* Bottom decorative line */
.auth-container::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #667eea 100%);
    background-size: 200% 100%;
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}

@keyframes fadeInScale {
    from { 
        opacity: 0; 
        transform: scale(0.95) translateY(20px);
    }
    to { 
        opacity: 1; 
        transform: scale(1) translateY(0);
    }
}

/* --- 3. Form Headings (Enhanced) --- */
h2 {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 35px;
    font-weight: 800;
    font-size: 2.2em;
    position: relative;
    padding-bottom: 15px;
}

h2::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 4px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    border-radius: 2px;
}

/* --- 4. Alert Messages --- */
.alert {
    padding: 15px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-size: 0.95em;
    text-align: left;
    font-weight: 600;
    animation: slideInDown 0.4s ease-out;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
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

.alert-error {
    background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
    color: var(--error-color);
    border-left: 4px solid var(--error-color);
}

.alert-success {
    background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
    color: var(--success-color);
    border-left: 4px solid var(--success-color);
}

/* --- 5. Input & Label (Enhanced) --- */
.form-group {
    margin-bottom: 25px;
    text-align: left;
    animation: fadeInUp 0.6s ease-out backwards;
}

.form-group:nth-child(1) { animation-delay: 0.1s; }
.form-group:nth-child(2) { animation-delay: 0.2s; }
.form-group:nth-child(3) { animation-delay: 0.3s; }

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-group label {
    display: block;
    margin-bottom: 10px;
    font-weight: 600;
    color: var(--text-dark);
    font-size: 0.95em;
    position: relative;
    padding-left: 8px;
}

.form-group label::before {
    content: '▸';
    position: absolute;
    left: -5px;
    color: #667eea;
    font-weight: bold;
}

.form-group input {
    width: 100%;
    padding: 15px 18px;
    border: 2px solid var(--input-border);
    border-radius: 10px;
    font-size: 1.05em;
    transition: all 0.3s ease;
    background: #f8f9fa;
}

.form-group input:focus {
    border-color: #667eea;
    outline: none;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    background: white;
    transform: translateY(-2px);
}

.form-group input::placeholder {
    color: #999;
}

/* --- 6. Main Button (Enhanced) --- */
.btn-primary {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 1.15em;
    font-weight: 700;
    cursor: pointer;
    margin-top: 20px;
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 1px;
    position: relative;
    overflow: hidden;
}

.btn-primary::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 0;
    height: 0;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.3);
    transform: translate(-50%, -50%);
    transition: width 0.6s, height 0.6s;
}

.btn-primary:hover::before {
    width: 400px;
    height: 400px;
}

.btn-primary:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(102, 126, 234, 0.5);
}

.btn-primary:active {
    transform: translateY(0);
}

/* --- 7. Toggle Link (Enhanced) --- */
.toggle-link {
    display: block;
    margin-top: 25px;
    color: #667eea;
    text-decoration: none;
    cursor: pointer;
    font-size: 0.95em;
    font-weight: 600;
    transition: all 0.3s ease;
}

.toggle-link:hover {
    color: #764ba2;
    transform: translateX(5px);
}

.back-link {
    display: inline-block;
    margin-top: 20px;
    color: var(--text-dark);
    text-decoration: none;
    font-size: 0.9em;
    transition: all 0.3s ease;
    padding: 8px 16px;
    border-radius: 8px;
}

.back-link:hover {
    background: #f8f9fa;
    color: #667eea;
}

/* --- 8. Utility Class --- */
.hidden {
    display: none;
}

/* Password strength indicator */
.password-strength {
    margin-top: 8px;
    height: 4px;
    border-radius: 2px;
    background: #e5e7eb;
    overflow: hidden;
}

.password-strength-bar {
    height: 100%;
    width: 0%;
    transition: all 0.3s ease;
    border-radius: 2px;
}

.strength-weak {
    width: 33%;
    background: linear-gradient(90deg, #ef4444, #dc2626);
}

.strength-medium {
    width: 66%;
    background: linear-gradient(90deg, #f59e0b, #d97706);
}

.strength-strong {
    width: 100%;
    background: linear-gradient(90deg, #10b981, #059669);
}

/* Social login buttons */
.social-login {
    margin-top: 30px;
    padding-top: 25px;
    border-top: 1px solid #e5e7eb;
}

.social-login p {
    margin-bottom: 15px;
    color: #6b7280;
    font-size: 0.9em;
}

.social-btn {
    width: 100%;
    padding: 12px;
    margin-bottom: 10px;
    border: 2px solid #e5e7eb;
    border-radius: 10px;
    background: white;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.social-btn:hover {
    border-color: #667eea;
    background: #f8f9fa;
    transform: translateY(-2px);
}

/* --- 9. Responsive Design --- */
@media (max-width: 480px) {
    body::before,
    body::after {
        width: 300px;
        height: 300px;
    }

    .auth-container {
        padding: 35px 30px;
        max-width: 90%;
    }

    h2 {
        font-size: 1.8em;
        margin-bottom: 25px;
    }

    .form-group input {
        padding: 13px 16px;
    }

    .btn-primary {
        padding: 14px;
        font-size: 1em;
    }
}
    </style>
</head>
<body>

    <div class="auth-container">
        
        <!-- Display Error or Success Messages -->
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-error">❌ <?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">✅ <?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <!-- Login Form -->
        <form id="loginForm" method="POST" action="login.php" <?php echo !empty($success_message) ? '' : ''; ?>>
            <h2>Account Login</h2>

            <div class="form-group">
                <label for="loginEmail">Email / Username</label>
                <input type="text" id="loginEmail" name="loginEmail" required 
                       value="<?php echo isset($_POST['signupEmail']) ? htmlspecialchars($_POST['signupEmail']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="loginPassword">Password</label>
                <input type="password" id="loginPassword" name="loginPassword" required>
            </div>

            <button type="submit" name="login" class="btn-primary">Login</button>
            
            <a class="toggle-link" onclick="toggleForm('signup')">Need an account? Sign Up</a>
            <a href="index.php" class="back-link">← Back to Home</a>
        </form>

        <!-- Signup Form -->
        <form id="signupForm" class="hidden" method="POST" action="login.php">
            <h2>Create New Account</h2>
            
            <div class="form-group">
                <label for="signupEmail">Email</label>
                <input type="email" id="signupEmail" name="signupEmail" required>
            </div>

            <div class="form-group">
                <label for="signupName">Full Name</label>
                <input type="text" id="signupName" name="signupName" required>
            </div>

            <div class="form-group">
                <label for="signupContact">Contact Number</label>
                <input type="tel" id="signupContact" name="signupContact" placeholder="e.g., +639XXXXXXXXX" required>
            </div>

            <div class="form-group">
                <label for="signupPassword">Password</label>
                <input type="password" id="signupPassword" name="signupPassword" required minlength="6">
            </div>

            <button type="submit" name="signup" class="btn-primary">Sign Up</button>
            
            <a class="toggle-link" onclick="toggleForm('login')">Already have an account? Login</a>
            <a href="index.php" class="back-link">← Back to Home</a>
        </form>

    </div>

    <script>
        /**
         * Toggles visibility between the Login and Signup forms.
         * @param {string} mode - 'login' or 'signup'
         */
        function toggleForm(mode) {
            const loginForm = document.getElementById('loginForm');
            const signupForm = document.getElementById('signupForm');
            
            if (mode === 'signup') {
                loginForm.classList.add('hidden');
                signupForm.classList.remove('hidden');
            } else {
                signupForm.classList.add('hidden');
                loginForm.classList.remove('hidden');
            }
        }

        // Show signup form if there's a success message
        <?php if (!empty($success_message)): ?>
        // Keep on login form to allow user to login immediately
        <?php endif; ?>

        // If there was a signup attempt with error, show signup form
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup']) && !empty($error_message)): ?>
        toggleForm('signup');
        <?php endif; ?>
    </script>

</body>
</html>