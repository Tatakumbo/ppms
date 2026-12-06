<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_super_admin();

$page_title = 'Audit Log';

$result = $conn->query("
    SELECT a.*, u.full_name
    FROM audit_log a
    LEFT JOIN users u ON u.user_id = a.user_id
    ORDER BY a.performed_at DESC
    LIMIT 300
");

include '../includes/header.php';
?>

<h1>Audit Log</h1>

<div class="card">
    <div class="table-wrap">
    <table>
        <tr><th>Date/Time</th><th>User</th><th>Action</th><th>Details</th></tr>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo h(date('d M Y H:i:s', strtotime($row['performed_at']))); ?></td>
            <td><?php echo h($row['full_name'] ?? 'Unknown'); ?></td>
            <td><?php echo h(str_replace('_',' ', $row['action'])); ?></td>
            <td><?php echo h($row['details'] ?? '—'); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
