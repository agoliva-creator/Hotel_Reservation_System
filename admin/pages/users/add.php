<?php
// admin/pages/users/add.php
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $password = $_POST['password'];

    // 1. Basic Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = "Username, Email, and Password are required.";
    } else {
        // 2. Check for unique Username and Email
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Username or Email already exists.";
        } else {
            // 3. Securely Hash Password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // 4. Insert User Record
            $stmt = $conn->prepare("INSERT INTO users (username, email, phone, role, password) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $email, $phone, $role, $hashed_password);

            if ($stmt->execute()) {
                $user_id = $conn->insert_id;
                $profile_image = 'default_profile.png'; // Default value

                // 5. Handle Profile Image Upload (Follows rooms/add.php logic)
                if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                    $target_dir = "../uploads/profiles/";
                    if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

                    $file_ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
                    $allowed_ext = ['jpg', 'jpeg', 'png'];

                    if (in_array($file_ext, $allowed_ext)) {
                        $new_filename = "user_" . $user_id . "_" . time() . "." . $file_ext;
                        $target_path = $target_dir . $new_filename;

                        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_path)) {
                            $profile_image = "uploads/profiles/" . $new_filename;
                            
                            // Update user with the uploaded image path
                            $update = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
                            $update->bind_param("si", $profile_image, $user_id);
                            $update->execute();
                        }
                    } else {
                        $error = "Invalid image format. User was created with a default profile picture.";
                    }
                }

                // Redirect on success
                if (!$error || strpos($error, 'User was created') !== false) {
                    echo "<script>window.location.href='dashboard.php?page=users&msg=User Account Created Successfully';</script>";
                    exit();
                }
            } else {
                $error = "System Error: Unable to create user account.";
            }
        }
    }
}
?>

<link rel="stylesheet" href="css/pages_users.css">

<div class="page-header">
    <div class="header-titles">
        <h3>Add New User</h3>
        <p>Create a new account for staff or guests</p>
    </div>
    <a href="dashboard.php?page=users" class="btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to List
    </a>
</div>

<div class="form-card">
    <?php if($error): ?>
        <div class="notification error" style="background:#ffebee; color:#c62828; padding:12px; border-radius:8px; margin-bottom:20px; border: 1px solid #ffcdd2;">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="profile-preview" style="text-align:center; margin-bottom:25px;">
            <img id="imagePreview" src="../uploads/profiles/default_profile.png" class="profile-img-lg" style="width:120px; height:120px; border-radius:50%; object-fit:cover; margin-bottom:10px; border:3px solid #f0f0f0; box-shadow:0 2px 10px rgba(0,0,0,0.1);">
            <div class="upload-btn-wrapper">
                <input type="file" name="profile_image" id="profile_image" onchange="previewImage(this)" accept="image/*" style="display:none;">
                <label for="profile_image" class="btn-secondary" style="cursor:pointer; font-size:0.8rem; padding:8px 20px; display:inline-block; border-radius:20px;">
                    <i class="fas fa-camera"></i> Select Photo
                </label>
            </div>
        </div>

        <div class="form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" required class="form-control" placeholder="Choose a username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" required class="form-control" placeholder="user@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" required class="form-control" placeholder="Enter secure password">
            </div>

            <div class="form-group">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" placeholder="09xxxxxxxxx" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
            </div>

            <div class="form-group" style="grid-column: span 2;">
                <label class="form-label">Account Role</label>
                <select name="role" class="form-control">
                    <option value="guest">Guest</option>
                    <option value="receptionist">Receptionist</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
        </div>

        <button type="submit" class="btn-primary" style="width:100%; margin-top:25px; padding:15px; justify-content:center; font-weight:700;">
            <i class="fas fa-user-plus"></i> Create User Account
        </button>
    </form>
</div>

<script>
function previewImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('imagePreview').src = e.target.result;
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>