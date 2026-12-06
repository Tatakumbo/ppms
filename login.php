<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/icons.php';

// If already logged in, go straight to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Please enter both username and password.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, full_name, username, password, role, status FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if ($user['status'] !== 'active') {
                $error = "This account has been disabled. Contact the administrator.";
            } elseif (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];

                log_action($conn, $user['user_id'], 'login', 'User logged in');

                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Incorrect username or password.";
            }
        } else {
            $error = "Incorrect username or password.";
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
    <title>Login - PPMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-visual">
        <div class="login-visual-top">
            <span class="brand-mark" style="background:rgba(255,255,255,0.16); box-shadow:none;"><?php echo ppms_icon('mortar'); ?></span>
            PPMS
        </div>
        <div class="login-visual-body">
            <h2>Everything your pharmacy counter needs, in one place.</h2>
            <p>Manage patients, prescriptions and stock with a system built for accuracy and speed.</p>
            <ul class="login-feature-list">
                <li><span class="icon-wrap"><?php echo ppms_icon('clipboard'); ?></span> Track prescriptions from intake to dispensing</li>
                <li><span class="icon-wrap"><?php echo ppms_icon('archive'); ?></span> Real-time inventory with low-stock alerts</li>
                <li><span class="icon-wrap"><?php echo ppms_icon('bar-chart'); ?></span> Reporting on dispensing and stock trends</li>
            </ul>
        </div>
        <div class="login-visual-foot">Pharmacy Prescription Management System</div>
    </div>

    <div class="login-form-side">
        <div class="login-box">
            <h1>Welcome back</h1>
            <p class="sub">Sign in to continue to your dashboard.</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo ppms_icon('alert-circle'); ?><span><?php echo h($error); ?></span></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required autofocus autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false">
                            <span class="icon-eye"><?php echo ppms_icon('eye'); ?></span>
                            <span class="icon-eye-off"><?php echo ppms_icon('eye-off'); ?></span>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-block">
                    <svg class="spinner" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><circle cx="12" cy="12" r="9" stroke-opacity="0.25"></circle><path d="M21 12a9 9 0 0 0-9-9"></path></svg>
                    <span class="btn-label">Log In</span>
                </button>
            </form>

            <p class="login-hint">Need access? Contact your system administrator.</p>
        </div>
    </div>
</div>
<script src="js/app.js"></script>
</body>
</html>
