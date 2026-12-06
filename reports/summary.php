<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Reports';

// Top dispensed medicines (last 30 days)
$top_meds = $conn->query("
    SELECT m.name, SUM(d.quantity_dispensed) AS total_dispensed
    FROM dispensing d
    JOIN prescription_items pi ON pi.item_id = d.prescription_item_id
    JOIN medicines m ON m.medicine_id = pi.medicine_id
    WHERE d.dispensed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY m.medicine_id
    ORDER BY total_dispensed DESC
    LIMIT 10
");

// Low stock report
$low_stock = $conn->query("
    SELECT m.name, i.quantity_on_hand, i.low_stock_threshold
    FROM inventory i JOIN medicines m ON m.medicine_id = i.medicine_id
    WHERE i.quantity_on_hand <= i.low_stock_threshold
    ORDER BY i.quantity_on_hand ASC
");

// Expiring soon report
$expiring = $conn->query("
    SELECT m.name, i.batch_number, i.quantity_on_hand, i.expiry_date
    FROM inventory i JOIN medicines m ON m.medicine_id = i.medicine_id
    WHERE i.expiry_date IS NOT NULL AND i.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY)
    ORDER BY i.expiry_date ASC
");

// Prescription status breakdown
$status_counts = $conn->query("
    SELECT status, COUNT(*) AS c FROM prescriptions GROUP BY status
");

// Sales (dispensing) per day - last 14 days
$sales_per_day = $conn->query("
    SELECT DATE(d.dispensed_at) AS sale_date, SUM(d.quantity_dispensed) AS total_units, COUNT(*) AS transactions
    FROM dispensing d
    WHERE d.dispensed_at >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
    GROUP BY DATE(d.dispensed_at)
    ORDER BY sale_date DESC
");

// Doctor-wise prescriptions
$doctor_wise = $conn->query("
    SELECT COALESCE(NULLIF(TRIM(prescriber_name), ''), 'Not specified') AS prescriber, COUNT(*) AS total_prescriptions
    FROM prescriptions
    GROUP BY prescriber
    ORDER BY total_prescriptions DESC
");

include '../includes/header.php';
?>

<h1>Reports</h1>

<div class="card">
    <h2>Prescription Status Overview</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Status</th><th>Count</th></tr>
        <?php while ($row = $status_counts->fetch_assoc()): ?>
        <tr><td><?php echo h(str_replace('_',' ', $row['status'])); ?></td><td><?php echo h($row['c']); ?></td></tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<div class="card">
    <h2>Sales Per Day (Last 14 Days)</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Date</th><th>Transactions</th><th>Total Units Dispensed</th></tr>
        <?php if ($sales_per_day->num_rows === 0): ?><tr><td colspan="3">No sales recorded in this period.</td></tr><?php endif; ?>
        <?php while ($row = $sales_per_day->fetch_assoc()): ?>
        <tr>
            <td><?php echo h(date('d M Y', strtotime($row['sale_date']))); ?></td>
            <td><?php echo h($row['transactions']); ?></td>
            <td><?php echo h($row['total_units']); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<div class="card">
    <h2>Prescriptions by Doctor</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Prescriber</th><th>Total Prescriptions</th></tr>
        <?php if ($doctor_wise->num_rows === 0): ?><tr><td colspan="2">No prescriptions on record.</td></tr><?php endif; ?>
        <?php while ($row = $doctor_wise->fetch_assoc()): ?>
        <tr>
            <td><?php echo h($row['prescriber']); ?></td>
            <td><?php echo h($row['total_prescriptions']); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<div class="card">
    <h2>Top Dispensed Medicines (Last 30 Days)</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Medicine</th><th>Total Dispensed</th></tr>
        <?php if ($top_meds->num_rows === 0): ?><tr><td colspan="2">No dispensing activity yet.</td></tr><?php endif; ?>
        <?php while ($row = $top_meds->fetch_assoc()): ?>
        <tr><td><?php echo h($row['name']); ?></td><td><?php echo h($row['total_dispensed']); ?></td></tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<div class="card">
    <h2>Low-Stock Medicines</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Medicine</th><th>Qty on Hand</th><th>Threshold</th></tr>
        <?php if ($low_stock->num_rows === 0): ?><tr><td colspan="3">No low-stock items.</td></tr><?php endif; ?>
        <?php while ($row = $low_stock->fetch_assoc()): ?>
        <tr><td><?php echo h($row['name']); ?></td><td><?php echo h($row['quantity_on_hand']); ?></td><td><?php echo h($row['low_stock_threshold']); ?></td></tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<div class="card">
    <h2>Expiring Soon (Next 60 Days)</h2>
    <div class="table-wrap">
    <table>
        <tr><th>Medicine</th><th>Batch</th><th>Qty</th><th>Expiry Date</th></tr>
        <?php if ($expiring->num_rows === 0): ?><tr><td colspan="4">No medicines expiring soon.</td></tr><?php endif; ?>
        <?php while ($row = $expiring->fetch_assoc()): ?>
        <tr>
            <td><?php echo h($row['name']); ?></td>
            <td><?php echo h($row['batch_number'] ?? '—'); ?></td>
            <td><?php echo h($row['quantity_on_hand']); ?></td>
            <td><?php echo h($row['expiry_date']); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
