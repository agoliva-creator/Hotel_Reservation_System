<?php
// receptionist/dashboard.php
session_start();

// Paths relative to 'receptionist/'
require_once '../includes/db.php';
require_once '../includes/notification_functions.php'; 

// --- AUTH CHECK ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'receptionist') {
    header("Location: ../auth/login.php");
    exit();
}

// --- PROFILE IMAGE LOGIC ---
$default_avatar = "../uploads/users/default_profile.png";
$user_img = $_SESSION['profile_image'] ?? '';

if (!empty($user_img) && file_exists("../" . $user_img)) {
    $display_image = "../" . $user_img;
} else {
    $display_image = $default_avatar;
}

// Notifications
$unread_count = getUnreadCount($conn, $_SESSION['user_id']);
$notifs = getUnreadNotifications($conn, $_SESSION['user_id']);

// Routing
$page = $_GET['page'] ?? 'dashboard';
$allowed_pages = [
    'dashboard'       => 'pages/dashboard.php',
    'reservations'    => 'pages/reservations/index.php',
    'check_in_out'    => 'pages/check_in_out/index.php', 
    'rooms'           => 'pages/rooms/index.php',
    'messages_inbox'  => 'pages/messages/inbox.php',
    'messages_sent'   => 'pages/messages/sent.php',
    'messages_compose'=> 'pages/messages/compose.php',
    'messages_view'   => 'pages/messages/view.php',
    'calendar'        => 'pages/calendar/index.php',
    'walk_in'         => 'pages/walk_in.php',
];

$content_file = $allowed_pages[$page] ?? 'pages/dashboard.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reception - MLG Hotel</title>
    <link rel="icon" type="image/x-icon" href="../icon/fav_icon_ajr.ico">
    <link rel="stylesheet" href="css/reception.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Essential styles for the Notification Box to ensure it works */
        #notifBox {
            display: none; 
            position: absolute; 
            right: 0; 
            top: 50px; 
            width: 320px; 
            background: white; 
            border-radius: 8px; 
            box-shadow: 0 5px 25px rgba(0,0,0,0.15); 
            z-index: 2000; 
            border: 1px solid #eee; 
            overflow: hidden;
        }
        .notif-header { padding: 15px; background: #f8f9fa; border-bottom: 1px solid #eee; font-weight: 700; color:#333; }
        .notif-item { display: block; padding: 12px 15px; border-bottom: 1px solid #f4f4f4; text-decoration: none; color: #333; transition: 0.2s; }
        .notif-item:hover { background: #f9f9f9; }
        .notif-title { font-size: 0.9rem; font-weight: 600; margin-bottom: 4px; }
        .notif-msg { font-size: 0.8rem; color: #666; }
    </style>
</head>
<body>

<div class="wrapper">
    
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-content">
        
        <header class="rec-header">
            <div style="display:flex; align-items:center;">
                <div class="menu-toggle" id="menu-toggle"><i class="fas fa-bars"></i></div>
                <h2 class="page-title"><?php echo ucfirst(str_replace('_', ' ', $page)); ?></h2>
            </div>

            <div style="display:flex; align-items:center;">
                
                <div class="notif-dropdown" style="position:relative;">
                    <div class="notif-bell" onclick="toggleNotif()" style="cursor:pointer;">
                        <i class="fas fa-bell fa-lg"></i>
                        <?php if($unread_count > 0): ?>
                            <span class="notif-badge"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </div>

                    <div id="notifBox">
                        <div class="notif-header">Notifications</div>
                        <div style="max-height:300px; overflow-y:auto;">
                            <?php if($notifs && $notifs->num_rows > 0): ?>
                                <?php while($n = $notifs->fetch_assoc()): ?>
                                    <a href="<?php echo $n['link']; ?>&read_notif=<?php echo $n['id']; ?>" class="notif-item">
                                        <div class="notif-title"><?php echo htmlspecialchars($n['title']); ?></div>
                                        <div class="notif-msg"><?php echo htmlspecialchars($n['message']); ?></div>
                                    </a>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div style="padding:20px; text-align:center; color:#999;">No new notifications</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap:10px; margin-left:20px;">
                    <span style="font-weight:600; color:#555;"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
        </header>

        <div class="content-body">
            <?php 
                if (file_exists($content_file)) {
                    include $content_file;
                } else {
                    echo "<div style='color:red; text-align:center; padding:20px;'>Page not found: $content_file</div>";
                }
            ?>
        </div>
    </div>
</div>

<script>
    // Sidebar Toggle
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    menuToggle.addEventListener('click', () => sidebar.classList.toggle('open'));

    // 3. Notification Toggle Logic
    function toggleNotif() {
        var box = document.getElementById('notifBox');
        if (box.style.display === 'block') {
            box.style.display = 'none';
        } else {
            box.style.display = 'block';
        }
    }

    // Close notifications when clicking outside
    window.onclick = function(event) {
        if (!event.target.closest('.notif-dropdown')) {
            document.getElementById('notifBox').style.display = 'none';
        }
    }
</script>

</body>
</html>