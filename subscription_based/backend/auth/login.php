<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: /subscription_based/");
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    header("Location: /subscription_based/?error=empty");
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, full_name, email, password, role, status
    FROM users
    WHERE email = ?
    LIMIT 1
");

$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    header("Location: /subscription_based/?error=invalid");
    exit;
}

if ($user['status'] !== 'active') {
    header("Location: /subscription_based/?error=inactive");
    exit;
}

session_regenerate_id(true);

$_SESSION['user_id'] = $user['id'];
$_SESSION['full_name'] = $user['full_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $user['role'];

header("Location: /subscription_based/frontend/dashboard.php");
exit;