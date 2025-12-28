<?php
// admin/dashboard.php
session_start();

// Adjust paths to go up one level (..)
require_once '../includes/db.php';
require_once '../includes/check_admin_auth.php'; 
require_once '../includes/notification_functions.php'; 

// --- NOTIFICATION LOGIC ---
$unread_count = getUnreadCount($conn, $_SESSION['user_id']);
$notifs = getUnreadNotifications($conn, $_SESSION['user_id']);

// Page Routing
$page = $_GET['page'] ?? 'dashboard';
$allowed_pages = [
    'dashboard'    => 'pages/dashboard.php',
    'rooms'        => 'pages/rooms/index.php',
    'rooms_add'    => 'pages/rooms/add.php',
    'rooms_edit'   => 'pages/rooms/edit.php',
    'users'        => 'pages/users/index.php',
    'users_edit'   => 'pages/users/edit.php',
    'reservations' => 'pages/reservations/index.php',
    'payments'     => 'pages/payments/index.php',
    'reviews'      => 'pages/reviews/index.php', 
    'messages_inbox'     => 'pages/messages/inbox.php',
    'messages_view'      => 'pages/messages/view.php',
    'messages_compose'   => 'pages/messages/compose.php',
    'messages_sent'      => 'pages/messages/sent.php',
    'rooms_view' => 'pages/rooms/view.php',
    'users_view'   => 'pages/users/view.php',
    'users_add' => 'pages/users/add.php',
    'reviews_view' => 'pages/reviews/view.php',
];

$content_file = $allowed_pages[$page] ?? 'pages/dashboard.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MLG Hotel</title>
    <link rel="icon" type="image/x-icon" href="../icon/fav_icon_ajr.ico">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="admin-wrapper">
    
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        
        <header class="admin-header">
            <div style="display:flex; align-items:center; gap:15px;">
                <div class="menu-toggle" id="menu-toggle"><i class="fas fa-bars"></i></div>
                <h2 class="page-title"><?php echo ucfirst(str_replace('_', ' ', $page)); ?></h2>
            </div>

            <div style="display:flex; align-items:center; position:relative;">
                <div class="notif-dropdown">
                    <div class="notif-bell" onclick="toggleNotif()">
                        <i class="fas fa-bell fa-lg"></i>
                        <?php if($unread_count > 0): ?>
                            <span class="notif-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </div>
                    <div id="notifBox">
                        <div style="padding:10px; background:#f8f9fa; border-bottom:1px solid #eee; font-weight:bold;">Notifications</div>
                        <div style="max-height:300px; overflow-y:auto;">
                            <?php if($notifs && $notifs->num_rows > 0): ?>
                                <?php while($n = $notifs->fetch_assoc()): ?>
                                    <a href="<?php echo $n['link']; ?>&read_notif=<?php echo $n['id']; ?>" class="notif-item">
                                        <div style="font-weight:600; font-size:0.9rem;"><?php echo htmlspecialchars($n['title']); ?></div>
                                        <div style="font-size:0.8rem; color:#666;"><?php echo htmlspecialchars($n['message']); ?></div>
                                    </a>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div style="padding:15px; text-align:center; color:#999;">No new notifications</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <div class="content-body">
            <?php 
                if (file_exists($content_file)) {
                    include $content_file;
                } else {
                    echo "<div class='error'>Page content not found: $content_file</div>";
                }
            ?>
        </div>
    </div>
</div>

<script>
    // Toggle Sidebar
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));

    // Toggle Notifications
    function toggleNotif() {
        var box = document.getElementById('notifBox');
        box.style.display = (box.style.display === 'block') ? 'none' : 'block';
    }

    // Close when clicking outside
    window.onclick = function(event) {
        if (!event.target.closest('.notif-dropdown')) {
            document.getElementById('notifBox').style.display = 'none';
        }
    }
</script>

</body>
</html>