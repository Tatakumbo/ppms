<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/icons.php';
require_login();

$page_title = 'Reset Password';
$error = '';

$id = intval($_GET['id'] ?? ($_POST['user_id'] ?? 0));

$stmt = $conn->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$target = $stmt->get_result()->fetch_assoc();

if (!$target) {
    header("Location: " . BASE_URL . "/dashboard.php");
    exit();
}

$is_self = (int)$target['user_id'] === (int)$_SESSION['user_id'];
$actor_is_admin_level = in_array($_SESSION['role'], ['admin', 'super_admin'], true);

// Anyone may reset their own password (with current-password verification below).
// Resetting someone else's password requires admin-level access.
if (!$is_self && !$actor_is_admin_level) {
    header("Location: " . BASE_URL . "/dashboard.php?error=unauthorized");
    exit();
}

// Fine-grained rule for resetting OTHER people's passwords:
// admins can reset pharmacist passwords; only a super admin can reset an admin's password.
$can_reset = $is_self
    || ($target['role'] === 'pharmacist')
    || ($target['role'] === 'admin' && is_super_admin());

if (!$can_reset) {
    header("Location: list.php?error=not_permitted");
    exit();
}

// Where "Cancel" / success should send the user back to - pharmacists can't see User Management.
$return_url = $actor_is_admin_level ? (BASE_URL . '/users/list.php') : (BASE_URL . '/dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($is_self && !password_verify($current_password, $target['password'])) {
        // A self-change always requires proving you know the current password -
        // this stops someone at an unlocked terminal from hijacking the account.
        $error = "Current password is incorrect.";
    } elseif (strlen($password) < 6) {
        $error = "New password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "New passwords do not match.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $upd->bind_param("si", $hash, $id);
        if ($upd->execute()) {
            $log_msg = $is_self ? "User changed their own password" : "Password reset for user ID: $id ({$target['username']})";
            log_action($conn, $_SESSION['user_id'], 'password_reset', $log_msg);
            header("Location: $return_url?success=1");
            exit();
        } else {
            $error = "Could not reset password.";
        }
    }
}

include '../includes/header.php';
?>

<h1><?php echo $is_self ? 'Change My Password' : 'Reset Password'; ?></h1>

<div class="card">
    <p><strong>User:</strong> <?php echo h($target['full_name']); ?> (<?php echo h($target['username']); ?>)</p>

    <?php if ($error): ?><div class="alert alert-error"><?php echo ppms_icon('alert-circle'); ?><span><?php echo h($error); ?></span></div><?php endif; ?>

    <form method="POST">
        <input type="hidden" name="user_id" value="<?php echo $id; ?>">

        <?php if ($is_self): ?>
        <div class="form-group">
            <label for="current_password">Current Password *</label>
            <?php echo ppms_password_field('current_password', 'current_password', 'required autocomplete="current-password"'); ?>
        </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="password">New Password * (min 6 characters)</label>
            <?php echo ppms_password_field('password', 'password', 'required minlength="6" autocomplete="new-password"'); ?>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm New Password *</label>
            <?php echo ppms_password_field('confirm_password', 'confirm_password', 'required minlength="6" autocomplete="new-password"'); ?>
        </div>
        <div class="actions">
            <button type="submit" class="btn"><?php echo $is_self ? 'Update Password' : 'Reset Password'; ?></button>
            <a href="<?php echo $return_url; ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>