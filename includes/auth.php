<?php
require_once __DIR__ . '/session.php';
init_session();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

function requireRole($allowed_roles) {
    requireLogin();
    $user_role = getUserRole();
    if (!in_array($user_role, (array)$allowed_roles)) {
        header("Location: unauthorized.php");
        exit;
    }
}
?>
