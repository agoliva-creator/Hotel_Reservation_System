<?php
// admin/pages/users/edit.php

$id = $_GET['id'] ?? 0;
$error = '';

// 1. Fetch User
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo "<div class='notification error' style='background:#ffebee; color:#c62828; padding:15px;'>User not found.</div>";
    exit();
}

// 2. Handle Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];

    if (empty($username) || empty($email)) {
        $error = "Username and Email are required.";
    } else {
        $update = $conn->prepare("UPDATE users SET username = ?, email = ?, phone = ?, role = ? WHERE id = ?");
        $update->bind_param("ssssi", $username, $email, $phone, $role, $id);

        if ($update->execute()) {
            echo "<script>window.location.href='dashboard.php?page=users&msg=User Updated Successfully';</script>";
            exit();
        } else {
            $error = "Update failed: " . $conn->error;
        }
    }
}
?>

<link rel="stylesheet" href="css/pages_users.css">

<div class="page-header">
    <h3>Edit User: <?php echo htmlspecialchars($user['username']); ?></h3>
    <a href="dashboard.php?page=users" class="btn-secondary"><i class="fas fa-arrow-left"></i> Back to Users</a>
</div>

<div class="form-card">
    <?php if($error): ?>
        <div class="notification error" style="background:#ffebee; color:#c62828; padding:12px; margin-bottom:15px; border-radius:6px; border:1px solid #ffcdd2;">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="profile-preview">
            <?php if (!empty($user['profile_image']) && file_exists("../" . $user['profile_image']) && $user['profile_image'] != 'default_profile.png'): ?>
                <img src="<?php echo "../" . htmlspecialchars($user['profile_image']); ?>" class="profile-img-lg">
            <?php else: ?>
                <div style="width:100px; height:100px; border-radius:50%; background:#eee; display:flex; align-items:center; justify-content:center; margin:0 auto 10px auto;">
                    <i class="fas fa-user fa-3x" style="color:#ccc;"></i>
                </div>
            <?php endif; ?>
            <p style="color:#7f8c8d; font-size:0.85rem;">Profile Image (Managed by User)</p>
        </div>

        <div class="form-group">
            <label class="form-label">Username</label>
            <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" class="form-control">
        </div>

        <div class="form-group">
            <label class="form-label">Role</label>
            <select name="role" class="form-control">
                <option value="guest" <?php echo ($user['role']=='guest')?'selected':''; ?>>Guest</option>
                <option value="receptionist" <?php echo ($user['role']=='receptionist')?'selected':''; ?>>Receptionist</option>
                <option value="admin" <?php echo ($user['role']=='admin')?'selected':''; ?>>Admin</option>
            </select>
        </div>

        <button type="submit" class="btn-primary" style="width:100%; justify-content:center; background:#3498db;">
            <i class="fas fa-save"></i> Save Changes
        </button>
    </form>
</div>