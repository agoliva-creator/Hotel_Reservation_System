<?php
// auth/login.php
session_start();
require_once '../includes/db.php';

// Redirect if already logged in (Adjusted paths for your folder structure)
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') header("Location: ../admin/dashboard.php");
    elseif ($_SESSION['role'] === 'receptionist') header("Location: ../receptionist/dashboard.php");
    else header("Location: ../index.php");
    exit();
}

$error = '';
$success = isset($_SESSION['success']) ? $_SESSION['success'] : '';
unset($_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?"); //"Statement." it represents a Prepared Statement object
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                // Corrected Redirects
                if ($user['role'] === 'admin') header("Location: ../admin/dashboard.php");
                elseif ($user['role'] === 'receptionist') header("Location: ../receptionist/dashboard.php");
                else header("Location: ../index.php");
                exit();
            } else {
                $error = "Invalid credentials.";
            }
        } else {
            $error = "Invalid credentials.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AJR Majestic Suites</title>
    <link rel="icon" type="image/x-icon" href="../icon/fav_icon_ajr.ico">
    <link rel="stylesheet" href="css/auth_style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">
        <a href="../index.php" class="close-btn" title="Go to Homepage">
            <i class="fas fa-times"></i>
        </a>

        <div class="logo-area">
            <i class="fas fa-hotel"></i>
            <h2>Majestic Suites</h2>
            <p>Welcome back! Please login to continue.</p>
        </div>

        <?php if ($success): ?>
            <div class="notification success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="notification error"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="input-group">
                <label>Username</label>
                <div class="input-wrapper">
                    <input type="text" name="username" placeholder="Enter your username" required value="<?php echo htmlspecialchars($username ?? ''); ?>">
                    <i class="fas fa-user"></i>
                </div>
            </div>
            
            <div class="input-group">
                <label>Password</label>
                <div class="input-wrapper">
                    <input type="password" name="password" placeholder="Enter your password" required>
                    <i class="fas fa-lock"></i>
                </div>
            </div>

            <button type="submit" class="btn-auth">LOG IN</button>
        </form>

        <div class="auth-links">
            Don't have an account? <a href="register.php">Create Account</a>
        </div>
    </div>
</div>

</body>
</html>