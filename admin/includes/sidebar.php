<?php
// admin/includes/sidebar.php

// Helper to get unread messages (Assumes functions exist in ../includes)
require_once '../includes/message_functions.php'; 

$msg_count = 0;
if (isset($_SESSION['user_id'])) {
    $msg_count = countUnreadMessages($conn, $_SESSION['user_id']);
}

$page = $_GET['page'] ?? 'dashboard';
?>

<div class="sidebar">
    <div class="logo-details" style="padding-left: 10px;"> <a href="../index.php"> <img src="../icon/Admin_AJR.png" 
             alt="Logo" 
             style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; margin-right: 10px; border: 2px solid #c0a16b;">
             </a>
        <span class="logo_name">HRS Admin</span>
    </div>
    
    <ul class="nav-links">
        <li>
            <a href="dashboard.php?page=dashboard" class="<?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span class="links_name">Overview</span>
            </a>
        </li>
        <li>
            <a href="dashboard.php?page=reservations" class="<?php echo $page == 'reservations' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-check"></i>
                <span class="links_name">Reservations</span>
            </a>
        </li>
        <li>
            <a href="dashboard.php?page=rooms" class="<?php echo ($page == 'rooms' || $page == 'rooms_add' || $page == 'rooms_edit') ? 'active' : ''; ?>">
                <i class="fas fa-bed"></i>
                <span class="links_name">Manage Rooms</span>
            </a>
        </li>
        <li>
            <a href="dashboard.php?page=users" class="<?php echo ($page == 'users' || $page == 'users_edit') ? 'active' : ''; ?>">
                <i class="fas fa-users"></i>
                <span class="links_name">Users</span>
            </a>
        </li>
        <li>
            <a href="dashboard.php?page=messages_inbox" class="<?php echo (strpos($page, 'messages') !== false) ? 'active' : ''; ?>">
                <i class="fas fa-envelope"></i>
                <span class="links_name">
                    Messages
                    <?php if($msg_count > 0): ?>
                        <span style="background:#e74c3c; color:white; font-size:0.7rem; padding:2px 6px; border-radius:10px; margin-left:5px;">
                            <?php echo $msg_count; ?>
                        </span>
                    <?php endif; ?>
                </span>
            </a>
        </li>
        <li>
            <a href="dashboard.php?page=payments" class="<?php echo $page == 'payments' ? 'active' : ''; ?>">
                <i class="fas fa-credit-card"></i>
                <span class="links_name">Payments</span>
            </a>
        </li>
        <li>
            <a href="dashboard.php?page=reviews" class="<?php echo $page == 'reviews' ? 'active' : ''; ?>">
                <i class="fas fa-star"></i>
                <span class="links_name">Reviews</span>
            </a>
        </li>
        <li class="log_out">
            <a href="../auth/logout.php" onclick="return confirm('Are you sure you want to logout?');">
                <i class="fas fa-sign-out-alt"></i>
                <span class="links_name">Logout</span>
            </a>
        </li>
    </ul>
</div>