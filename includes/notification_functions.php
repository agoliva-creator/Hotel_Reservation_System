<?php
// includes/notification_functions.php

/**
 * Create a notification for a specific user
 */
function addNotification($conn, $user_id, $title, $message, $link = '#', $type = 'info') {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message, link, type) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $title, $message, $link, $type);
    $stmt->execute();
    $stmt->close();
}

/**
 * Send a notification to ALL users of a specific ROLE (e.g., 'admin', 'receptionist')
 */
function broadcastNotification($conn, $role, $title, $message, $link = '#', $type = 'info') {
    // 1. Get all user IDs with this role
    $stmt = $conn->prepare("SELECT id FROM users WHERE role = ?");
    $stmt->bind_param("s", $role);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // 2. Loop and insert
    while($row = $result->fetch_assoc()) {
        addNotification($conn, $row['id'], $title, $message, $link, $type);
    }
    $stmt->close();
}

/**
 * Fetch unread notifications for the current user
 */
function getUnreadNotifications($conn, $user_id, $limit = 5) {
    $sql = "SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Count unread notifications
 */
function getUnreadCount($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res['count'];
}

/**
 * Mark a single notification as read
 */
if (isset($_GET['read_notif'])) {
    // Ensure DB connection exists if called directly
    if(!isset($conn)) require_once 'db.php'; 
    
    $notif_id = intval($_GET['read_notif']);
    $curr_user = $_SESSION['user_id']; // Security check
    
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $notif_id, $curr_user);
    $stmt->execute();
    
    // Redirect back to previous page to refresh
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit();
}
?>