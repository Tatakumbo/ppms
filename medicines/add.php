<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Add Medicine';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $formulation = trim($_POST['formulation'] ?? '');
    $strength    = trim($_POST['strength'] ?? '');
    $unit        = trim($_POST['unit'] ?? '');
    $category    = trim($_POST['category'] ?? '');

    if ($name === '') {
        $error = "Medicine name is required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO medicines (name, formulation, strength, unit, category) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $formulation, $strength, $unit, $category);
        if ($stmt->execute()) {
            log_action($conn, $_SESSION['user_id'], 'medicine_added', "Medicine: $name");
            header("Location: list.php?success=1");
            exit();
        } else {
            $error = "Could not save medicine.";
        }
        $stmt->close();
    }
}

include '../includes/header.php';
?>

<h1>Add Medicine</h1>

<div class="card">
    <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Name *</label>
            <input type="text" name="name" required value="<?php echo h($_POST['name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Formulation (e.g. tablet, syrup)</label>
            <input type="text" name="formulation" value="<?php echo h($_POST['formulation'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Strength (e.g. 500mg)</label>
            <input type="text" name="strength" value="<?php echo h($_POST['strength'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Unit (e.g. tablet, ml, sachet)</label>
            <input type="text" name="unit" value="<?php echo h($_POST['unit'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" value="<?php echo h($_POST['category'] ?? ''); ?>">
        </div>
        <div class="actions">
            <button type="submit" class="btn">Save Medicine</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
