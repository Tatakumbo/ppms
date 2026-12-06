<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Record Stock Receipt';
$error = '';

$medicines = $conn->query("SELECT medicine_id, name, unit FROM medicines ORDER BY name");
$selected_medicine = intval($_GET['medicine_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medicine_id = intval($_POST['medicine_id'] ?? 0);
    $batch       = trim($_POST['batch_number'] ?? '');
    $quantity    = intval($_POST['quantity'] ?? 0);
    $threshold   = intval($_POST['low_stock_threshold'] ?? 10);
    $expiry      = $_POST['expiry_date'] ?? null;

    if ($medicine_id <= 0 || $quantity <= 0) {
        $error = "Please select a medicine and enter a valid quantity.";
    } else {
        $expiry_val = $expiry !== '' ? $expiry : null;
        $stmt = $conn->prepare("INSERT INTO inventory (medicine_id, batch_number, quantity_on_hand, low_stock_threshold, expiry_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isiis", $medicine_id, $batch, $quantity, $threshold, $expiry_val);

        if ($stmt->execute()) {
            $inventory_id = $stmt->insert_id;
            $mv = $conn->prepare("INSERT INTO stock_movements (inventory_id, movement_type, quantity_change, reason, performed_by) VALUES (?, 'receipt', ?, 'Initial stock receipt', ?)");
            $mv->bind_param("iii", $inventory_id, $quantity, $_SESSION['user_id']);
            $mv->execute();

            log_action($conn, $_SESSION['user_id'], 'stock_received', "Medicine ID: $medicine_id, Qty: $quantity");
            header("Location: list.php?success=1");
            exit();
        } else {
            $error = "Could not save stock record.";
        }
        $stmt->close();
    }
}

include '../includes/header.php';
?>

<h1>Record Stock Receipt</h1>

<div class="card">
    <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Medicine *</label>
            <select name="medicine_id" required>
                <option value="">-- Select Medicine --</option>
                <?php while ($m = $medicines->fetch_assoc()): ?>
                <option value="<?php echo $m['medicine_id']; ?>" <?php echo $selected_medicine === (int)$m['medicine_id'] ? 'selected' : ''; ?>>
                    <?php echo h($m['name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Batch Number</label>
            <input type="text" name="batch_number">
        </div>
        <div class="form-group">
            <label>Quantity Received *</label>
            <input type="number" name="quantity" min="1" required>
        </div>
        <div class="form-group">
            <label>Low-Stock Threshold</label>
            <input type="number" name="low_stock_threshold" min="0" value="10">
        </div>
        <div class="form-group">
            <label>Expiry Date</label>
            <input type="date" name="expiry_date">
        </div>
        <div class="actions">
            <button type="submit" class="btn">Save Stock Receipt</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
