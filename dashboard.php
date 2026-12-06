<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';
require_once 'includes/icons.php';
require_login();

$page_title = 'Dashboard';

// --- Stats ---
$patient_count = $conn->query("SELECT COUNT(*) AS c FROM patients")->fetch_assoc()['c'];
$pending_rx    = $conn->query("SELECT COUNT(*) AS c FROM prescriptions WHERE status='pending'")->fetch_assoc()['c'];
$med_count     = $conn->query("SELECT COUNT(*) AS c FROM medicines")->fetch_assoc()['c'];
$low_stock     = $conn->query("SELECT COUNT(*) AS c FROM inventory WHERE quantity_on_hand <= low_stock_threshold")->fetch_assoc()['c'];

// --- Low stock / expiry alerts ---
$alerts = $conn->query("
    SELECT m.name, i.quantity_on_hand, i.low_stock_threshold, i.expiry_date
    FROM inventory i
    JOIN medicines m ON m.medicine_id = i.medicine_id
    WHERE i.quantity_on_hand <= i.low_stock_threshold
       OR (i.expiry_date IS NOT NULL AND i.expiry_date <= DATE_ADD(CURDATE(), INTERVAL 60 DAY))
    ORDER BY i.quantity_on_hand ASC
    LIMIT 10
");

include 'includes/header.php';
?>

<div class="page-head">
    <div class="eyebrow">Overview</div>
    <h1>Dashboard</h1>
    <p>A quick look at patients, prescriptions and stock right now.</p>
</div>

<?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
    <div class="alert alert-error"><?php echo ppms_icon('alert-circle'); ?><span>You are not authorized to view that page.</span></div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card-top">
            <span class="stat-icon tone-blue"><?php echo ppms_icon('users'); ?></span>
        </div>
        <div>
            <div class="num"><?php echo (int)$patient_count; ?></div>
            <div class="label">Registered Patients</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top">
            <span class="stat-icon tone-warn"><?php echo ppms_icon('clock'); ?></span>
        </div>
        <div>
            <div class="num"><?php echo (int)$pending_rx; ?></div>
            <div class="label">Pending Prescriptions</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top">
            <span class="stat-icon tone-teal"><?php echo ppms_icon('capsule'); ?></span>
        </div>
        <div>
            <div class="num"><?php echo (int)$med_count; ?></div>
            <div class="label">Medicines in Catalogue</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-top">
            <span class="stat-icon tone-mint" style="background: var(--danger-bg); color: var(--danger);"><?php echo ppms_icon('alert-triangle'); ?></span>
        </div>
        <div>
            <div class="num"><?php echo (int)$low_stock; ?></div>
            <div class="label">Low-Stock Alerts</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="section-head">
        <h2>Inventory Alerts</h2>
    </div>
    <?php if ($alerts->num_rows === 0): ?>
        <div class="empty-state">
            <?php echo ppms_icon('check-circle'); ?>
            <p>No low-stock or expiry alerts at this time.</p>
        </div>
    <?php else: ?>
    <div class="table-wrap">
    <table>
        <tr><th>Medicine</th><th>Quantity</th><th>Threshold</th><th>Expiry Date</th></tr>
        <?php while ($row = $alerts->fetch_assoc()):
            $is_low = $row['quantity_on_hand'] <= $row['low_stock_threshold'];
        ?>
        <tr>
            <td>
                <span class="alert-row">
                    <span class="swatch <?php echo $is_low ? 'low' : 'soon'; ?>"></span>
                    <?php echo h($row['name']); ?>
                </span>
            </td>
            <td><?php echo h($row['quantity_on_hand']); ?></td>
            <td><?php echo h($row['low_stock_threshold']); ?></td>
            <td><?php echo h($row['expiry_date'] ?? '—'); ?></td>
        </tr>
        <?php endwhile; ?>
    </table>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
