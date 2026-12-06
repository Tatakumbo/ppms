<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/icons.php';
require_login();

$page_title = 'Prescriptions';

$status_filter = $_GET['status'] ?? '';
$sql = "
    SELECT p.*, pt.full_name AS patient_name
    FROM prescriptions p
    JOIN patients pt ON pt.patient_id = p.patient_id";
if ($status_filter !== '') {
    $sql .= " WHERE p.status = ?";
}
$sql .= " ORDER BY p.prescription_date DESC";

$stmt = $conn->prepare($sql);
if ($status_filter !== '') {
    $stmt->bind_param("s", $status_filter);
}
$stmt->execute();
$result = $stmt->get_result();

include '../includes/header.php';

$status_badges = [
    'pending' => 'badge-pending',
    'partially_dispensed' => 'badge-pending',
    'dispensed' => 'badge-dispensed',
    'cancelled' => 'badge-cancelled',
];
?>

<div class="toolbar">
    <div>
        <h1>Prescriptions</h1>
    </div>
    <a href="add.php" class="btn"><?php echo ppms_icon('plus', 'icon'); ?><span class="btn-label">New Prescription</span></a>
</div>

<div class="card">
    <form method="GET" style="margin-bottom:16px; max-width:240px;" data-no-loading="true">
        <select name="status" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="pending" <?php echo $status_filter==='pending'?'selected':''; ?>>Pending</option>
            <option value="partially_dispensed" <?php echo $status_filter==='partially_dispensed'?'selected':''; ?>>Partially Dispensed</option>
            <option value="dispensed" <?php echo $status_filter==='dispensed'?'selected':''; ?>>Dispensed</option>
            <option value="cancelled" <?php echo $status_filter==='cancelled'?'selected':''; ?>>Cancelled</option>
        </select>
    </form>

    <div class="table-wrap">
    <table>
        <tr><th>Date</th><th>Patient</th><th>Prescriber</th><th>Status</th><th>Actions</th></tr>
        <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="5">No prescriptions found.</td></tr>
        <?php endif; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo h($row['prescription_date']); ?></td>
            <td><?php echo h($row['patient_name']); ?></td>
            <td><?php echo h($row['prescriber_name'] ?? '—'); ?></td>
            <td><span class="badge <?php echo $status_badges[$row['status']] ?? ''; ?>"><?php echo h(str_replace('_',' ',$row['status'])); ?></span></td>
            <td><a href="view.php?id=<?php echo $row['prescription_id']; ?>" class="btn btn-sm btn-secondary">View</a></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
