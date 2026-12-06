<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Adjust Stock';
$error = '';

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("
    SELECT i.*, m.name AS medicine_name, m.unit
    FROM inventory i JOIN medicines m ON m.medicine_id = i.medicine_id
    WHERE i.inventory_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$inventory = $stmt->get_result()->fetch_assoc();

if (!$inventory) {
    header("Location: list.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $change = intval($_POST['quantity_change'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    if ($change === 0 || $reason === '') {
        $error = "Enter a non-zero adjustment amount and a reason.";
    } else {
        $new_qty = $inventory['quantity_on_hand'] + $change;
        if ($new_qty < 0) {
            $error = "Adjustment would result in negative stock.";
        } else {
            $upd = $conn->prepare("UPDATE inventory SET quantity_on_hand = ? WHERE inventory_id = ?");
            $upd->bind_param("ii", $new_qty, $id);
            $upd->execute();

            $mv = $conn->prepare("INSERT INTO stock_movements (inventory_id, movement_type, quantity_change, reason, performed_by) VALUES (?, 'adjustment', ?, ?, ?)");
            $mv->bind_param("iisi", $id, $change, $reason, $_SESSION['user_id']);
            $mv->execute();

            log_action($conn, $_SESSION['user_id'], 'stock_adjusted', "Inventory ID: $id, Change: $change, Reason: $reason");
            header("Location: list.php?success=1");
            exit();
        }
    }
}

include '../includes/header.php';
?>

<h1>Adjust Stock: <?php echo h($inventory['medicine_name']); ?></h1>

<div class="card">
    <p><strong>Current Quantity:</strong> <?php echo h($inventory['quantity_on_hand']); ?> <?php echo h($inventory['unit']); ?></p>
    <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Quantity Change (use negative number to reduce stock) *</label>
            <input type="number" name="quantity_change" required>
        </div>
        <div class="form-group">
            <label>Reason *</label>
            <input type="text" name="reason" required placeholder="e.g. Damaged stock, stock count correction">
        </div>
        <div class="actions">
            <button type="submit" class="btn">Save Adjustment</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>

    <h3 style="margin-top:24px;">Movement History</h3>
    <?php
    $mv_stmt = $conn->prepare("SELECT sm.*, u.full_name FROM stock_movements sm LEFT JOIN users u ON u.user_id = sm.performed_by WHERE sm.inventory_id = ? ORDER BY sm.performed_at DESC");
    $mv_stmt->bind_param("i", $id);
    $mv_stmt->execute();
    $movements = $mv_stmt->get_result();
    ?>
    <table>
        <tr><th>Date</th><th>Type</th><th>Change</th><th>Reason</th><th>By</th></tr>
        <?php while ($mv = $movements->fetch_assoc()): ?>
        <tr>
            <td><?php echo h(date('d M Y H:i', strtotime($mv['performed_at']))); ?></td>
            <td><?php echo h(ucfirst($mv['movement_type'])); ?></td>
            <td><?php echo h($mv['quantity_change']); ?></td>
            <td><?php echo h($mv['reason'] ?? '—'); ?></td>
            <td><?php echo h($mv['full_name'] ?? 'System'); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
