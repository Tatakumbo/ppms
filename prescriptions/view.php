<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Prescription Details';

$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT p.*, pt.full_name AS patient_name, pt.patient_id
    FROM prescriptions p JOIN patients pt ON pt.patient_id = p.patient_id
    WHERE p.prescription_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$rx = $stmt->get_result()->fetch_assoc();

if (!$rx) {
    header("Location: list.php");
    exit();
}

$items_stmt = $conn->prepare("
    SELECT pi.*, m.name AS medicine_name, m.unit
    FROM prescription_items pi JOIN medicines m ON m.medicine_id = pi.medicine_id
    WHERE pi.prescription_id = ?");
$items_stmt->bind_param("i", $id);
$items_stmt->execute();
$items = $items_stmt->get_result();

include '../includes/header.php';

$status_badges = [
    'pending' => 'badge-pending',
    'partially_dispensed' => 'badge-pending',
    'dispensed' => 'badge-dispensed',
    'cancelled' => 'badge-cancelled',
];
?>

<div class="toolbar">
    <h1>Prescription #<?php echo $rx['prescription_id']; ?></h1>
    <span class="badge <?php echo $status_badges[$rx['status']] ?? ''; ?>"><?php echo h(str_replace('_',' ',$rx['status'])); ?></span>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">Dispensing recorded successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="alert alert-error"><?php echo h($_GET['error']); ?></div>
<?php endif; ?>

<div class="card">
    <p><strong>Patient:</strong> <a href="../patients/view.php?id=<?php echo $rx['patient_id']; ?>"><?php echo h($rx['patient_name']); ?></a></p>
    <p><strong>Prescriber:</strong> <?php echo h($rx['prescriber_name'] ?? '—'); ?></p>
    <p><strong>Date:</strong> <?php echo h($rx['prescription_date']); ?></p>
    <p><strong>Notes:</strong> <?php echo h($rx['notes'] ?? '—'); ?></p>
</div>

<div class="card">
    <h2>Medicine Items</h2>
    <table>
        <tr><th>Medicine</th><th>Dosage</th><th>Prescribed</th><th>Dispensed</th><th>Remaining</th><th>Action</th></tr>
        <?php while ($item = $items->fetch_assoc()):
            $remaining = $item['quantity_prescribed'] - $item['quantity_dispensed'];
        ?>
        <tr>
            <td><?php echo h($item['medicine_name']); ?></td>
            <td><?php echo h($item['dosage_instructions']); ?></td>
            <td><?php echo h($item['quantity_prescribed']); ?> <?php echo h($item['unit']); ?></td>
            <td><?php echo h($item['quantity_dispensed']); ?></td>
            <td><?php echo h($remaining); ?></td>
            <td>
                <?php if ($remaining > 0 && $rx['status'] !== 'cancelled'): ?>
                <form method="POST" action="dispense.php" style="display:flex; gap:6px;">
                    <input type="hidden" name="prescription_id" value="<?php echo $id; ?>">
                    <input type="hidden" name="item_id" value="<?php echo $item['item_id']; ?>">
                    <input type="number" name="quantity" min="1" max="<?php echo $remaining; ?>" style="width:70px;" required>
                    <button type="submit" class="btn btn-sm">Dispense</button>
                </form>
                <?php else: ?>
                    <span style="color:#94a3b8;">—</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<?php if ($rx['status'] !== 'cancelled' && $rx['status'] !== 'dispensed'): ?>
<form method="POST" action="cancel.php" onsubmit="return confirm('Cancel this prescription?');">
    <input type="hidden" name="prescription_id" value="<?php echo $id; ?>">
    <button type="submit" class="btn btn-danger btn-sm">Cancel Prescription</button>
</form>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
