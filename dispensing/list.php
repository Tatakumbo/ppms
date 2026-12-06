<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Dispensing History';

$result = $conn->query("
    SELECT d.*, m.name AS medicine_name, m.unit, pt.full_name AS patient_name,
           u.full_name AS dispensed_by_name, pi.prescription_id
    FROM dispensing d
    JOIN prescription_items pi ON pi.item_id = d.prescription_item_id
    JOIN medicines m ON m.medicine_id = pi.medicine_id
    JOIN prescriptions p ON p.prescription_id = pi.prescription_id
    JOIN patients pt ON pt.patient_id = p.patient_id
    LEFT JOIN users u ON u.user_id = d.dispensed_by
    ORDER BY d.dispensed_at DESC
    LIMIT 200
");

include '../includes/header.php';
?>

<h1>Dispensing History</h1>

<div class="card">
    <div class="table-wrap">
    <table>
        <tr><th>Date/Time</th><th>Patient</th><th>Medicine</th><th>Qty</th><th>Dispensed By</th><th>Prescription</th></tr>
        <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="6">No dispensing records yet.</td></tr>
        <?php endif; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo h(date('d M Y H:i', strtotime($row['dispensed_at']))); ?></td>
            <td><?php echo h($row['patient_name']); ?></td>
            <td><?php echo h($row['medicine_name']); ?></td>
            <td><?php echo h($row['quantity_dispensed']); ?> <?php echo h($row['unit']); ?></td>
            <td><?php echo h($row['dispensed_by_name'] ?? 'System'); ?></td>
            <td><a href="../prescriptions/view.php?id=<?php echo $row['prescription_id']; ?>" class="btn btn-sm btn-secondary">View Rx</a></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
