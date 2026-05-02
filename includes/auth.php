<?php
// ============================================================
// includes/auth.php - Authentication & Session Management
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/index.php?msg=Please+login+first');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role_name'] !== $role) {
        header('Location: ' . BASE_URL . '/dashboard.php?err=Access+Denied');
        exit;
    }
}

function requireRoles(array $roles) {
    requireLogin();
    if (!in_array($_SESSION['role_name'], $roles)) {
        header('Location: ' . BASE_URL . '/dashboard.php?err=Access+Denied');
        exit;
    }
}

function currentUser() {
    return [
        'user_id'   => $_SESSION['user_id']   ?? null,
        'full_name' => $_SESSION['full_name']  ?? '',
        'email'     => $_SESSION['email']      ?? '',
        'role_name' => $_SESSION['role_name']  ?? '',
        'role_id'   => $_SESSION['role_id']    ?? null,
    ];
}

function isSupervisor() { return ($_SESSION['role_name'] ?? '') === 'Supervisor'; }
function isStaff()      { return ($_SESSION['role_name'] ?? '') === 'Staff'; }
function isComplainant(){ return ($_SESSION['role_name'] ?? '') === 'Complainant'; }
?>
