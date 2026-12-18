
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit('Unauthorized access.');
}

function back($type, $message) {
    $_SESSION[$type] = $message;
    header('Location: ../frontend/subscriptions.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    back('error', 'Invalid request method.');
}

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    back('error', 'Invalid security token.');
}

$id = filter_input(INPUT_POST, 'subscription_id', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$id || !in_array($action, ['mark_paid', 'approve', 'reject'], true)) {
    back('error', 'Invalid subscription request.');
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT ts.*, sp.duration_days
        FROM teacher_subscriptions ts
        INNER JOIN subscription_plans sp ON sp.id = ts.plan_id
        WHERE ts.id = ?
        FOR UPDATE
    ");

    $stmt->execute([$id]);
    $sub = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sub) {
        throw new Exception('Subscription not found.');
    }

    if ($sub['status'] !== 'pending') {
        throw new Exception('This request has already been processed.');
    }

    if ($action === 'mark_paid') {

        if ($sub['payment_status'] !== 'unpaid') {
            throw new Exception('Payment is not in unpaid status.');
        }

        $stmt = $pdo->prepare("
            UPDATE teacher_subscriptions
            SET payment_status = 'paid'
            WHERE id = ?
            AND status = 'pending'
            AND payment_status = 'unpaid'
        ");

        $stmt->execute([$id]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Unable to update payment.');
        }

    } elseif ($action === 'approve') {

        if ($sub['payment_status'] !== 'paid') {
            throw new Exception('Verify payment before approving.');
        }

        $duration = (int)$sub['duration_days'];

        if ($duration <= 0) {
            throw new Exception('Invalid plan duration.');
        }

        $start = new DateTimeImmutable();
        $end = $start->modify("+{$duration} days");

        $stmt = $pdo->prepare("
            UPDATE teacher_subscriptions
            SET
                status = 'active',
                start_date = ?,
                end_date = ?,
                approved_by = ?,
                approved_at = NOW()
            WHERE id = ?
            AND status = 'pending'
        ");

        $stmt->execute([
            $start->format('Y-m-d H:i:s'),
            $end->format('Y-m-d H:i:s'),
            (int)currentUser()['id'],
            $id
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Unable to approve subscription.');
        }

    } else {

        $stmt = $pdo->prepare("
            UPDATE teacher_subscriptions
            SET
                status = 'cancelled',
                approved_by = ?,
                approved_at = NOW()
            WHERE id = ?
            AND status = 'pending'
        ");

        $stmt->execute([
            (int)currentUser()['id'],
            $id
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Unable to reject subscription.');
        }
    }

    $pdo->commit();

    $messages = [
        'mark_paid' => 'Payment successfully verified.',
        'approve' => 'Subscription successfully approved.',
        'reject' => 'Subscription request rejected.'
    ];

    back('success', $messages[$action]);

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Subscription process: ' . $e->getMessage());

    back('error', $e->getMessage());
}
