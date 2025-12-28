<?php
// admin/pages/users/view.php

$id = $_GET['id'] ?? 0;

// Fetch User Data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo "<div class='error-msg'>User not found. <a href='dashboard.php?page=users'>Return to list</a></div>";
    exit();
}

// Map roles to CSS classes for badges
$role_class = [
    'admin'        => 'role-admin',
    'receptionist' => 'role-receptionist',
    'guest'        => 'role-guest'
];
?>

<link rel="stylesheet" href="css/pages_view_users.css">

<div class="page-header">
    <div class="header-titles">
        <h3>User Profile: <?php echo htmlspecialchars($user['username']); ?></h3>
        <p>Managing account details for <?php echo ucfirst($user['role']); ?></p>
    </div>
    <div class="header-actions">
        <a href="dashboard.php?page=users" class="btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
        
    </div>
</div>

<div class="view-container">
    <div class="profile-card">
        <div class="profile-sidebar">
            <div class="profile-img-wrapper">
                <img src="../<?php echo $user['profile_image']; ?>" alt="Profile" class="profile-view-img">
            </div>
            <h2 class="user-display-name"><?php echo htmlspecialchars($user['username']); ?></h2>
            <span class="role-badge <?php echo $role_class[$user['role']]; ?>">
                <?php echo ucfirst($user['role']); ?>
            </span>
            <p class="join-date">Member since: <?php echo date('M d, Y', strtotime($user['created_at'])); ?></p>
        </div>

        <div class="profile-details">
            <div class="detail-section">
                <h4><i class="fas fa-info-circle"></i> Account Information</h4>
                <div class="info-grid">
                    <div class="info-item">
                        <label>User ID</label>
                        <p>#<?php echo $user['id']; ?></p>
                    </div>
                    <div class="info-item">
                        <label>Username</label>
                        <p><?php echo htmlspecialchars($user['username']); ?></p>
                    </div>
                    <div class="info-item">
                        <label>Role</label>
                        <p><?php echo ucfirst($user['role']); ?></p>
                    </div>
                </div>
            </div>

            <div class="detail-section">
                <h4><i class="fas fa-address-book"></i> Contact Information</h4>
                <div class="info-grid">
                    <div class="info-item full-width">
                        <label>Email Address</label>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    <div class="info-item">
                        <label>Phone Number</label>
                        <p><?php echo htmlspecialchars($user['phone'] ?: 'Not provided'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>