<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'New Prescription';
$error = '';

$patients  = $conn->query("SELECT patient_id, full_name FROM patients ORDER BY full_name");
$medicines = $conn->query("SELECT medicine_id, name, unit FROM medicines ORDER BY name");
$medicines_arr = $medicines->fetch_all(MYSQLI_ASSOC);

$selected_patient = intval($_GET['patient_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id      = intval($_POST['patient_id'] ?? 0);
    $prescriber_name = trim($_POST['prescriber_name'] ?? '');
    $prescription_date = $_POST['prescription_date'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');

    $item_medicine_ids = $_POST['item_medicine_id'] ?? [];
    $item_dosages      = $_POST['item_dosage'] ?? [];
    $item_quantities    = $_POST['item_quantity'] ?? [];

    if ($patient_id <= 0) {
        $error = "Please select a patient.";
    } elseif (empty($item_medicine_ids)) {
        $error = "Add at least one medicine to the prescription.";
    } else {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id, prescriber_name, prescription_date, notes, created_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssi", $patient_id, $prescriber_name, $prescription_date, $notes, $_SESSION['user_id']);
            $stmt->execute();
            $prescription_id = $stmt->insert_id;

            $item_stmt = $conn->prepare("INSERT INTO prescription_items (prescription_id, medicine_id, dosage_instructions, quantity_prescribed) VALUES (?, ?, ?, ?)");

            for ($i = 0; $i < count($item_medicine_ids); $i++) {
                $med_id = intval($item_medicine_ids[$i]);
                $dosage = trim($item_dosages[$i] ?? '');
                $qty    = intval($item_quantities[$i] ?? 0);

                if ($med_id > 0 && $dosage !== '' && $qty > 0) {
                    $item_stmt->bind_param("iisi", $prescription_id, $med_id, $dosage, $qty);
                    $item_stmt->execute();
                }
            }

            $conn->commit();
            log_action($conn, $_SESSION['user_id'], 'prescription_created', "Prescription ID: $prescription_id");
            header("Location: view.php?id=$prescription_id");
            exit();
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Could not save prescription. Please try again.";
        }
    }
}

include '../includes/header.php';
?>

<h1>New Prescription</h1>

<div class="card">
    <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>

    <form method="POST" id="rxForm">
        <div class="form-group">
            <label>Patient *</label>
            <select name="patient_id" required>
                <option value="">-- Select Patient --</option>
                <?php while ($p = $patients->fetch_assoc()): ?>
                <option value="<?php echo $p['patient_id']; ?>" <?php echo $selected_patient === (int)$p['patient_id'] ? 'selected' : ''; ?>>
                    <?php echo h($p['full_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Prescriber Name</label>
            <input type="text" name="prescriber_name" placeholder="Dr. ...">
        </div>
        <div class="form-group">
            <label>Prescription Date *</label>
            <input type="date" name="prescription_date" required value="<?php echo date('Y-m-d'); ?>">
        </div>

        <h3>Medicine Items</h3>
        <div id="itemsWrap" style="max-width:100%;">
            <!-- item rows injected here -->
        </div>
        <button type="button" class="btn btn-sm btn-secondary" onclick="addItemRow()">+ Add Medicine</button>

        <div class="form-group" style="margin-top:18px;">
            <label>Notes</label>
            <textarea name="notes" rows="2"></textarea>
        </div>

        <div class="actions" style="margin-top:10px;">
            <button type="submit" class="btn">Save Prescription</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
const medicines = <?php echo json_encode($medicines_arr); ?>;
let rowCount = 0;

function addItemRow() {
    rowCount++;
    const wrap = document.getElementById('itemsWrap');
    const row = document.createElement('div');
    row.style.cssText = 'display:flex; gap:8px; margin-bottom:10px; align-items:flex-end; max-width:700px;';

    let options = '<option value="">-- Medicine --</option>';
    medicines.forEach(m => {
        options += `<option value="${m.medicine_id}">${m.name}</option>`;
    });

    row.innerHTML = `
        <div style="flex:2;">
            <label>Medicine</label>
            <select name="item_medicine_id[]" required>${options}</select>
        </div>
        <div style="flex:2;">
            <label>Dosage Instructions</label>
            <input type="text" name="item_dosage[]" placeholder="e.g. 1 tablet twice daily for 5 days" required>
        </div>
        <div style="flex:1;">
            <label>Qty</label>
            <input type="number" name="item_quantity[]" min="1" required>
        </div>
        <button type="button" class="btn btn-sm btn-danger" onclick="this.parentElement.remove()">Remove</button>
    `;
    wrap.appendChild(row);
}

// Start with one row
addItemRow();
</script>

<?php include '../includes/footer.php'; ?>
