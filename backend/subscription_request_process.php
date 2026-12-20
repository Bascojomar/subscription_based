<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

if (!isTeacher() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    exit('Unauthorized access.');
}

function back($type, $message)
{
    $_SESSION[$type] = $message;
    header('Location: ../frontend/subscriptions.php');
    exit;
}

if (
    empty($_POST['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])
) {
    back('error', 'Invalid request. Please try again.');
}

$teacher = currentUser();
$teacherId = (int)$teacher['id'];
$planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
$reference = trim($_POST['gcash_reference_number'] ?? '');

if (!$planId || $reference === '' || strlen($reference) > 100) {
    back('error', 'Please provide a valid plan and GCash reference number.');
}

if (
    !isset($_FILES['payment_proof']) ||
    $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK
) {
    back('error', 'Please upload your GCash payment screenshot.');
}

$file = $_FILES['payment_proof'];

if ($file['size'] > 5 * 1024 * 1024) {
    back('error', 'Payment screenshot must not exceed 5 MB.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp'
];

if (!isset($allowed[$mime]) || getimagesize($file['tmp_name']) === false) {
    back('error', 'Invalid image. Please upload JPG, PNG, or WEBP only.');
}

try {
    // Check active plan
    $stmt = $pdo->prepare("
        SELECT id, price, duration_days
        FROM subscription_plans
        WHERE id = :id AND status = 'active'
        LIMIT 1
    ");
    $stmt->execute(['id' => $planId]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$plan || (int)$plan['duration_days'] <= 0) {
        back('error', 'The selected subscription plan is unavailable.');
    }

    // Prevent duplicate pending or active subscriptions
    $stmt = $pdo->prepare("
        SELECT id
        FROM teacher_subscriptions
        WHERE teacher_id = :teacher_id
          AND (
              status = 'pending'
              OR (
                  status = 'active'
                  AND (end_date IS NULL OR end_date >= NOW())
              )
          )
        LIMIT 1
    ");
    $stmt->execute(['teacher_id' => $teacherId]);

    if ($stmt->fetch()) {
        back('error', 'You already have a pending or active subscription.');
    }

    $uploadDir = __DIR__ . '/../uploads/payment_proofs/';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Upload directory could not be created.');
    }

    $filename = bin2hex(random_bytes(24)) . '.' . $allowed[$mime];
    $destination = $uploadDir . $filename;
    $relativePath = 'uploads/payment_proofs/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Payment screenshot upload failed.');
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO teacher_subscriptions (
                teacher_id,
                plan_id,
                start_date,
                status,
                payment_status,
                gcash_reference_number,
                payment_proof_path,
                submitted_at
            ) VALUES (
                :teacher_id,
                :plan_id,
                NULL,
                'pending',
                'unpaid',
                :reference,
                :proof,
                NOW()
            )
        ");

        $stmt->execute([
            'teacher_id' => $teacherId,
            'plan_id' => $planId,
            'reference' => $reference,
            'proof' => $relativePath
        ]);
    } catch (Throwable $e) {
        if (is_file($destination)) {
            unlink($destination);
        }
        throw $e;
    }

    back('success', 'Payment details submitted. Please wait for admin verification.');

} catch (Throwable $e) {
    error_log('Subscription request error: ' . $e->getMessage());
    back('error', 'Unable to submit your subscription request. Please try again.');
}