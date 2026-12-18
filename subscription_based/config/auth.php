
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /subscrption-based/");
        exit;
    }
}

// Check user role
function requireRole($role) {
    requireLogin();

    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        exit("403 - Unauthorized Access");
    }
}

// Get current user
function currentUser() {
    if (!isLoggedIn()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['full_name'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role']
    ];
}

// Check admin
function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

// Check teacher
function isTeacher() {
    return isLoggedIn() && $_SESSION['role'] === 'teacher';
}
