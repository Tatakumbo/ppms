<?php
require_once 'includes/auth.php';
require_once 'includes/icons.php';

// Logged-in users skip the landing page and go straight to work
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPMS - Pharmacy Prescription Management System</title>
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
            <h2>Pharmacy Prescription Management System</h2>
            <p>A single, reliable workflow for patient records, prescriptions and stock control at the pharmacy counter.</p>
            <ul class="login-feature-list">
                <li><span class="icon-wrap"><?php echo ppms_icon('users'); ?></span> Patient records and prescription history</li>
                <li><span class="icon-wrap"><?php echo ppms_icon('package'); ?></span> Dispensing with automatic stock deduction</li>
                <li><span class="icon-wrap"><?php echo ppms_icon('alert-triangle'); ?></span> Low-stock and expiry alerts</li>
                <li><span class="icon-wrap"><?php echo ppms_icon('shield'); ?></span> Reporting and a full audit trail</li>
            </ul>
        </div>
        <div class="login-visual-foot">Built for accuracy at every step of the dispensing process.</div>
    </div>

    <div class="login-form-side">
        <div class="login-box" style="text-align:center;">
            <h1>Welcome to PPMS</h1>
            <p class="sub">Sign in with your staff credentials to get started.</p>
            <a href="login.php" class="btn btn-block">
                <span class="btn-label">Go to Login</span>
            </a>
            <p class="login-hint">Need access? Contact your system administrator.</p>
        </div>
    </div>
</div>
</body>
</html>
