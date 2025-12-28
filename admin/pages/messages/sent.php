<?php
// admin/pages/messages/sent.php

$user_id = $_SESSION['user_id'];

// Fetch Sent Messages
$sql = "SELECT m.*, u.username as receiver_name 
        FROM messages m 
        JOIN users u ON m.receiver_id = u.id 
        WHERE m.sender_id = ? 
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
        
        <a href="dashboard.php?page=messages_inbox" class="msg-nav-link">
            <span><i class="fas fa-inbox" style="margin-right:8px;"></i> Inbox</span>
        </a>
        
        <a href="dashboard.php?page=messages_sent" class="msg-nav-link active">
            <span><i class="fas fa-paper-plane" style="margin-right:8px;"></i> Sent</span>
        </a>
    </div>

    <div class="msg-content">
        <div class="msg-header">
            <h4>Sent Messages</h4>
        </div>
        <div class="msg-list">
            <?php if ($result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): ?>
                    <?php 
                        $snippet = substr(strip_tags($row['message']), 0, 60) . (strlen($row['message']) > 60 ? '...' : '');
                    ?>
                    <a href="dashboard.php?page=messages_view&id=<?php echo $row['id']; ?>&type=sent" class="msg-item read">
                        <div class="avatar-circle" style="background:#dfe6e9; color:#636e72;">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                        <div style="font-weight:600; padding-left:10px;">To: <?php echo htmlspecialchars($row['receiver_name']); ?></div>
                        <div class="msg-subject"><?php echo htmlspecialchars($snippet); ?></div>
                        <div class="msg-date"><?php echo date('M d', strtotime($row['created_at'])); ?></div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="padding:40px; text-align:center; color:#999;">No sent messages.</div>
            <?php endif; ?>
        </div>
    </div>
</div>