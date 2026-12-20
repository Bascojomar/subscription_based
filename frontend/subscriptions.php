
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

$user = currentUser();
$isAdmin = isAdmin();
$isTeacher = isTeacher();

if (!$isAdmin && !$isTeacher) {
    http_response_code(403);
    exit('Unauthorized access.');
}

$pageTitle = $isAdmin ? 'Subscription Management' : 'My Subscription';
$currentPage = 'subscriptions';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/*
|--------------------------------------------------------------------------
| MASK GCASH ACCOUNT NAME
|--------------------------------------------------------------------------
| Example: Juan Dela Cruz => J*** D*** C***
*/

function maskGcashName($name)
{
    $name = trim((string)$name);

    if ($name === '') {
        return 'Not configured';
    }

    $words = preg_split('/\s+/u', $name);
    $masked = [];

    foreach ($words as $word) {
        if ($word === '') {
            continue;
        }

        if (function_exists('mb_substr') && function_exists('mb_strlen')) {
            $firstLetter = mb_substr($word, 0, 1, 'UTF-8');
        } else {
            preg_match('/^./us', $word, $matches);
            $firstLetter = $matches[0] ?? '*';
        }

        $masked[] = $firstLetter . '***';
    }

    return implode(' ', $masked);
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

$dashboardError = '';

$stats = [
    'total' => 0,
    'pending' => 0,
    'active' => 0,
    'expired' => 0
];

$subscriptions = [];
$plans = [];
$teacherSubscriptions = [];
$teacherLatestSubscription = null;
$hasActiveSubscription = false;

$teacherId = (int)($user['id'] ?? 0);

/*
|--------------------------------------------------------------------------
| TEACHER PAYMENT SUBMISSION
|--------------------------------------------------------------------------
*/

if (
    $isTeacher &&
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    ($_POST['action'] ?? '') === 'request_subscription'
) {

    $uploadPath = null;

    try {

        if (
            !hash_equals(
                $_SESSION['csrf_token'],
                $_POST['csrf_token'] ?? ''
            )
        ) {
            throw new Exception('Invalid request. Please refresh the page.');
        }

        $planId = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
        $reference = trim($_POST['gcash_reference_number'] ?? '');

        if (!$planId || $teacherId <= 0) {
            throw new Exception('Please select a valid subscription plan.');
        }

        if ($reference === '' || strlen($reference) > 100) {
            throw new Exception('Please enter a valid GCash reference number.');
        }

        if (
            empty($_FILES['payment_screenshot']) ||
            $_FILES['payment_screenshot']['error'] !== UPLOAD_ERR_OK
        ) {
            throw new Exception('Please upload your GCash payment screenshot.');
        }

        $file = $_FILES['payment_screenshot'];

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('Screenshot must not exceed 5MB.');
        }

        $imageInfo = getimagesize($file['tmp_name']);

        if ($imageInfo === false) {
            throw new Exception('Uploaded file must be a valid image.');
        }

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        $mime = $imageInfo['mime'] ?? '';

        if (!isset($allowedTypes[$mime])) {
            throw new Exception('Only JPG, PNG, and WEBP images are allowed.');
        }

        $check = $pdo->prepare("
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

        $check->execute(['teacher_id' => $teacherId]);

        if ($check->fetch()) {
            throw new Exception(
                'You already have a pending request or active subscription.'
            );
        }

        $planCheck = $pdo->prepare("
            SELECT id
            FROM subscription_plans
            WHERE id = :plan_id
            AND status = 'active'
            LIMIT 1
        ");

        $planCheck->execute(['plan_id' => $planId]);

        if (!$planCheck->fetch()) {
            throw new Exception('The selected subscription plan is unavailable.');
        }

        $directory = __DIR__ . '/../upload/subscription_payments/';

        if (!is_dir($directory)) {
            if (!mkdir($directory, 0755, true)) {
                throw new Exception('Unable to create payment upload directory.');
            }
        }

        $fileName = bin2hex(random_bytes(16))
            . '.'
            . $allowedTypes[$mime];

        $destination = $directory . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new Exception('Unable to upload payment screenshot.');
        }

        $uploadPath = 'upload/subscription_payments/' . $fileName;

        $insert = $pdo->prepare("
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

        $insert->execute([
            'teacher_id' => $teacherId,
            'plan_id' => $planId,
            'reference' => $reference,
            'proof' => $uploadPath
        ]);

        $_SESSION['success'] =
            'Subscription request submitted successfully. Please wait for Admin verification.';

    } catch (Throwable $ex) {

        if ($uploadPath) {
            $fullPath = __DIR__ . '/../' . $uploadPath;

            if (is_file($fullPath)) {
                unlink($fullPath);
            }
        }

        error_log('Subscription request error: ' . $ex->getMessage());

        $_SESSION['error'] = $ex->getMessage();
    }

    header('Location: subscriptions.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| ADMIN DATA
|--------------------------------------------------------------------------
*/

if ($isAdmin) {

    try {

        $stmt = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(status = 'pending') AS pending,
                SUM(
                    status = 'active'
                    AND (end_date IS NULL OR end_date >= NOW())
                ) AS active,
                SUM(
                    status = 'expired'
                    OR (status = 'active' AND end_date < NOW())
                ) AS expired
            FROM teacher_subscriptions
        ");

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        foreach ($stats as $key => $value) {
            $stats[$key] = (int)($result[$key] ?? 0);
        }

        $stmt = $pdo->query("
            SELECT
                ts.*,
                u.full_name,
                u.email,
                sp.plan_name,
                sp.price,
                sp.duration_days
            FROM teacher_subscriptions ts
            INNER JOIN users u ON u.id = ts.teacher_id
            INNER JOIN subscription_plans sp ON sp.id = ts.plan_id
            ORDER BY
                CASE ts.status
                    WHEN 'pending' THEN 1
                    WHEN 'active' THEN 2
                    WHEN 'expired' THEN 3
                    ELSE 4
                END,
                ts.created_at DESC
        ");

        $subscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $ex) {

        error_log('Admin subscription error: ' . $ex->getMessage());

        $dashboardError = 'Unable to load subscription records. Check your database structure.';
    }
}

/*
|--------------------------------------------------------------------------
| TEACHER DATA
|--------------------------------------------------------------------------
*/

if ($isTeacher) {

    try {

        $stmt = $pdo->prepare("
            SELECT
                ts.*,
                sp.plan_name,
                sp.price,
                sp.duration_days
            FROM teacher_subscriptions ts
            INNER JOIN subscription_plans sp ON sp.id = ts.plan_id
            WHERE ts.teacher_id = :teacher_id
            ORDER BY ts.created_at DESC
        ");

        $stmt->execute(['teacher_id' => $teacherId]);

        $teacherSubscriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($teacherSubscriptions as $item) {

            if (
                $item['status'] === 'active' &&
                (
                    empty($item['end_date']) ||
                    strtotime($item['end_date']) >= time()
                )
            ) {
                $hasActiveSubscription = true;
                $teacherLatestSubscription = $item;
                break;
            }
        }

        if (!$teacherLatestSubscription && !empty($teacherSubscriptions)) {
            $teacherLatestSubscription = $teacherSubscriptions[0];
        }

        $stmt = $pdo->query("
            SELECT
                id,
                plan_name,
                description,
                price,
                billing_interval,
                duration_days
            FROM subscription_plans
            WHERE status = 'active'
            ORDER BY duration_days ASC, price ASC
        ");

        $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $ex) {

        error_log('Teacher subscription error: ' . $ex->getMessage());

        $dashboardError = 'Unable to load subscription information.';
    }
}

/*
|--------------------------------------------------------------------------
| GCASH SETTINGS
|--------------------------------------------------------------------------
*/

$settings = [];

if ($isTeacher) {

    try {

        $stmt = $pdo->query("
            SELECT setting_key, setting_value
            FROM system_settings
            WHERE setting_key IN (
                'gcash_account_name',
                'gcash_number',
                'gcash_instructions'
            )
        ");

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $setting) {
            $settings[$setting['setting_key']] = $setting['setting_value'];
        }

    } catch (PDOException $ex) {
        error_log('GCash settings error: ' . $ex->getMessage());
    }
}

$gcashName = $settings['gcash_account_name'] ?? '';
$gcashMaskedName = maskGcashName($gcashName);

$gcashNumber = $settings['gcash_number'] ?? 'Not configured';

$gcashInstructions = $settings['gcash_instructions']
    ?? 'Please contact the Administrator for payment instructions.';

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<?php if ($isAdmin): ?>

<div class="main-wrapper">
<main class="page-content">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Subscription Management</h3>
            <p class="text-secondary mb-0">
                Manage teacher subscriptions and payment approvals.
            </p>
        </div>

        <div class="text-secondary small mt-3 mt-md-0">
            <i class="bi bi-calendar3 me-1"></i>
            <?= date('F d, Y') ?>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($dashboardError): ?>
        <div class="alert alert-danger"><?= e($dashboardError) ?></div>
    <?php endif; ?>

    <div class="row g-3 mb-4">

        <?php
        $cards = [
            ['Total Requests', 'total', 'people', 'primary'],
            ['Pending', 'pending', 'clock-history', 'warning'],
            ['Active', 'active', 'check-circle', 'success'],
            ['Expired', 'expired', 'calendar-x', 'danger']
        ];
        ?>

        <?php foreach ($cards as $card): ?>

            <div class="col-12 col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-secondary small mb-2">
                                    <?= e($card[0]) ?>
                                </p>
                                <h3 class="fw-bold mb-0">
                                    <?= number_format($stats[$card[1]]) ?>
                                </h3>
                            </div>

                            <div class="rounded-3 bg-<?= $card[3] ?> bg-opacity-10 text-<?= $card[3] ?> p-3">
                                <i class="bi bi-<?= $card[2] ?> fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php endforeach; ?>

    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="fw-bold mb-1">Teacher Subscriptions</h5>
                    <p class="text-secondary small mb-0">
                        Review payment information and process requests.
                    </p>
                </div>

                <span class="badge bg-primary-subtle text-primary px-3 py-2">
                    <?= count($subscriptions) ?> Records
                </span>
            </div>

            <div class="row g-3 mb-4">

                <div class="col-12 col-md-6">
                    <input
                        type="search"
                        id="searchSubscription"
                        class="form-control"
                        placeholder="Search teacher or plan..."
                    >
                </div>

                <div class="col-12 col-md-3">
                    <select id="statusFilter" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="active">Active</option>
                        <option value="expired">Expired</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="col-12 col-md-3">
                    <select id="paymentFilter" class="form-select">
                        <option value="">All Payments</option>
                        <option value="paid">Paid</option>
                        <option value="unpaid">Unpaid</option>
                        <option value="failed">Failed</option>
                        <option value="refunded">Refunded</option>
                    </select>
                </div>

            </div>

            <div class="table-responsive">

                <table class="table align-middle table-hover" id="subscriptionTable">

                    <thead class="table-light">
                        <tr>
                            <th>Teacher</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Reference</th>
                            <th>Proof</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($subscriptions)): ?>

                        <tr>
                            <td colspan="9" class="text-center py-5 text-secondary">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No subscription records found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($subscriptions as $sub): ?>

                            <?php
                            $status = $sub['status'];

                            if (
                                $status === 'active' &&
                                !empty($sub['end_date']) &&
                                strtotime($sub['end_date']) < time()
                            ) {
                                $status = 'expired';
                            }

                            $statusColors = [
                                'pending' => 'warning',
                                'active' => 'success',
                                'expired' => 'danger',
                                'cancelled' => 'secondary'
                            ];

                            $paymentColors = [
                                'paid' => 'success',
                                'unpaid' => 'warning',
                                'failed' => 'danger',
                                'refunded' => 'secondary'
                            ];

                            $statusColor = $statusColors[$status] ?? 'secondary';
                            $paymentColor = $paymentColors[$sub['payment_status']] ?? 'secondary';
                            ?>

                            <tr
                                data-search="<?= e(strtolower($sub['full_name'] . ' ' . $sub['email'] . ' ' . $sub['plan_name'] . ' ' . ($sub['gcash_reference_number'] ?? ''))) ?>"
                                data-status="<?= e($status) ?>"
                                data-payment="<?= e($sub['payment_status']) ?>"
                            >

                                <td>
                                    <div class="fw-semibold">
                                        <?= e($sub['full_name']) ?>
                                    </div>
                                    <small class="text-secondary">
                                        <?= e($sub['email']) ?>
                                    </small>
                                </td>

                                <td>
                                    <strong><?= e($sub['plan_name']) ?></strong>
                                    <small class="d-block text-secondary">
                                        <?= (int)$sub['duration_days'] ?> days
                                    </small>
                                </td>

                                <td class="fw-semibold">
                                    ₱<?= number_format((float)$sub['price'], 2) ?>
                                </td>

                                <td>
                                    <?= !empty($sub['gcash_reference_number'])
                                        ? e($sub['gcash_reference_number'])
                                        : '<span class="text-secondary">Not submitted</span>' ?>
                                </td>

                                <td>
                                    <?php if (!empty($sub['payment_proof_path'])): ?>
                                        <a
                                            href="../<?= e($sub['payment_proof_path']) ?>"
                                            target="_blank"
                                            rel="noopener"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            <i class="bi bi-image me-1"></i>View
                                        </a>
                                    <?php else: ?>
                                        <span class="text-secondary small">No proof</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="badge bg-<?= $paymentColor ?>-subtle text-<?= $paymentColor ?>">
                                        <?= ucfirst(e($sub['payment_status'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge bg-<?= $statusColor ?>-subtle text-<?= $statusColor ?>">
                                        <?= ucfirst(e($status)) ?>
                                    </span>
                                </td>

                                <td>
                                    <small>
                                        <?= !empty($sub['submitted_at'])
                                            ? date('M d, Y', strtotime($sub['submitted_at']))
                                            : date('M d, Y', strtotime($sub['created_at'])) ?>
                                    </small>
                                </td>

                                <td class="text-end">

                                    <?php if ($sub['status'] === 'pending'): ?>

                                        <div class="d-flex justify-content-end gap-1 flex-wrap">

                                            <?php if ($sub['payment_status'] === 'unpaid'): ?>

                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-success"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#paymentModal"
                                                    data-id="<?= (int)$sub['id'] ?>"
                                                    data-name="<?= e($sub['full_name']) ?>"
                                                    <?= empty($sub['payment_proof_path']) || empty($sub['gcash_reference_number']) ? 'disabled' : '' ?>
                                                >
                                                    Verify Paid
                                                </button>

                                            <?php endif; ?>

                                            <button
                                                type="button"
                                                class="btn btn-sm btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#approveModal"
                                                data-id="<?= (int)$sub['id'] ?>"
                                                data-name="<?= e($sub['full_name']) ?>"
                                                data-payment="<?= e($sub['payment_status']) ?>"
                                            >
                                                Approve
                                            </button>

                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#rejectModal"
                                                data-id="<?= (int)$sub['id'] ?>"
                                                data-name="<?= e($sub['full_name']) ?>"
                                            >
                                                Reject
                                            </button>

                                        </div>

                                    <?php else: ?>

                                        <span class="text-secondary small">No actions</span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    <tr id="noResults" class="d-none">
                        <td colspan="9" class="text-center text-secondary py-4">
                            No matching subscriptions found.
                        </td>
                    </tr>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</main>
</div>

<!-- PAYMENT MODAL -->

<div class="modal fade" id="paymentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <form method="POST" action="../backend/subscription_approval_process.php">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Verify Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="subscription_id" id="paymentId">
                    <input type="hidden" name="action" value="mark_paid">

                    Confirm that GCash payment from
                    <strong id="paymentName"></strong>
                    has been received and verified.

                    <div class="alert alert-warning mt-3 mb-0 small">
                        Check the reference number and payment screenshot before confirming.
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Confirm Payment</button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- APPROVE MODAL -->

<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <form method="POST" action="../backend/subscription_approval_process.php">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Approve Subscription</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="subscription_id" id="approveId">
                    <input type="hidden" name="action" value="approve">

                    Approve subscription for
                    <strong id="approveName"></strong>?

                    <div class="alert alert-info mt-3 mb-0 small">
                        Payment must be marked as paid before approval.
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Approve Subscription</button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- REJECT MODAL -->

<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <form method="POST" action="../backend/subscription_approval_process.php">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Reject Subscription</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="subscription_id" id="rejectId">
                    <input type="hidden" name="action" value="reject">

                    Reject subscription request from
                    <strong id="rejectName"></strong>?

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject Request</button>
                </div>

            </form>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const modalConfigs = [
        ['paymentModal', 'paymentId', 'paymentName'],
        ['approveModal', 'approveId', 'approveName'],
        ['rejectModal', 'rejectId', 'rejectName']
    ];

    modalConfigs.forEach(function (config) {

        const modal = document.getElementById(config[0]);

        if (!modal) return;

        modal.addEventListener('show.bs.modal', function (event) {

            const button = event.relatedTarget;

            document.getElementById(config[1]).value = button.dataset.id;
            document.getElementById(config[2]).textContent = button.dataset.name;

        });

    });

    const search = document.getElementById('searchSubscription');
    const status = document.getElementById('statusFilter');
    const payment = document.getElementById('paymentFilter');

    const rows = document.querySelectorAll('#subscriptionTable tbody tr[data-search]');
    const noResults = document.getElementById('noResults');

    function filterTable() {

        const searchValue = search.value.toLowerCase().trim();
        const statusValue = status.value;
        const paymentValue = payment.value;

        let visible = 0;

        rows.forEach(function (row) {

            const matchesSearch = row.dataset.search.includes(searchValue);
            const matchesStatus = !statusValue || row.dataset.status === statusValue;
            const matchesPayment = !paymentValue || row.dataset.payment === paymentValue;

            const show = matchesSearch && matchesStatus && matchesPayment;

            row.classList.toggle('d-none', !show);

            if (show) visible++;

        });

        noResults.classList.toggle('d-none', visible !== 0);

    }

    if (search && status && payment && noResults) {
        search.addEventListener('input', filterTable);
        status.addEventListener('change', filterTable);
        payment.addEventListener('change', filterTable);
    }

});
</script>

<?php elseif ($isTeacher): ?>

<div class="main-wrapper">
<main class="page-content">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">My Subscription</h3>
            <p class="text-secondary mb-0">
                Manage your teaching library subscription.
            </p>
        </div>

        <div class="text-secondary small mt-3 mt-md-0">
            <i class="bi bi-calendar3 me-1"></i>
            <?= date('F d, Y') ?>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($dashboardError): ?>
        <div class="alert alert-danger"><?= e($dashboardError) ?></div>
    <?php endif; ?>

    <?php
    $latestStatus = $teacherLatestSubscription['status'] ?? 'none';
    $latestPayment = $teacherLatestSubscription['payment_status'] ?? 'unpaid';
    ?>

    <?php if ($hasActiveSubscription && $teacherLatestSubscription): ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">

                <span class="badge bg-success-subtle text-success mb-2">
                    ACTIVE SUBSCRIPTION
                </span>

                <div class="d-flex flex-wrap justify-content-between gap-3">
                    <div>
                        <h4 class="fw-bold mb-1">
                            <?= e($teacherLatestSubscription['plan_name']) ?>
                        </h4>

                        <p class="text-secondary mb-0">
                            Your subscription is currently active.
                        </p>
                    </div>

                    <div>
                        <h3 class="fw-bold text-success mb-0">
                            ₱<?= number_format((float)$teacherLatestSubscription['price'], 2) ?>
                        </h3>

                        <small class="text-secondary">
                            <?= (int)$teacherLatestSubscription['duration_days'] ?> days
                        </small>
                    </div>
                </div>

                <hr>

                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <small class="text-secondary d-block">Start Date</small>
                        <strong>
                            <?= !empty($teacherLatestSubscription['start_date'])
                                ? date('M d, Y', strtotime($teacherLatestSubscription['start_date']))
                                : 'Not set' ?>
                        </strong>
                    </div>

                    <div class="col-12 col-md-6">
                        <small class="text-secondary d-block">Expiration Date</small>
                        <strong>
                            <?= !empty($teacherLatestSubscription['end_date'])
                                ? date('M d, Y', strtotime($teacherLatestSubscription['end_date']))
                                : 'No expiration date' ?>
                        </strong>
                    </div>

                </div>

            </div>
        </div>

    <?php elseif ($latestStatus === 'pending'): ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">

                <span class="badge bg-warning-subtle text-warning mb-2">
                    PENDING VERIFICATION
                </span>

                <h4 class="fw-bold">
                    Your subscription request is being reviewed.
                </h4>

                <p class="text-secondary mb-2">
                    Plan:
                    <strong><?= e($teacherLatestSubscription['plan_name']) ?></strong>
                </p>

                <p class="text-secondary mb-2">
                    Amount:
                    <strong>
                        ₱<?= number_format((float)$teacherLatestSubscription['price'], 2) ?>
                    </strong>
                </p>

                <p class="small mb-0">
                    Payment status:
                    <strong><?= e(ucfirst($latestPayment)) ?></strong>
                </p>

                <p class="small text-secondary mt-2 mb-0">
                    Please wait while the Administrator verifies your payment.
                </p>

            </div>
        </div>

    <?php else: ?>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">

                <span class="badge bg-secondary-subtle text-secondary mb-2">
                    <?= $latestStatus === 'expired' ? 'SUBSCRIPTION EXPIRED' : 'NO ACTIVE SUBSCRIPTION' ?>
                </span>

                <h4 class="fw-bold mb-1">
                    Unlock your Teaching Library
                </h4>

                <p class="text-secondary mb-0">
                    Choose a subscription plan and submit your GCash payment details.
                </p>

            </div>
        </div>

    <?php endif; ?>

    <?php if (!$hasActiveSubscription && $latestStatus !== 'pending'): ?>

        <div class="mb-3">
            <h5 class="fw-bold mb-1">Available Subscription Plans</h5>
            <p class="text-secondary small">
                Select your preferred plan.
            </p>
        </div>

        <div class="row g-3 mb-4">

            <?php if (empty($plans)): ?>

                <div class="col-12">
                    <div class="alert alert-info">
                        No subscription plans are currently available.
                    </div>
                </div>

            <?php else: ?>

                <?php foreach ($plans as $plan): ?>

                    <div class="col-12 col-md-6 col-xl-4">

                        <div class="card border-0 shadow-sm h-100">

                            <div class="card-body p-4 d-flex flex-column">

                                <div class="rounded-3 bg-primary bg-opacity-10 text-primary d-inline-flex align-items-center justify-content-center mb-3"
                                     style="width:48px;height:48px;">
                                    <i class="bi bi-calendar-check fs-4"></i>
                                </div>

                                <h5 class="fw-bold mb-1">
                                    <?= e($plan['plan_name']) ?>
                                </h5>

                                <h3 class="fw-bold mb-3">
                                    ₱<?= number_format((float)$plan['price'], 2) ?>
                                </h3>

                                <p class="text-secondary mb-3">
                                    <i class="bi bi-clock me-1"></i>
                                    <?= (int)$plan['duration_days'] ?> days access
                                </p>

                                <?php if (!empty($plan['description'])): ?>
                                    <p class="text-secondary small mb-4">
                                        <?= e($plan['description']) ?>
                                    </p>
                                <?php endif; ?>

                                <button
                                    type="button"
                                    class="btn btn-primary w-100 mt-auto"
                                    data-bs-toggle="modal"
                                    data-bs-target="#subscriptionModal"
                                    data-plan-id="<?= (int)$plan['id'] ?>"
                                    data-plan-name="<?= e($plan['plan_name']) ?>"
                                    data-plan-price="<?= number_format((float)$plan['price'], 2, '.', '') ?>"
                                >
                                    <i class="bi bi-check-circle me-1"></i>
                                    Choose This Plan
                                </button>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

        <!-- GCASH INFORMATION -->

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">
                    <i class="bi bi-wallet2 text-primary me-2"></i>
                    GCash Payment Information
                </h5>

                <div class="row g-3">

                    <div class="col-12 col-md-6">
                        <small class="text-secondary d-block">GCash Account Name</small>
                        <strong><?= e($gcashMaskedName) ?></strong>
                    </div>

                    <div class="col-12 col-md-6">
                        <small class="text-secondary d-block">GCash Number</small>
                        <strong><?= e($gcashNumber) ?></strong>
                    </div>

                    <div class="col-12">
                        <small class="text-secondary d-block">Payment Instructions</small>
                        <p class="mb-0"><?= nl2br(e($gcashInstructions)) ?></p>
                    </div>

                </div>

            </div>

        </div>

    <?php endif; ?>

    <!-- SUBSCRIPTION HISTORY -->

    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">Subscription History</h5>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Duration</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date Requested</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($teacherSubscriptions)): ?>

                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">
                                You don't have any subscription history yet.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($teacherSubscriptions as $item): ?>

                            <?php
                            $itemStatus = $item['status'];

                            if (
                                $itemStatus === 'active' &&
                                !empty($item['end_date']) &&
                                strtotime($item['end_date']) < time()
                            ) {
                                $itemStatus = 'expired';
                            }

                            $statusColor = [
                                'pending' => 'warning',
                                'active' => 'success',
                                'expired' => 'danger',
                                'cancelled' => 'secondary'
                            ][$itemStatus] ?? 'secondary';

                            $paymentColor = [
                                'paid' => 'success',
                                'unpaid' => 'warning',
                                'failed' => 'danger',
                                'refunded' => 'secondary'
                            ][$item['payment_status']] ?? 'secondary';
                            ?>

                            <tr>

                                <td class="fw-semibold">
                                    <?= e($item['plan_name']) ?>
                                </td>

                                <td>
                                    ₱<?= number_format((float)$item['price'], 2) ?>
                                </td>

                                <td>
                                    <?= (int)$item['duration_days'] ?> days
                                </td>

                                <td>
                                    <span class="badge bg-<?= $paymentColor ?>-subtle text-<?= $paymentColor ?>">
                                        <?= e(ucfirst($item['payment_status'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge bg-<?= $statusColor ?>-subtle text-<?= $statusColor ?>">
                                        <?= e(ucfirst($itemStatus)) ?>
                                    </span>
                                </td>

                                <td>
                                    <small>
                                        <?= !empty($item['submitted_at'])
                                            ? date('M d, Y', strtotime($item['submitted_at']))
                                            : date('M d, Y', strtotime($item['created_at'])) ?>
                                    </small>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


</main>
</div>

<!-- SUBSCRIPTION PAYMENT MODAL -->

<div class="modal fade" id="subscriptionModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form
                method="POST"
                action="subscriptions.php"
                enctype="multipart/form-data"
            >

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">
                        Submit Subscription
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                    ></button>

                </div>

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($_SESSION['csrf_token']) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="request_subscription"
                    >

                    <input
                        type="hidden"
                        name="plan_id"
                        id="selectedPlanId"
                    >

                    <div class="alert alert-primary">

                        <small class="d-block text-secondary">
                            Selected Plan
                        </small>

                        <strong id="selectedPlanName">-</strong>

                        <h4 class="fw-bold mb-0 mt-1">
                            ₱<span id="selectedPlanPrice">0.00</span>
                        </h4>

                    </div>

                    <!-- GCASH RECIPIENT DETAILS -->

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            GCash Recipient
                        </label>

                        <div class="border rounded-3 p-3 bg-light">

                            <div class="small text-secondary">
                                GCash Account Name
                            </div>

                            <div class="fw-semibold mb-3">
                                <?= e($gcashMaskedName) ?>
                            </div>

                            <div class="small text-secondary">
                                GCash Number
                            </div>

                            <div class="fw-semibold">
                                <?= e($gcashNumber) ?>
                            </div>

                        </div>

                    </div>

                    <!-- PAYMENT INSTRUCTIONS -->

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Payment Instructions
                        </label>

                        <div class="alert alert-info small mb-0">
                            <?= nl2br(e($gcashInstructions)) ?>
                        </div>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            GCash Reference Number
                        </label>

                        <input
                            type="text"
                            name="gcash_reference_number"
                            class="form-control"
                            maxlength="100"
                            placeholder="Enter your GCash reference number"
                            required
                        >

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Payment Screenshot
                        </label>

                        <input
                            type="file"
                            name="payment_screenshot"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >

                        <small class="text-secondary">
                            JPG, PNG, or WEBP. Maximum file size: 5MB.
                        </small>

                    </div>

                    <div class="alert alert-warning small mb-0">
                        Make sure your payment is complete and your reference
                        number and screenshot are correct before submitting.
                        Your subscription will only become active after
                        Admin verification and approval.
                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-light"
                        data-bs-dismiss="modal"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i class="bi bi-send me-1"></i>
                        Submit Payment
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('subscriptionModal');

    if (modal) {

        modal.addEventListener('show.bs.modal', function (event) {

            const button = event.relatedTarget;

            document.getElementById('selectedPlanId').value =
                button.dataset.planId;

            document.getElementById('selectedPlanName').textContent =
                button.dataset.planName;

            document.getElementById('selectedPlanPrice').textContent =
                button.dataset.planPrice;

        });

    }

});
</script>

<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>
