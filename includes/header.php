<?php if (!isset($_SESSION)) { session_start(); } ?>
<?php require_once __DIR__ . '/icons.php'; ?>
<?php
// Work out which nav section is active, independent of subfolder depth.
$__path = trim(str_replace(BASE_URL, '', $_SERVER['SCRIPT_NAME']), '/');
$__segments = explode('/', $__path);
$__section = $__segments[0] ?? '';

$__nav = [
    ['match' => 'dashboard.php',   'href' => '/dashboard.php',          'label' => 'Dashboard',     'icon' => 'grid'],
    ['match' => 'patients',        'href' => '/patients/list.php',      'label' => 'Patients',      'icon' => 'users'],
    ['match' => 'medicines',       'href' => '/medicines/list.php',     'label' => 'Medicines',     'icon' => 'capsule'],
    ['match' => 'prescriptions',   'href' => '/prescriptions/list.php', 'label' => 'Prescriptions', 'icon' => 'clipboard'],
    ['match' => 'dispensing',      'href' => '/dispensing/list.php',    'label' => 'Dispensing',    'icon' => 'package'],
    ['match' => 'inventory',       'href' => '/inventory/list.php',     'label' => 'Inventory',     'icon' => 'archive'],
    ['match' => 'reports',         'href' => '/reports/summary.php',    'label' => 'Reports',       'icon' => 'bar-chart'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? h($page_title) . ' - PPMS' : 'PPMS'; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar-left">
        <?php if (isset($_SESSION['user_id'])): ?>
        <button class="hamburger-btn" id="hamburgerBtn" aria-label="Toggle menu"><?php echo ppms_icon('menu'); ?></button>
        <?php endif; ?>
        <div class="brand">
            <span class="brand-mark"><?php echo ppms_icon('mortar'); ?></span>
            <span class="brand-text">PPMS<span>Pharmacy Prescription Management System</span></span>
        </div>
    </div>
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="user-info">
        <div class="user-chip">
            <span class="user-avatar"><?php echo h(strtoupper(substr($_SESSION['full_name'], 0, 1))); ?></span>
            <span class="user-meta">
                <span class="user-name"><?php echo h($_SESSION['full_name']); ?></span>
                <span class="user-role"><?php echo h(str_replace('_', ' ', $_SESSION['role'])); ?></span>
            </span>
        </div>
        <a href="<?php echo BASE_URL; ?>/users/reset_password.php?id=<?php echo $_SESSION['user_id']; ?>" class="icon-btn" title="Change password" aria-label="Change password">
            <?php echo ppms_icon('lock'); ?>
        </a>
        <a href="<?php echo BASE_URL; ?>/logout.php" class="icon-btn danger" title="Log out" aria-label="Log out">
            <?php echo ppms_icon('log-out'); ?>
        </a>
    </div>
    <?php endif; ?>
</header>
<div class="layout">
    <?php if (isset($_SESSION['user_id'])): ?>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <nav class="sidebar" id="sidebar">
        <?php foreach ($__nav as $item): ?>
            <?php $active = ($__section === $item['match']); ?>
            <a href="<?php echo BASE_URL . $item['href']; ?>" class="<?php echo $active ? 'active' : ''; ?>" <?php echo $active ? 'aria-current="page"' : ''; ?>>
                <?php echo ppms_icon($item['icon']); ?>
                <span><?php echo h($item['label']); ?></span>
            </a>
        <?php endforeach; ?>

        <?php if (in_array($_SESSION['role'], ['admin', 'super_admin'], true)): ?>
        <div class="sidebar-section-label">Administration</div>
        <a href="<?php echo BASE_URL; ?>/users/list.php" class="<?php echo $__section === 'users' ? 'active' : ''; ?>" <?php echo $__section === 'users' ? 'aria-current="page"' : ''; ?>>
            <?php echo ppms_icon('user-check'); ?>
            <span>User Management</span>
        </a>
        <?php endif; ?>
        <?php if ($_SESSION['role'] === 'super_admin'): ?>
        <a href="<?php echo BASE_URL; ?>/audit/log.php" class="<?php echo $__section === 'audit' ? 'active' : ''; ?>" <?php echo $__section === 'audit' ? 'aria-current="page"' : ''; ?>>
            <?php echo ppms_icon('shield'); ?>
            <span>Audit Log</span>
        </a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
    <main class="content">
