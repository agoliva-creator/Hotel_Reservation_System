<?php
// admin/pages/messages/view.php

$msg_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];
$type = $_GET['type'] ?? 'inbox'; // 'inbox' or 'sent'

// Fetch Message
$sql = "SELECT m.*, s.username as sender_name, r.username as receiver_name 
        FROM messages m 
        JOIN users s ON m.sender_id = s.id 
        JOIN users r ON m.receiver_id = r.id 
        WHERE m.id = ? AND (m.sender_id = ? OR m.receiver_id = ?)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iii", $msg_id, $user_id, $user_id);
$stmt->execute();
$msg = $stmt->get_result()->fetch_assoc();

if (!$msg) {
    echo "Message not found or access denied.";
    exit();
}

// Mark as read if I am the receiver and it's currently unread
if ($msg['receiver_id'] == $user_id && $msg['status'] == 'unread') {
    $conn->query("UPDATE messages SET status = 'read' WHERE id = $msg_id");
}
?>

<link rel="stylesheet" href="css/pages_messages.css">

<div class="page-header"><h3>Messages</h3></div>

<div class="msg-container">
    <div class="msg-sidebar">
        <a href="dashboard.php?page=messages_compose" class="btn-compose"><i class="fas fa-pen"></i> Compose</a>
        <a href="dashboard.php?page=messages_inbox" class="msg-nav-link <?php echo ($type=='inbox')?'active':''; ?>"><span><i class="fas fa-inbox" style="margin-right:8px;"></i> Inbox</span></a>
        <a href="dashboard.php?page=messages_sent" class="msg-nav-link <?php echo ($type=='sent')?'active':''; ?>"><span><i class="fas fa-paper-plane" style="margin-right:8px;"></i> Sent</span></a>
    </div>

    <div class="msg-content">
        <div class="msg-header">
            <div>
                <a href="dashboard.php?page=messages_<?php echo $type; ?>" style="text-decoration:none; color:#7f8c8d; margin-right:10px;">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
            </div>
            <div style="font-size:0.85rem; color:#999;"><?php echo date('F j, Y, g:i a', strtotime($msg['created_at'])); ?></div>
        </div>

        <div class="view-meta">
            <div class="avatar-circle" style="width:40px; height:40px; font-size:1rem; background:#3498db; color:white;">
                <?php echo strtoupper(substr($msg['sender_name'], 0, 1)); ?>
            </div>
            <div class="meta-info">
                <strong><?php echo htmlspecialchars($msg['sender_name']); ?></strong>
                <small>To: <?php echo htmlspecialchars($msg['receiver_name']); ?></small>
            </div>
        </div>

        <div class="view-body">
            <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
        </div>
        
        <?php if($type == 'inbox'): ?>
            <div style="padding:20px; border-top:1px solid #eee;">
                <a href="dashboard.php?page=messages_compose" class="btn-secondary" style="padding:8px 15px; font-size:0.9rem;">
                    <i class="fas fa-reply"></i> Reply
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>