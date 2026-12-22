<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('teacher');

function reward_student_redirect(string $type, string $message): void {
    $_SESSION['reward_flash'] = ['type' => $type, 'message' => $message];
    header('Location: ../frontend/rewards.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/rewards.php');
    exit;
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    reward_student_redirect('danger', 'Invalid request token. Please try again.');
}

$teacherId = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';

try {
    if ($action === 'add' || $action === 'edit') {
        $studentName = trim($_POST['student_name'] ?? '');
        $className = trim($_POST['class_name'] ?? '');
        if ($studentName === '' || mb_strlen($studentName) > 150 || mb_strlen($className) > 100) {
            reward_student_redirect('danger', 'Please provide a valid student name and class name.');
        }

        if ($action === 'add') {
            $stmt = $pdo->prepare("INSERT INTO reward_students (teacher_id, student_name, class_name, status) VALUES (?, ?, ?, 'active')");
            $stmt->execute([$teacherId, $studentName, $className !== '' ? $className : null]);
            reward_student_redirect('success', 'Student added successfully.');
        }

        $studentId = (int)($_POST['student_id'] ?? 0);
        $stmt = $pdo->prepare('UPDATE reward_students SET student_name = ?, class_name = ? WHERE id = ? AND teacher_id = ?');
        $stmt->execute([$studentName, $className !== '' ? $className : null, $studentId, $teacherId]);
        reward_student_redirect($stmt->rowCount() >= 0 ? 'success' : 'warning', 'Student details updated.');
    }

    if ($action === 'toggle') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE reward_students SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$studentId, $teacherId]);
        reward_student_redirect($stmt->rowCount() ? 'success' : 'warning', $stmt->rowCount() ? 'Student status updated.' : 'Student was not found.');
    }

    reward_student_redirect('danger', 'Unknown student action.');
} catch (PDOException $e) {
    error_log('Reward student save error: ' . $e->getMessage());
    reward_student_redirect('danger', 'Unable to save student. Please try again.');
}
