<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/icons.php';
require_admin_level();

$page_title = 'User Management';

$result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

include '../includes/header.php';
?>

<div class="toolbar">
    <div>
        <h1>User Management</h1>
    </div>
    <a href="add.php" class="btn"><?php echo ppms_icon('plus', 'icon'); ?><span class="btn-label">Add User</span></a>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success"><?php echo ppms_icon('check-circle'); ?><span>Action completed successfully.</span></div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-error"><?php echo ppms_icon('alert-circle'); ?><span>You are not permitted to perform that action.</span></div>
<?php endif; ?>

<div class="card">
    <div class="table-wrap">
    <table>
        <tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th>Created</th><th>Actions</th></tr>
        <?php while ($row = $result->fetch_assoc()):
            $is_self = (int)$row['user_id'] === (int)$_SESSION['user_id'];
            $target_is_protected = in_array($row['role'], ['admin', 'super_admin'], true);
            // Who can enable/disable this account
            $can_toggle = !$is_self && $row['role'] !== 'super_admin' && (!$target_is_protected || is_super_admin());
            // Who can reset this account's password: yourself, any pharmacist, or an admin (super admin only)
            $can_reset = $is_self
                || ($row['role'] === 'pharmacist')
                || ($row['role'] === 'admin' && is_super_admin());
        ?>
        <tr>
            <td><?php echo h($row['full_name']); ?></td>
            <td><?php echo h($row['username']); ?></td>
            <td><?php echo h(str_replace('_', ' ', ucfirst($row['role']))); ?></td>
            <td><span class="badge <?php echo $row['status']==='active' ? 'badge-ok' : 'badge-cancelled'; ?>"><?php echo h(ucfirst($row['status'])); ?></span></td>
            <td><?php echo h(date('d M Y', strtotime($row['created_at']))); ?></td>
            <td class="actions">
                <?php if ($can_reset): ?>
                <a href="reset_password.php?id=<?php echo $row['user_id']; ?>" class="btn btn-sm btn-secondary">Reset Password</a>
                <?php endif; ?>

                <?php if ($is_self): ?>
                    <span style="color:#94a3b8;">(you)</span>
                <?php elseif ($row['role'] === 'super_admin'): ?>
                    <span style="color:#94a3b8;">protected</span>
                <?php elseif ($can_toggle): ?>
                <form method="POST" action="toggle_status.php" style="display:inline;">
                    <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                    <button type="submit" class="btn btn-sm <?php echo $row['status']==='active' ? 'btn-danger' : 'btn-secondary'; ?>">
                        <?php echo $row['status']==='active' ? 'Disable' : 'Enable'; ?>
                    </button>
                </form>
                <?php else: ?>
                    <span style="color:#94a3b8;">not permitted</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>