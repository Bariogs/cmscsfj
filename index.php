<?php
// index.php - Canteen Management System Home Page
session_start();

// Page configuration
$page_title = "Canteen Management System - Home";
$current_page = "home";

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        /* --- 1. Global Reset & Typography (Enhanced) --- */
:root {
    --primary-color: #667eea;
    --primary-hover: #5568d3;
    --secondary-color: #764ba2;
    --accent-color: #ff6b9d;
    --text-dark: #2c3e50;
    --background-light: #fefefe;
    --background-subtle: #f4f7f9;
    --shadow-subtle: 0 4px 12px rgba(0, 0, 0, 0.1);
}

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    color: var(--text-dark);
    background: var(--background-subtle);
    overflow-x: hidden;
    line-height: 1.6;
}

/* Floating particles effect */
.particles {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 1;
}

.particle {
    position: absolute;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.3);
    animation: float-particle 20s infinite ease-in-out;
}

.particle:nth-child(1) {
    width: 80px;
    height: 80px;
    top: 10%;
    left: 10%;
    animation-delay: 0s;
}

.particle:nth-child(2) {
    width: 60px;
    height: 60px;
    top: 60%;
    left: 80%;
    animation-delay: -5s;
}

.particle:nth-child(3) {
    width: 100px;
    height: 100px;
    top: 80%;
    left: 20%;
    animation-delay: -10s;
}

@keyframes float-particle {
    0%, 100% {
        transform: translate(0, 0) rotate(0deg);
        opacity: 0.3;
    }
    50% {
        transform: translate(50px, -50px) rotate(180deg);
        opacity: 0.6;
    }
}

/* --- 2. Hero Section (Enhanced) --- */
.hero-section {
    height: 100vh;
    width: 100%;
    background-image: linear-gradient(to bottom, rgba(102, 126, 234, 0.7), rgba(118, 75, 162, 0.8)), 
                      url('https://images.unsplash.com/photo-1541745537418-50854d4bd280?fit=crop&w=1920&q=80');
    background-size: cover;
    background-position: center;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    text-align: center;
    background-attachment: fixed;
    position: relative;
    overflow: hidden;
}

/* Animated gradient overlay */
.hero-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(45deg, 
        rgba(102, 126, 234, 0.3) 0%, 
        rgba(118, 75, 162, 0.3) 50%, 
        rgba(102, 126, 234, 0.3) 100%);
    background-size: 200% 200%;
    animation: gradientShift 8s ease infinite;
    z-index: 1;
}

@keyframes gradientShift {
    0%, 100% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
}

/* --- 3. Navigation Bar (Header) (Enhanced) --- */
.header {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 25px 60px;
    z-index: 1000;
    transition: all 0.3s ease;
}

.header.scrolled {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    padding: 18px 60px;
}

.header.scrolled::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #667eea 100%);
    background-size: 200% 100%;
    animation: shimmer 3s infinite;
}

@keyframes shimmer {
    0% { background-position: -200% 0; }
    100% { background-position: 200% 0; }
}

.header.scrolled .logo, 
.header.scrolled .nav-links a {
    color: var(--text-dark);
}

.header.scrolled .nav-links .cta-button {
    color: white;
}

.logo {
    color: white;
    font-size: 2em;
    font-weight: 800;
    text-decoration: none;
    letter-spacing: 1px;
    animation: fadeInDown 1s ease-out;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
    transition: all 0.3s ease;
    position: relative;
    z-index: 2;
}

.logo:hover {
    transform: scale(1.05);
    text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.4);
}

