<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/icons.php';
require_login();

$page_title = 'Inventory';

$result = $conn->query("
    SELECT i.*, m.name AS medicine_name, m.unit
    FROM inventory i
    JOIN medicines m ON m.medicine_id = i.medicine_id
    ORDER BY m.name, i.expiry_date ASC
");

include '../includes/header.php';
?>

<div class="toolbar">
    <div>
        <h1>Inventory</h1>
    </div>
    <a href="add.php" class="btn"><?php echo ppms_icon('plus', 'icon'); ?><span class="btn-label">Record Stock Receipt</span></a>
</div>

<div class="card">
    <div class="table-wrap">
    <table>
        <tr><th>Medicine</th><th>Batch</th><th>Qty on Hand</th><th>Threshold</th><th>Expiry</th><th>Status</th><th>Actions</th></tr>
        <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="7">No inventory records yet.</td></tr>
        <?php endif; ?>
        <?php while ($row = $result->fetch_assoc()):
            $is_low = $row['quantity_on_hand'] <= $row['low_stock_threshold'];
            $is_expiring = $row['expiry_date'] && strtotime($row['expiry_date']) <= strtotime('+60 days');
        ?>
        <tr>
            <td><?php echo h($row['medicine_name']); ?></td>
            <td><?php echo h($row['batch_number'] ?? '—'); ?></td>
            <td><?php echo h($row['quantity_on_hand']); ?> <?php echo h($row['unit'] ?? ''); ?></td>
            <td><?php echo h($row['low_stock_threshold']); ?></td>
            <td><?php echo h($row['expiry_date'] ?? '—'); ?></td>
            <td>
                <?php if ($is_low): ?><span class="badge badge-low">Low Stock</span><?php endif; ?>
                <?php if ($is_expiring): ?><span class="badge badge-low">Expiring Soon</span><?php endif; ?>
                <?php if (!$is_low && !$is_expiring): ?><span class="badge badge-ok">OK</span><?php endif; ?>
            </td>
            <td><a href="adjust.php?id=<?php echo $row['inventory_id']; ?>" class="btn btn-sm">Adjust</a></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
