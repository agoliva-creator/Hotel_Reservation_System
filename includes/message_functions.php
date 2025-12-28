<?php
// includes/message_functions.php
require_once 'notification_functions.php'; // Required for triggers

/**
 * Send a Message
 */
function sendMessage($conn, $sender_id, $receiver_id, $message) {
    // 1. Insert Message
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, status) VALUES (?, ?, ?, 'unread')");
    $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
    
    if ($stmt->execute()) {
        $msg_id = $conn->insert_id;
        
        // 2. Get Sender Name for Notification
        $sender_name = $conn->query("SELECT username FROM users WHERE id = $sender_id")->fetch_assoc()['username'];
        
        // 3. Trigger Notification
        // Link goes to the view message page
        $notif_msg = "New message from $sender_name: " . substr($message, 0, 30) . "...";
        addNotification($conn, $receiver_id, "New Message", $notif_msg, "admin_dashboard.php?page=messages_view&id=$msg_id", "info");
        
        return true;
    }
    return false;
}

/**
 * Get Inbox (Received Messages)
 */
function getInboxMessages($conn, $user_id) {
    $sql = "SELECT m.*, u.username as sender_name, u.profile_image 
            FROM messages m 
            JOIN users u ON m.sender_id = u.id 
            WHERE m.receiver_id = ? 
            ORDER BY m.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Get Sent Messages
 */
function getSentMessages($conn, $user_id) {
    $sql = "SELECT m.*, u.username as receiver_name, u.profile_image 
            FROM messages m 
            JOIN users u ON m.receiver_id = u.id 
            WHERE m.sender_id = ? 
            ORDER BY m.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Count Unread Messages (For Badge)
 */
function countUnreadMessages($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as c FROM messages WHERE receiver_id = ? AND status = 'unread'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['c'];
}

/**
 * Mark Message as Read
 */
function markMessageRead($conn, $msg_id, $user_id) {
    $stmt = $conn->prepare("UPDATE messages SET status = 'read' WHERE id = ? AND receiver_id = ?");
    $stmt->bind_param("ii", $msg_id, $user_id);
    $stmt->execute();
}
?>