<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Patient Details';

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM patients WHERE patient_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();

if (!$patient) {
    header("Location: list.php");
    exit();
}

$rx_stmt = $conn->prepare("SELECT * FROM prescriptions WHERE patient_id = ? ORDER BY prescription_date DESC");
$rx_stmt->bind_param("i", $id);
$rx_stmt->execute();
$prescriptions = $rx_stmt->get_result();

include '../includes/header.php';

$status_badges = [
    'pending' => 'badge-pending',
    'partially_dispensed' => 'badge-pending',
    'dispensed' => 'badge-dispensed',
    'cancelled' => 'badge-cancelled',
];
?>

<div class="toolbar">
    <h1><?php echo h($patient['full_name']); ?></h1>
    <a href="edit.php?id=<?php echo $id; ?>" class="btn">Edit Patient</a>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">Patient details updated successfully.</div>
<?php endif; ?>

<div class="card">
    <h2>Patient Information</h2>
    <p><strong>Date of Birth:</strong> <?php echo h($patient['date_of_birth'] ?? '—'); ?></p>
    <p><strong>Gender:</strong> <?php echo h(ucfirst($patient['gender'] ?? '—')); ?></p>
    <p><strong>Phone:</strong> <?php echo h($patient['phone'] ?? '—'); ?></p>
    <p><strong>Address:</strong> <?php echo h($patient['address'] ?? '—'); ?></p>
    <p><strong>Allergies / Notes:</strong> <?php echo h($patient['allergies_notes'] ?? '—'); ?></p>
</div>

<div class="card">
    <div class="toolbar">
        <h2>Prescription History</h2>
        <a href="../prescriptions/add.php?patient_id=<?php echo $id; ?>" class="btn btn-sm">+ New Prescription</a>
    </div>
    <table>
        <tr><th>Date</th><th>Prescriber</th><th>Status</th><th>Actions</th></tr>
        <?php if ($prescriptions->num_rows === 0): ?>
        <tr><td colspan="4">No prescriptions on record.</td></tr>
        <?php endif; ?>
        <?php while ($rx = $prescriptions->fetch_assoc()): ?>
        <tr>
            <td><?php echo h($rx['prescription_date']); ?></td>
            <td><?php echo h($rx['prescriber_name'] ?? '—'); ?></td>
            <td><span class="badge <?php echo $status_badges[$rx['status']] ?? ''; ?>"><?php echo h(str_replace('_',' ', $rx['status'])); ?></span></td>
            <td><a href="../prescriptions/view.php?id=<?php echo $rx['prescription_id']; ?>" class="btn btn-sm btn-secondary">View</a></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<?php include '../includes/footer.php'; ?>
