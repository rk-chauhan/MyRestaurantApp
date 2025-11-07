<?php
session_start();

// Redirect or return JSON error if not logged in
function requireLogin() {
    if (!isset($_SESSION['user'])) {
        if (php_sapi_name() === 'cli') {
            echo json_encode(['error' => 'Unauthorized']);
        } else {
            header('Location: ../public/index.html');
        }
        exit;
    }
}

// Require a specific role
function requireRole($role) {
    requireLogin();
    if ($_SESSION['user']['role'] !== $role) {
        if (php_sapi_name() === 'cli') {
            echo json_encode(['error' => 'Forbidden']);
        } else {
            header('Location: ../public/index.html');
        }
        exit;
    }
}
?>
