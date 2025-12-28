<?php
// admin/pages/messages/inbox.php

$user_id = $_SESSION['user_id'];

// Fetch Inbox Messages
$sql = "SELECT m.*, u.username as sender_name, u.profile_image 
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE m.receiver_id = ? 
        ORDER BY m.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<link rel="stylesheet" href="css/pages_messages.css">

<div class="page-header">
    <h3>Messages</h3>
</div>

<div class="msg-container">
    <div class="msg-sidebar">
        <a href="dashboard.php?page=messages_compose" class="btn-compose"><i class="fas fa-pen"></i> Compose</a>
        
        <a href="dashboard.php?page=messages_inbox" class="msg-nav-link active">
            <span><i class="fas fa-inbox" style="margin-right:8px;"></i> Inbox</span>
        </a>
        
        <a href="dashboard.php?page=messages_sent" class="msg-nav-link">
            <span><i class="fas fa-paper-plane" style="margin-right:8px;"></i> Sent</span>
        </a>
    </div>

    <div class="msg-content">
        <div class="msg-header">
            <h4>Inbox</h4>
        </div>
        <div class="msg-list">
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <?php 
                        $status_class = ($row['status'] == 'unread') ? 'unread' : 'read'; 
                        $snippet = substr(strip_tags($row['message']), 0, 60) . (strlen($row['message']) > 60 ? '...' : '');
                    ?>
                    <a href="dashboard.php?page=messages_view&id=<?php echo $row['id']; ?>&type=inbox" class="msg-item <?php echo $status_class; ?>">
                        <div class="avatar-circle">
                            <?php echo strtoupper(substr($row['sender_name'], 0, 1)); ?>
                        </div>
                        <div style="font-weight:600; padding-left:10px;"><?php echo htmlspecialchars($row['sender_name']); ?></div>
                        <div class="msg-subject"><?php echo htmlspecialchars($snippet); ?></div>
                        <div class="msg-date"><?php echo date('M d', strtotime($row['created_at'])); ?></div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="padding:40px; text-align:center; color:#999;">
                    <i class="fas fa-inbox fa-3x" style="margin-bottom:15px; display:block;"></i>
                    Your inbox is empty.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>