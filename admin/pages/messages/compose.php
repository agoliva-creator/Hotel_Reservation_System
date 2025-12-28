<?php
// admin/pages/messages/compose.php

$error = '';
$success = '';

// Handle Send
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $receiver_id = intval($_POST['receiver_id']);
    $message = trim($_POST['message']);
    $sender_id = $_SESSION['user_id'];

    if (empty($message) || empty($receiver_id)) {
        $error = "Please select a recipient and write a message.";
    } else {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, status) VALUES (?, ?, ?, 'unread')");
        $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
        
        if ($stmt->execute()) {
            echo "<script>window.location.href='dashboard.php?page=messages_sent';</script>";
            exit();
        } else {
            $error = "Failed to send message.";
        }
    }
}

// Fetch Potential Recipients (Admins and Receptionists, excluding self)
$my_id = $_SESSION['user_id'];
$rec_sql = "SELECT id, username, role FROM users WHERE role IN ('admin', 'receptionist') AND id != ? ORDER BY role ASC, username ASC";
$rec_stmt = $conn->prepare($rec_sql);
$rec_stmt->bind_param("i", $my_id);
$rec_stmt->execute();
$recipients = $rec_stmt->get_result();
?>

<link rel="stylesheet" href="css/pages_messages.css">

<div class="page-header"><h3>Messages</h3></div>

<div class="msg-container">
    <div class="msg-sidebar">
        <a href="dashboard.php?page=messages_compose" class="btn-compose"><i class="fas fa-pen"></i> Compose</a>
        <a href="dashboard.php?page=messages_inbox" class="msg-nav-link"><span><i class="fas fa-inbox" style="margin-right:8px;"></i> Inbox</span></a>
        <a href="dashboard.php?page=messages_sent" class="msg-nav-link"><span><i class="fas fa-paper-plane" style="margin-right:8px;"></i> Sent</span></a>
    </div>

    <div class="msg-content">
        <div class="msg-header"><h4>New Message</h4></div>
        
        <div class="compose-box">
            <?php if($error): ?><div class="notification error" style="background:#ffebee; color:#c62828; padding:10px; border-radius:4px; margin-bottom:15px;"><?php echo $error; ?></div><?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">To:</label>
                    <select name="receiver_id" class="form-control" required>
                        <option value="">Select Recipient</option>
                        <?php while($user = $recipients->fetch_assoc()): ?>
                            <option value="<?php echo $user['id']; ?>">
                                <?php echo htmlspecialchars($user['username']); ?> (<?php echo ucfirst($user['role']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Message:</label>
                    <textarea name="message" class="form-textarea" placeholder="Write your message here..." required></textarea>
                </div>

                <button type="submit" class="btn-send"><i class="fas fa-paper-plane"></i> Send Message</button>
            </form>
        </div>
    </div>
</div>