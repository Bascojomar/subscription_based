<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('teacher');

function reward_give_redirect(string $type, string $message, int $sessionId = 0): void {
    $_SESSION['reward_flash'] = ['type' => $type, 'message' => $message];
    $url = '../frontend/rewards.php' . ($sessionId > 0 ? '?session_id=' . $sessionId : '');
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/rewards.php');
    exit;
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    reward_give_redirect('danger', 'Invalid request token. Please try again.');
}

$teacherId = (int)$_SESSION['user_id'];
$sessionId = (int)($_POST['session_id'] ?? 0);
$studentId = (int)($_POST['student_id'] ?? 0);
$assetId = (int)($_POST['reward_asset_id'] ?? 0);
$message = trim($_POST['message'] ?? '');
if (mb_strlen($message) > 255) {
    reward_give_redirect('danger', 'Reward message must not exceed 255 characters.', $sessionId);
}

try {
    // Verify the session belongs to this teacher.
    $sessionStmt = $pdo->prepare('SELECT id FROM reward_sessions WHERE id = ? AND teacher_id = ? LIMIT 1');
    $sessionStmt->execute([$sessionId, $teacherId]);
    if (!$sessionStmt->fetchColumn()) {
        reward_give_redirect('danger', 'Invalid reward session.', $sessionId);
    }

    // Verify the student belongs to this teacher and is active.
    $studentStmt = $pdo->prepare("SELECT id, student_name FROM reward_students WHERE id = ? AND teacher_id = ? AND status = 'active' LIMIT 1");
    $studentStmt->execute([$studentId, $teacherId]);
    $student = $studentStmt->fetch();
    if (!$student) {
        reward_give_redirect('danger', 'Please select one of your active students.', $sessionId);
    }

    // Only active assets can be given.
    $assetStmt = $pdo->prepare("SELECT id FROM reward_assets WHERE id = ? AND status = 'active' LIMIT 1");
    $assetStmt->execute([$assetId]);
    if (!$assetStmt->fetchColumn()) {
        reward_give_redirect('danger', 'This reward is unavailable. Please select another reward.', $sessionId);
    }

    $insert = $pdo->prepare(
        'INSERT INTO reward_events (session_id, student_id, reward_asset_id, student_name, message, displayed_at)
         VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $insert->execute([$sessionId, $studentId, $assetId, $student['student_name'], $message !== '' ? $message : null]);

    reward_give_redirect('success', 'Reward successfully given to ' . $student['student_name'] . '!', $sessionId);
} catch (PDOException $e) {
    error_log('Give reward error: ' . $e->getMessage());
    reward_give_redirect('danger', 'Unable to give this reward. Please check the database structure and try again.', $sessionId);
}
