<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_admin_level();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: list.php");
    exit();
}

$user_id = intval($_POST['user_id'] ?? 0);

// Never allow disabling yourself
if ($user_id === (int)$_SESSION['user_id']) {
    header("Location: list.php");
    exit();
}

$stmt = $conn->prepare("SELECT status, role FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user) {
    // No one can disable the super admin; only a super admin can disable another admin.
    $target_is_protected = in_array($user['role'], ['admin', 'super_admin'], true);
    if ($user['role'] === 'super_admin' || ($target_is_protected && !is_super_admin())) {
        header("Location: list.php?error=not_permitted");
        exit();
    }

    $new_status = $user['status'] === 'active' ? 'disabled' : 'active';
    $upd = $conn->prepare("UPDATE users SET status = ? WHERE user_id = ?");
    $upd->bind_param("si", $new_status, $user_id);
    $upd->execute();

    log_action($conn, $_SESSION['user_id'], 'user_status_changed', "User ID: $user_id -> $new_status");
}

header("Location: list.php?success=1");
exit();