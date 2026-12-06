<?php
session_start();

// Auto-detect the base URL path so links work whether the app sits at
// the domain root (http://site.com/) or in a subfolder (http://localhost/ppms/)
if (!defined('BASE_URL')) {
    $doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $app_root = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/'); // parent of includes/
    $base_url = '';
    if ($doc_root !== '' && strpos($app_root, $doc_root) === 0) {
        $base_url = substr($app_root, strlen($doc_root));
    }
    define('BASE_URL', $base_url); // e.g. "/ppms" or "" if at domain root
}

// Redirect to login if not authenticated
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . BASE_URL . "/login.php");
        exit();
    }
}

// Restrict a page to one role, or an array of allowed roles
function require_role($roles) {
    require_login();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($_SESSION['role'], $allowed, true)) {
        header("Location: " . BASE_URL . "/dashboard.php?error=unauthorized");
        exit();
    }
}

// Shortcut: admin or super_admin (general admin-level pages)
function require_admin_level() {
    require_role(['admin', 'super_admin']);
}

// Shortcut: super_admin only (managing other admins, audit log)
function require_super_admin() {
    require_role('super_admin');
}

function is_super_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
}

// Record an action in the audit_log table
function log_action($conn, $user_id, $action, $details = '') {
    $stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $action, $details);
    $stmt->execute();
    $stmt->close();
}

// Basic input sanitizer for display
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
