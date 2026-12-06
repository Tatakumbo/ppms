<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Edit Patient';
$error = '';

$id = intval($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM patients WHERE patient_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$patient = $stmt->get_result()->fetch_assoc();

if (!$patient) {
    header("Location: list.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $dob       = $_POST['date_of_birth'] ?? null;
    $gender    = $_POST['gender'] ?? null;
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');
    $allergies = trim($_POST['allergies_notes'] ?? '');

    if ($full_name === '') {
        $error = "Full name is required.";
    } else {
        $dob_val = $dob !== '' ? $dob : null;
        $upd = $conn->prepare("UPDATE patients SET full_name=?, date_of_birth=?, gender=?, phone=?, address=?, allergies_notes=? WHERE patient_id=?");
        $upd->bind_param("ssssssi", $full_name, $dob_val, $gender, $phone, $address, $allergies, $id);

        if ($upd->execute()) {
            log_action($conn, $_SESSION['user_id'], 'patient_updated', "Patient ID: $id");
            header("Location: view.php?id=$id&success=1");
            exit();
        } else {
            $error = "Could not update patient.";
        }
        $upd->close();
    }
    // refresh local values for redisplay on error
    $patient = array_merge($patient, $_POST);
}

include '../includes/header.php';
?>

<h1>Edit Patient</h1>

<div class="card">
    <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name" required value="<?php echo h($patient['full_name']); ?>">
        </div>
        <div class="form-group">
            <label>Date of Birth</label>
            <input type="date" name="date_of_birth" value="<?php echo h($patient['date_of_birth']); ?>">
        </div>
        <div class="form-group">
            <label>Gender</label>
            <select name="gender">
                <option value="">-- Select --</option>
                <?php foreach (['male','female','other'] as $g): ?>
                <option value="<?php echo $g; ?>" <?php echo $patient['gender'] === $g ? 'selected' : ''; ?>><?php echo ucfirst($g); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?php echo h($patient['phone']); ?>">
        </div>
        <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" value="<?php echo h($patient['address']); ?>">
        </div>
        <div class="form-group">
            <label>Allergies / Notes</label>
            <textarea name="allergies_notes" rows="3"><?php echo h($patient['allergies_notes']); ?></textarea>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Update Patient</button>
            <a href="view.php?id=<?php echo $id; ?>" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
