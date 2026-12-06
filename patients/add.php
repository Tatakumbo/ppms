<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_login();

$page_title = 'Register Patient';
$error = '';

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
        $stmt = $conn->prepare("INSERT INTO patients (full_name, date_of_birth, gender, phone, address, allergies_notes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $dob_val = $dob !== '' ? $dob : null;
        $stmt->bind_param("ssssssi", $full_name, $dob_val, $gender, $phone, $address, $allergies, $_SESSION['user_id']);

        if ($stmt->execute()) {
            log_action($conn, $_SESSION['user_id'], 'patient_registered', "Patient: $full_name");
            header("Location: list.php?success=1");
            exit();
        } else {
            $error = "Could not save patient. Please try again.";
        }
        $stmt->close();
    }
}

include '../includes/header.php';
?>

<h1>Register Patient</h1>

<div class="card">
    <?php if ($error): ?><div class="alert alert-error"><?php echo h($error); ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name" required value="<?php echo h($_POST['full_name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Date of Birth</label>
            <input type="date" name="date_of_birth" value="<?php echo h($_POST['date_of_birth'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Gender</label>
            <select name="gender">
                <option value="">-- Select --</option>
                <option value="male">Male</option>
                <option value="female">Female</option>
                <option value="other">Other</option>
            </select>
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?php echo h($_POST['phone'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" value="<?php echo h($_POST['address'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label>Allergies / Notes</label>
            <textarea name="allergies_notes" rows="3"><?php echo h($_POST['allergies_notes'] ?? ''); ?></textarea>
        </div>
        <div class="actions">
            <button type="submit" class="btn">Save Patient</button>
            <a href="list.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
