<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/icons.php';
require_admin_level();

$page_title = 'Add User';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $role      = $_POST['role'] ?? 'pharmacist';

    // Only a super admin may create admin accounts; no one can create another super_admin here.
    if ($role === 'super_admin' || ($role === 'admin' && !is_super_admin())) {
        $error = "You are not permitted to assign that role.";
    } elseif ($full_name === '' || $username === '' || $password === '') {
        $error = "All fields are required.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "That username is already taken.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $full_name, $username, $hash, $role);
            if ($stmt->execute()) {
                log_action($conn, $_SESSION['user_id'], 'user_created', "New user: $username ($role)");
                header("Location: list.php?success=1");
                exit();
            } else {
                $error = "Could not create user.";
            }
        }
    }
}

include '../includes/header.php';
?>

<h1>Add User</h1>

<div class="card">
    <?php if ($error): ?><div class="alert alert-error"><?php echo ppms_icon('alert-circle'); ?><span><?php echo h($error); ?></span></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" required value="<?php echo h($_POST['full_name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label for="username">Username *</label>
            <input type="text" id="username" name="username" required value="<?php echo h($_POST['username'] ?? ''); ?>" autocomplete="off">
        </div>
        <div class="form-group">
            <label for="password">Password * (min 6 characters)</label>
            <?php echo ppms_password_field('password', 'password', 'required minlength="6" autocomplete="new-password"'); ?>
        </div>
        <div class="form-group">
            <label>Role *</label>
            <select name="role">
                <option value="pharmacist">Pharmacist</option>
                <?php if (is_super_admin()): ?>
                <option value="admin">Admin</option>
                <?php endif; ?>
            </select>
            <?php if (!is_super_admin()): ?>
            <p style="font-size:12px; color:#64748b; margin-top:4px;">Only a super admin can create Admin accounts.</p>
            <?php endif; ?>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Create User</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>