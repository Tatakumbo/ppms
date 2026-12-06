<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: list.php");
    exit();
}

$prescription_id = intval($_POST['prescription_id'] ?? 0);
$item_id          = intval($_POST['item_id'] ?? 0);
$quantity          = intval($_POST['quantity'] ?? 0);

// Load the prescription item and its medicine
$stmt = $conn->prepare("SELECT * FROM prescription_items WHERE item_id = ? AND prescription_id = ?");
$stmt->bind_param("ii", $item_id, $prescription_id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();

if (!$item) {
    header("Location: view.php?id=$prescription_id&error=Item+not+found");
    exit();
}

$remaining = $item['quantity_prescribed'] - $item['quantity_dispensed'];

if ($quantity <= 0 || $quantity > $remaining) {
    header("Location: view.php?id=$prescription_id&error=Invalid+dispense+quantity");
    exit();
}

// Check total available stock for this medicine (FEFO order)
$inv_stmt = $conn->prepare("
    SELECT * FROM inventory
    WHERE medicine_id = ? AND quantity_on_hand > 0
    ORDER BY (expiry_date IS NULL), expiry_date ASC");
$inv_stmt->bind_param("i", $item['medicine_id']);
$inv_stmt->execute();
$batches = $inv_stmt->get_result();

$total_available = 0;
$batch_rows = [];
while ($b = $batches->fetch_assoc()) {
    $total_available += $b['quantity_on_hand'];
    $batch_rows[] = $b;
}

if ($total_available < $quantity) {
    header("Location: view.php?id=$prescription_id&error=Insufficient+stock+to+dispense+that+quantity");
    exit();
}

$conn->begin_transaction();
try {
    $remaining_to_deduct = $quantity;

    foreach ($batch_rows as $batch) {
        if ($remaining_to_deduct <= 0) break;

        $deduct = min($batch['quantity_on_hand'], $remaining_to_deduct);
        $new_qty = $batch['quantity_on_hand'] - $deduct;

        $upd = $conn->prepare("UPDATE inventory SET quantity_on_hand = ? WHERE inventory_id = ?");
        $upd->bind_param("ii", $new_qty, $batch['inventory_id']);
        $upd->execute();

        $neg_deduct = -$deduct;
        $mv = $conn->prepare("INSERT INTO stock_movements (inventory_id, movement_type, quantity_change, reason, performed_by) VALUES (?, 'dispense', ?, ?, ?)");
        $reason = "Dispensed for prescription #$prescription_id";
        $mv->bind_param("iisi", $batch['inventory_id'], $neg_deduct, $reason, $_SESSION['user_id']);
        $mv->execute();

        $remaining_to_deduct -= $deduct;
    }

    // Record the dispensing transaction
    $disp = $conn->prepare("INSERT INTO dispensing (prescription_item_id, quantity_dispensed, dispensed_by) VALUES (?, ?, ?)");
    $disp->bind_param("iii", $item_id, $quantity, $_SESSION['user_id']);
    $disp->execute();

    // Update prescription item total dispensed
    $new_dispensed = $item['quantity_dispensed'] + $quantity;
    $updItem = $conn->prepare("UPDATE prescription_items SET quantity_dispensed = ? WHERE item_id = ?");
    $updItem->bind_param("ii", $new_dispensed, $item_id);
    $updItem->execute();

    // Recalculate prescription status
    $check = $conn->prepare("SELECT quantity_prescribed, quantity_dispensed FROM prescription_items WHERE prescription_id = ?");
    $check->bind_param("i", $prescription_id);
    $check->execute();
    $all_items = $check->get_result();

    $all_full = true;
    $any_dispensed = false;
    while ($row = $all_items->fetch_assoc()) {
        if ($row['quantity_dispensed'] < $row['quantity_prescribed']) $all_full = false;
        if ($row['quantity_dispensed'] > 0) $any_dispensed = true;
    }

    $new_status = $all_full ? 'dispensed' : ($any_dispensed ? 'partially_dispensed' : 'pending');
    $updRx = $conn->prepare("UPDATE prescriptions SET status = ? WHERE prescription_id = ?");
    $updRx->bind_param("si", $new_status, $prescription_id);
    $updRx->execute();

    $conn->commit();
    log_action($conn, $_SESSION['user_id'], 'medicine_dispensed', "Prescription item ID: $item_id, Qty: $quantity");

    header("Location: view.php?id=$prescription_id&success=1");
    exit();
} catch (Exception $e) {
    $conn->rollback();
    header("Location: view.php?id=$prescription_id&error=Dispensing+failed");
    exit();
}
