<?php
// receptionist/includes/sidebar.php
require_once '../includes/message_functions.php'; 

// Get Unread Messages
$msg_count = 0;
if (isset($_SESSION['user_id'])) {
    $msg_count = countUnreadMessages($conn, $_SESSION['user_id']);
}

$page = $_GET['page'] ?? 'dashboard';
?>

<div class="sidebar">
    <div class="logo-details">
        <i class="fas fa-concierge-bell"></i>
        <span class="logo_name">Front Desk</span>
    </div>
    <ul class="nav-links">
        <li>
            <a href="dashboard.php?page=dashboard" class="<?php echo $page == 'dashboard' ? 'active' : ''; ?>">
                <i class="fas fa-th-large"></i>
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
            <a href="dashboard.php?page=check_in_out" class="<?php echo $page == 'check_in_out' ? 'active' : ''; ?>">
                <i class="fas fa-door-open"></i>
                <span class="links_name">Check In/Out</span>
            </a>
        </li>
        <li>
    <a href="dashboard.php?page=calendar" class="<?php echo $page == 'calendar' ? 'active' : ''; ?>">
        <i class="fas fa-calendar-alt"></i>
        <span class="links_name">Calendar</span>
    </a>
</li>
        <li>
            <a href="dashboard.php?page=rooms" class="<?php echo $page == 'rooms' ? 'active' : ''; ?>">
                <i class="fas fa-bed"></i>
                <span class="links_name">Room Status</span>
            </a>
        </li>
        <li>
            <a href="dashboard.php?page=messages_inbox" class="<?php echo (strpos($page, 'messages') !== false) ? 'active' : ''; ?>">
                <i class="fas fa-envelope"></i>
                <span class="links_name">
                    Messages
                    <?php if($msg_count > 0): ?>
                        <span style="background:#ff5252; color:white; font-size:0.7rem; padding:2px 6px; border-radius:10px; margin-left:5px;">
                            <?php echo $msg_count; ?>
                        </span>
                    <?php endif; ?>
                </span>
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