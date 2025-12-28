<?php
// auth/register.php
session_start();
require_once '../includes/db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Default profile image
    $profile_image_path = 'default_profile.png';

    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = "All required fields must be filled.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check for duplicate user
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Username or Email already taken.";
        } else {
            // --- IMAGE UPLOAD LOGIC ---
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                $upload_dir = "../uploads/users/";
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_ext, $allowed)) {
                    // Unique filename: user_TIMESTAMP_RANDOM.ext
                    $new_filename = "user_" . time() . "_" . rand(1000, 9999) . "." . $file_ext;
                    $destination = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $destination)) {
                        // Store relative path in DB
                        $profile_image_path = "uploads/users/" . $new_filename;
                    }
                } else {
                    $error = "Invalid file type. Only JPG, PNG, GIF allowed.";
                }
            }
            // --------------------------

            if (empty($error)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, email, phone, password, role, profile_image) VALUES (?, ?, ?, ?, 'guest', ?)");
                $stmt->bind_param("sssss", $username, $email, $phone, $hashed_password, $profile_image_path);

                if ($stmt->execute()) {
                    $_SESSION['success'] = "Account created! Please login.";
                    header("Location: login.php");
                    exit();
                } else {
                    $error = "Registration failed. Try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AJR Majestic Suites</title>
    <link rel="icon" type="image/x-icon" href="../icon/fav_icon_ajr.ico">
    <link rel="stylesheet" href="css/auth_style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="auth-wrapper" style="max-width: 600px;"> 
    <div class="auth-card">
        <a href="../index.php" class="close-btn" title="Go to Homepage">
            <i class="fas fa-times"></i>
        </a>

        <div class="logo-area">
            <i class="fas fa-user-plus"></i>
            <h2>Create Account</h2>
            <p>Join us for a luxurious experience.</p>
        </div>

        <?php if ($error): ?>
            <div class="notification error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST" enctype="multipart/form-data">
            
            <div class="form-row">
                <div class="input-group">
                    <label>Username</label>
                    <div class="input-wrapper">
                        <input type="text" name="username" required value="<?php echo htmlspecialchars($username ?? ''); ?>">
                        <i class="fas fa-user"></i>
                    </div>
                </div>
                <div class="input-group">
                    <label>Email Address</label>
                    <div class="input-wrapper">
                        <input type="email" name="email" required value="<?php echo htmlspecialchars($email ?? ''); ?>">
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>
            </div>

            <div class="input-group">
                <label>Phone Number</label>
                <div class="input-wrapper">
                    <input type="text" name="phone" required value="<?php echo htmlspecialchars($phone ?? ''); ?>">
                    <i class="fas fa-phone"></i>
                </div>
            </div>

            <div class="form-row">
                <div class="input-group">
                    <label>Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="password" required>
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
                <div class="input-group">
                    <label>Confirm Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="confirm_password" required>
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
            </div>

            <div class="input-group">
                <label>Profile Picture (Optional)</label>
                <div class="file-input-wrapper" onclick="document.getElementById('fileInput').click()">
                    <i class="fas fa-cloud-upload-alt" style="font-size:1.5rem; color:#aaa; margin-bottom:5px;"></i>
                    <div style="font-size:0.8rem; color:#666;">Click to upload image</div>
                    <input type="file" name="profile_image" id="fileInput" style="display:none;" onchange="this.parentElement.querySelector('div:last-child').innerText = this.files[0].name">
                    <div style="font-size:0.8rem; color:#275360; margin-top:5px; font-weight:600;"></div>
                </div>
            </div>

            <button type="submit" class="btn-auth">SIGN UP</button>
        </form>

        <div class="auth-links">
            Already have an account? <a href="login.php">Log In</a>
        </div>
    </div>
</div>

</body>
</html>