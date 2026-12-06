<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Edit Medicine';
$error = '';

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM medicines WHERE medicine_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$medicine = $stmt->get_result()->fetch_assoc();

if (!$medicine) {
    header("Location: list.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $formulation = trim($_POST['formulation'] ?? '');
    $strength    = trim($_POST['strength'] ?? '');
    $unit        = trim($_POST['unit'] ?? '');
    $category    = trim($_POST['category'] ?? '');

    if ($name === '') {
        $error = "Medicine name is required.";
    } else {
        $upd = $conn->prepare("UPDATE medicines SET name=?, formulation=?, strength=?, unit=?, category=? WHERE medicine_id=?");
        $upd->bind_param("sssssi", $name, $formulation, $strength, $unit, $category, $id);
        if ($upd->execute()) {
            log_action($conn, $_SESSION['user_id'], 'medicine_updated', "Medicine ID: $id");
            header("Location: list.php?success=1");
            exit();
        } else {
            $error = "Could not update medicine.";
        }
        $upd->close();
    }
    $medicine = array_merge($medicine, $_POST);
}

include '../includes/header.php';
?>

<h1>Edit Medicine</h1>

<div class="card">
    <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Name *</label>
            <input type="text" name="name" required value="<?php echo h($medicine['name']); ?>">
        </div>
        <div class="form-group">
            <label>Formulation</label>
            <input type="text" name="formulation" value="<?php echo h($medicine['formulation']); ?>">
        </div>
        <div class="form-group">
            <label>Strength</label>
            <input type="text" name="strength" value="<?php echo h($medicine['strength']); ?>">
        </div>
        <div class="form-group">
            <label>Unit</label>
            <input type="text" name="unit" value="<?php echo h($medicine['unit']); ?>">
        </div>
        <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" value="<?php echo h($medicine['category']); ?>">
        </div>
        <div class="actions">
            <button type="submit" class="btn">Update Medicine</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
