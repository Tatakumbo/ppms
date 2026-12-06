<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/icons.php';
require_login();

$page_title = 'Patients';

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $conn->prepare("SELECT * FROM patients WHERE full_name LIKE ? OR phone LIKE ? ORDER BY full_name");
    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM patients ORDER BY created_at DESC");
}

include '../includes/header.php';
?>

<div class="toolbar">
    <div>
        <h1>Patients</h1>
    </div>
    <a href="add.php" class="btn"><?php echo ppms_icon('plus', 'icon'); ?><span class="btn-label">Register Patient</span></a>
</div>

<div class="card">
    <form method="GET" class="search-box" style="margin-bottom:16px;">
        <?php echo ppms_icon('search'); ?>
        <input type="text" name="q" placeholder="Search by name or phone" value="<?php echo h($search); ?>">
    </form>

    <div class="table-wrap">
    <table>
        <tr><th>Name</th><th>DOB</th><th>Gender</th><th>Phone</th><th>Registered</th><th>Actions</th></tr>
        <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="6">No patients found.</td></tr>
        <?php endif; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo h($row['full_name']); ?></td>
            <td><?php echo h($row['date_of_birth'] ?? '—'); ?></td>
            <td><?php echo h(ucfirst($row['gender'] ?? '—')); ?></td>
            <td><?php echo h($row['phone'] ?? '—'); ?></td>
            <td><?php echo h(date('d M Y', strtotime($row['created_at']))); ?></td>
            <td class="actions">
                <a href="view.php?id=<?php echo $row['patient_id']; ?>" class="btn btn-sm btn-secondary">View</a>
                <a href="edit.php?id=<?php echo $row['patient_id']; ?>" class="btn btn-sm">Edit</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
