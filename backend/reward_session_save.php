<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('teacher');

function reward_session_redirect(string $type, string $message): void {
    $_SESSION['reward_flash'] = ['type' => $type, 'message' => $message];
    header('Location: ../frontend/rewards.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/rewards.php');
    exit;
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    reward_session_redirect('danger', 'Invalid request token. Please try again.');
}

$title = trim($_POST['session_title'] ?? '');
$className = trim($_POST['class_name'] ?? '');
if ($title === '' || mb_strlen($title) > 150 || mb_strlen($className) > 100) {
    reward_session_redirect('danger', 'Please enter a valid session title and class name.');
}

try {
    $stmt = $pdo->prepare('INSERT INTO reward_sessions (teacher_id, session_title, class_name) VALUES (?, ?, ?)');
    $stmt->execute([(int)$_SESSION['user_id'], $title, $className !== '' ? $className : null]);
    $sessionId = (int)$pdo->lastInsertId();
    $_SESSION['reward_flash'] = ['type' => 'success', 'message' => 'Reward session created successfully.'];
    header('Location: ../frontend/rewards.php?session_id=' . $sessionId);
    exit;
} catch (PDOException $e) {
    error_log('Reward session save error: ' . $e->getMessage());
    reward_session_redirect('danger', 'Unable to create reward session. Please try again.');
}
