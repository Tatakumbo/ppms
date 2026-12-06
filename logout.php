<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

if (isset($_SESSION['user_id'])) {
    log_action($conn, $_SESSION['user_id'], 'logout', 'User logged out');
}

session_unset();
session_destroy();
header("Location: login.php");
exit();
