<?php
// homepage/includes/navbar.php

// Determine path to root based on current file location
$current_script = $_SERVER['PHP_SELF'];
$path_to_root = '../../../'; // Default for nested pages like pages/bookroom/index.php

// If we are in the dashboard, the root is just one level up
if (strpos($current_script, '/homepage/dashboard.php') !== false) {
    $path_to_root = '../';
}

$current_page = basename($_SERVER['PHP_SELF']);

// UPDATED LOGIC: 
// Removed 'position:relative'. Now it stays 'fixed' (from CSS) but gets a solid background on sub-pages.
$nav_style = ($current_page !== 'dashboard.php') ? 'style="background:var(--primary); box-shadow: 0 4px 10px rgba(0,0,0,0.1);"' : '';
?>

<link rel="stylesheet" href="<?php echo $path_to_root; ?>homepage/css/navbar.css">

<nav class="navbar" <?php echo $nav_style; ?>>
    <div class="nav-content">
        <div class="logo">
            <a href="<?php echo $path_to_root; ?>homepage/dashboard.php">
                <img src="<?php echo $path_to_root; ?>icon/AJR_nav.png" alt="AJR Logo">
            </a>
        </div>
        
        <div class="nav-links">
            <a href="<?php echo $path_to_root; ?>homepage/dashboard.php#home">Home</a>
            
            <?php if($current_page == 'dashboard.php'): ?>
                <a href="#about">About</a>
                <a href="#amenities">Amenities</a>
                <a href="#rooms">Rooms</a>
                <a href="#team">Team</a>
            <?php else: ?>
                <a href="<?php echo $path_to_root; ?>homepage/dashboard.php#rooms">Rooms</a>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="<?php echo $path_to_root; ?>homepage/pages/mybookings/index.php" class="nav-item-highlight">My Bookings</a>
                
                <div class="user-menu">
                    <span class="user-name">Hi, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="<?php echo $path_to_root; ?>auth/logout.php" onclick="return confirm('Are you sure you want to logout?');" class="btn-nav btn-logout">Logout</a>
                </div>
            <?php else: ?>
                <div class="auth-buttons">
                    <a href="<?php echo $path_to_root; ?>auth/login.php" class="btn-nav btn-login">Login</a>
                    <a href="<?php echo $path_to_root; ?>auth/register.php" class="btn-nav btn-signup">Sign Up</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>