.header.scrolled .logo {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.nav-links {
    display: flex;
    align-items: center;
    position: relative;
    z-index: 2;
}

.nav-links a {
    color: white;
    text-decoration: none;
    font-size: 1.05em;
    font-weight: 600;
    margin-left: 35px;
    padding: 10px 20px;
    border-radius: 50px;
    transition: all 0.3s ease;
    position: relative;
}

.nav-links a::before {
    content: '';
    position: absolute;
    bottom: 5px;
    left: 50%;
    width: 0;
    height: 2px;
    background: white;
    transition: all 0.3s ease;
    transform: translateX(-50%);
}

.nav-links a:hover::before {
    width: 80%;
}

.nav-links a:hover {
    background-color: rgba(255, 255, 255, 0.15);
    transform: translateY(-2px);
}

.nav-links .cta-button {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: 2px solid transparent;
    color: white;
    font-weight: 700;
    margin-left: 40px;
    box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
    padding: 12px 28px;
    position: relative;
    overflow: hidden;
}

.cta-button::before {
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

.cta-button:hover::before {
    width: 300px;
    height: 300px;
}

.nav-links .cta-button:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 12px 30px rgba(102, 126, 234, 0.6);
}

/* --- 4. Hero Content and Animation (Enhanced) --- */
.hero-content {
    max-width: 900px;
    color: white;
    padding: 0 20px;
    position: relative;
    z-index: 2;
}

.hero-content h1 {
    font-size: 5em;
    margin-bottom: 25px;
    font-weight: 900;
    letter-spacing: -1px;
    text-shadow: 3px 5px 10px rgba(0, 0, 0, 0.5);
    animation: fadeInScale 1s ease-out 0.5s forwards;
    opacity: 0;
    background: linear-gradient(135deg, #ffffff 0%, #f0f0ff 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}

.hero-content p {
    font-size: 1.6em;
    margin-bottom: 50px;
    font-weight: 400;
    max-width: 650px;
    margin-left: auto;
    margin-right: auto;
    text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.6);
    animation: fadeInUp 1s ease-out 1s forwards;
    opacity: 0;
}

.hero-button {
    display: inline-block;
    padding: 18px 40px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    text-decoration: none;
    font-size: 1.2em;
    font-weight: 700;
    border-radius: 50px;
    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
    transition: all 0.3s ease;
    animation: fadeInUp 1s ease-out 1.5s forwards;
    opacity: 0;
    position: relative;
    overflow: hidden;
}

.hero-button::before {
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

.hero-button:hover::before {
    width: 400px;
    height: 400px;
}

.hero-button:hover {
    transform: translateY(-5px) scale(1.05);
    box-shadow: 0 15px 40px rgba(102, 126, 234, 0.6);
}

.hero-subtext {
    font-size: 1em;
    margin-top: 20px;
    animation: fadeInUp 1s ease-out 1.5s forwards;
    opacity: 0;
}

/* --- 5. About Section --- */
.about-section {
    padding: 100px 50px;
    text-align: center;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    position: relative;
}

.about-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #667eea 100%);
}

.about-section h2 {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-size: 2.5em;
    font-weight: 800;
    margin-bottom: 30px;
}

.about-section p {
    max-width: 800px;
    margin: 20px auto;
    line-height: 1.8;
    font-size: 1.1em;
    color: #555;
}

/* --- 6. Keyframe Animations --- */
@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-30px); }
    to { opacity: 1; transform: translateY(0); }
}

@keyframes fadeInScale {
    from { opacity: 0; transform: scale(0.9); }
    to { opacity: 1; transform: scale(1); }
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

/* --- 7. Responsive Design --- */
@media (max-width: 768px) {
    .header {
        padding: 18px 30px;
    }

    .header.scrolled {
        padding: 15px 30px;
    }

    .logo {
        font-size: 1.6em;
    }

    .nav-links {
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .nav-links a {
        font-size: 0.9em;
        margin-left: 15px;
        padding: 8px 15px;
    }

    .nav-links .cta-button {
        padding: 10px 18px;
        margin-left: 15px;
    }

    .hero-content h1 {
        font-size: 3em;
    }

    .hero-content p {
        font-size: 1.2em;
    }

    .hero-button {
        padding: 15px 30px;
        font-size: 1em;
    }

    .about-section {
        padding: 60px 30px;
    }

    .about-section h2 {
        font-size: 2em;
    }
}
    </style>
</head>
<body>

    <div class="hero-section">
        
        <header class="header" id="header">
            <a href="index.php" class="logo">CMS 🍴</a>
            <nav class="nav-links">
                <?php if ($is_logged_in): ?>
                    <a href="logout.php" class="cta-button">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="cta-button">Login / Sign Up</a>
                <?php endif; ?>
            </nav>
        </header>

        <div class="hero-content">
            <h1>Canteen Management System</h1>
            <p>Streamline your orders, and serve happiness faster.</p>
            <p class="hero-subtext">
                Get started today by logging in or creating a new account.
            </p>
        </div>
    </div>

    <section id="about" class="about-section">
        <h2>What is the CMS?</h2>
        <p>
            The <strong>Canteen Management System</strong> is a modern, web-based solution designed to automate the daily operations of institutional or corporate canteens. It handles everything from <strong>menu display and digital ordering</strong> for users to <strong>transaction history and inventory management</strong> for administrators. Our goal is to reduce wait times and improve efficiency for everyone.
        </p>
    </section>

    <script>
        // Add scrolled class to header on scroll
        window.addEventListener('scroll', function() {
            const header = document.getElementById('header');
            if (window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>

</body>
</html>