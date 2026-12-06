<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/icons.php';
require_login();

$page_title = 'Medicines';

$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $conn->prepare("
        SELECT m.*, COALESCE(SUM(i.quantity_on_hand),0) AS total_stock
        FROM medicines m
        LEFT JOIN inventory i ON i.medicine_id = m.medicine_id
        WHERE m.name LIKE ?
        GROUP BY m.medicine_id ORDER BY m.name");
    $like = "%$search%";
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("
        SELECT m.*, COALESCE(SUM(i.quantity_on_hand),0) AS total_stock
        FROM medicines m
        LEFT JOIN inventory i ON i.medicine_id = m.medicine_id
        GROUP BY m.medicine_id ORDER BY m.name");
}

include '../includes/header.php';
?>

<div class="toolbar">
    <div>
        <h1>Medicines</h1>
    </div>
    <a href="add.php" class="btn"><?php echo ppms_icon('plus', 'icon'); ?><span class="btn-label">Add Medicine</span></a>
</div>

<div class="card">
    <form method="GET" class="search-box" style="margin-bottom:16px;">
        <?php echo ppms_icon('search'); ?>
        <input type="text" name="q" placeholder="Search by name" value="<?php echo h($search); ?>">
    </form>

    <div class="table-wrap">
    <table>
        <tr><th>Name</th><th>Formulation</th><th>Strength</th><th>Category</th><th>Total Stock</th><th>Actions</th></tr>
        <?php if ($result->num_rows === 0): ?>
        <tr><td colspan="6">No medicines found.</td></tr>
        <?php endif; ?>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?php echo h($row['name']); ?></td>
            <td><?php echo h($row['formulation'] ?? '—'); ?></td>
            <td><?php echo h($row['strength'] ?? '—'); ?></td>
            <td><?php echo h($row['category'] ?? '—'); ?></td>
            <td><?php echo h($row['total_stock']); ?> <?php echo h($row['unit'] ?? ''); ?></td>
            <td class="actions">
                <a href="edit.php?id=<?php echo $row['medicine_id']; ?>" class="btn btn-sm">Edit</a>
                <a href="../inventory/add.php?medicine_id=<?php echo $row['medicine_id']; ?>" class="btn btn-sm btn-secondary">Add Stock</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
