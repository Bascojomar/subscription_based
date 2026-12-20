<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (!isAdmin()) {
    header('Location: ../frontend/dashboard.php');
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function back($type, $message)
{
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;

    header('Location: ../frontend/subscriptions.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| REQUEST VALIDATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    back('danger', 'Invalid request method.');
}

$sessionToken = $_SESSION['csrf_token'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';

if (
    empty($sessionToken) ||
    empty($submittedToken) ||
    !hash_equals($sessionToken, $submittedToken)
) {
    back('danger', 'Invalid security token. Please try again.');
}

$subscriptionId = filter_var(
    $_POST['subscription_id'] ?? null,
    FILTER_VALIDATE_INT
);

$action = $_POST['action'] ?? '';

$allowedActions = ['mark_paid', 'approve', 'reject'];

if (!$subscriptionId || !in_array($action, $allowedActions, true)) {
    back('danger', 'Invalid subscription request.');
}

/*
|--------------------------------------------------------------------------
| PROCESS SUBSCRIPTION
|--------------------------------------------------------------------------
*/

try {

    $pdo->beginTransaction();

    /*
     * Lock the subscription record to prevent simultaneous processing.
     */

    $stmt = $pdo->prepare("
        SELECT
            ts.id,
            ts.teacher_id,
            ts.plan_id,
            ts.status,
            ts.payment_status,
            ts.gcash_reference_number,
            ts.payment_proof_path,
            sp.plan_name,
            sp.duration_days
        FROM teacher_subscriptions ts
        INNER JOIN subscription_plans sp
            ON sp.id = ts.plan_id
        WHERE ts.id = :subscription_id
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute([
        'subscription_id' => $subscriptionId
    ]);

    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$subscription) {
        throw new RuntimeException('Subscription record not found.');
    }

    if ($subscription['status'] !== 'pending') {
        throw new RuntimeException(
            'This subscription request has already been processed.'
        );
    }

    $adminId = (int)currentUser()['id'];

    /*
    |--------------------------------------------------------------------------
    | ACTION: VERIFY PAYMENT
    |--------------------------------------------------------------------------
    */

    if ($action === 'mark_paid') {

        if ($subscription['payment_status'] === 'paid') {
            throw new RuntimeException('Payment is already verified.');
        }

        if (
            empty($subscription['gcash_reference_number']) ||
            empty($subscription['payment_proof_path'])
        ) {
            throw new RuntimeException(
                'Missing GCash reference number or payment screenshot.'
            );
        }

        $stmt = $pdo->prepare("
        UPDATE teacher_subscriptions
        SET payment_status = 'paid',
            updated_at = NOW()
        WHERE id = :subscription_id
        AND status = 'pending'
        AND payment_status != 'paid'
    ");

    $stmt->execute([
        'subscription_id' => $subscriptionId
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException(
            'Unable to verify this payment. Please refresh and try again.'
        );
    }

    $pdo->commit();

    back(
        'success',
        'Payment successfully verified. You can now approve the subscription.'
    );
    }

    /*
    |--------------------------------------------------------------------------
    | ACTION: APPROVE SUBSCRIPTION
    |--------------------------------------------------------------------------
    */

    if ($action === 'approve') {

        if ($subscription['payment_status'] !== 'paid') {
            throw new RuntimeException(
                'Please verify the GCash payment before approving.'
            );
        }

        $durationDays = (int)$subscription['duration_days'];

        if ($durationDays <= 0) {
            throw new RuntimeException(
                'Invalid subscription duration. Please check the subscription plan.'
            );
        }

        $startDate = new DateTimeImmutable('now');
        $endDate = $startDate->modify('+' . $durationDays . ' days');

        $stmt = $pdo->prepare("
            UPDATE teacher_subscriptions
            SET
                status = 'active',
                start_date = :start_date,
                end_date = :end_date,
                approved_by = :approved_by,
                approved_at = NOW(),
                updated_at = NOW()
            WHERE id = :subscription_id
              AND status = 'pending'
              AND payment_status = 'paid'
        ");

        $stmt->execute([
            'start_date' => $startDate->format('Y-m-d H:i:s'),
            'end_date' => $endDate->format('Y-m-d H:i:s'),
            'approved_by' => $adminId,
            'subscription_id' => $subscriptionId
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Unable to activate this subscription.'
            );
        }

        $pdo->commit();

        back(
            'success',
            'Subscription approved successfully. Teacher access is now active.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACTION: REJECT SUBSCRIPTION
    |--------------------------------------------------------------------------
    */

    if ($action === 'reject') {

        $stmt = $pdo->prepare("
            UPDATE teacher_subscriptions
            SET
                status = 'cancelled',
                approved_by = :approved_by,
                approved_at = NOW(),
                updated_at = NOW()
            WHERE id = :subscription_id
              AND status = 'pending'
        ");

        $stmt->execute([
            'approved_by' => $adminId,
            'subscription_id' => $subscriptionId
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Unable to reject this subscription.'
            );
        }

        $pdo->commit();

        back(
            'success',
            'Subscription request has been rejected.'
        );
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'Subscription approval error: ' . $e->getMessage()
    );

    back(
        'danger',
        'Unable to process the subscription. Please try again or check the system logs.'
    );
}