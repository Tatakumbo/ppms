<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: list.php");
    exit();
}

$prescription_id = intval($_POST['prescription_id'] ?? 0);

$stmt = $conn->prepare("UPDATE prescriptions SET status = 'cancelled' WHERE prescription_id = ?");
$stmt->bind_param("i", $prescription_id);
$stmt->execute();

log_action($conn, $_SESSION['user_id'], 'prescription_cancelled', "Prescription ID: $prescription_id");

header("Location: view.php?id=$prescription_id");
exit();
