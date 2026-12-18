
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

if (!$isAdmin) {
    http_response_code(403);
    exit('Unauthorized access.');
}

$pageTitle = 'Subscription Management';
$currentPage = 'subscriptions';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

$stats = [
    'total' => 0,
    'pending' => 0,
    'active' => 0,
    'expired' => 0,
    'cancelled' => 0
];

$subscriptions = [];
$dashboardError = '';

try {

    // SUMMARY

    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(status = 'pending') AS pending,
            SUM(status = 'active' AND (end_date IS NULL OR end_date >= NOW())) AS active,
            SUM(status = 'expired' OR (status = 'active' AND end_date < NOW())) AS expired,
            SUM(status = 'cancelled') AS cancelled
        FROM teacher_subscriptions
    ");

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    foreach ($stats as $key => $value) {
        $stats[$key] = (int)($result[$key] ?? 0);
    }

    // SUBSCRIPTION LIST

    $stmt = $pdo->query("
        SELECT
            ts.id,
            ts.teacher_id,
            ts.plan_id,
            ts.start_date,
            ts.end_date,
            ts.status,
            ts.payment_status,
            ts.created_at,
            u.full_name,
            u.email,
            u.profile_image,
            sp.plan_name,
            sp.price,
            sp.duration_days
        FROM teacher_subscriptions ts
        INNER JOIN users u
            ON u.id = ts.teacher_id
        INNER JOIN subscription_plans sp
            ON sp.id = ts.plan_id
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

} catch (PDOException $e) {

    error_log('Subscription page error: ' . $e->getMessage());

    $dashboardError = 'Unable to load subscriptions. Please check your database table structure.';

}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">
<main class="page-content">

    <!-- PAGE HEADER -->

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
            <i class="bi bi-check-circle me-2"></i>
            <?= e($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($dashboardError): ?>
        <div class="alert alert-danger">
            <?= e($dashboardError) ?>
        </div>
    <?php endif; ?>


    <!-- STATISTICS -->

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
                                    <?= $card[0] ?>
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


    <!-- SUBSCRIPTION TABLE -->

    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

                <div>
                    <h5 class="fw-bold mb-1">Teacher Subscriptions</h5>
                    <p class="text-secondary small mb-0">
                        Review and process subscription requests.
                    </p>
                </div>

                <span class="badge bg-primary-subtle text-primary px-3 py-2 mt-2">
                    <?= count($subscriptions) ?> Records
                </span>

            </div>


            <!-- FILTERS -->

            <div class="row g-3 mb-4">

                <div class="col-12 col-md-6">

                    <div class="input-group">

                        <span class="input-group-text bg-light border-end-0">
                            <i class="bi bi-search"></i>
                        </span>

                        <input
                            type="search"
                            id="searchSubscription"
                            class="form-control border-start-0"
                            placeholder="Search teacher or plan...">

                    </div>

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


            <!-- TABLE -->

            <div class="table-responsive">

                <table class="table align-middle table-hover" id="subscriptionTable">

                    <thead class="table-light">

                        <tr>
                            <th>Teacher</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date Requested</th>
                            <th class="text-end">Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($subscriptions)): ?>

                        <tr>
                            <td colspan="7" class="text-center py-5 text-secondary">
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
                                data-search="<?= e(strtolower($sub['full_name'] . ' ' . $sub['email'] . ' ' . $sub['plan_name'])) ?>"
                                data-status="<?= e($status) ?>"
                                data-payment="<?= e($sub['payment_status']) ?>"
                            >

                                <td>

                                    <div class="d-flex align-items-center gap-2">

                                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold"
                                             style="width:42px;height:42px;">

                                            <?= strtoupper(substr($sub['full_name'], 0, 1)) ?>

                                        </div>

                                        <div>

                                            <div class="fw-semibold">
                                                <?= e($sub['full_name']) ?>
                                            </div>

                                            <small class="text-secondary">
                                                <?= e($sub['email']) ?>
                                            </small>

                                        </div>

                                    </div>

                                </td>

                                <td>
                                    <div class="fw-semibold">
                                        <?= e($sub['plan_name']) ?>
                                    </div>

                                    <small class="text-secondary">
                                        <?= (int)$sub['duration_days'] ?> days
                                    </small>
                                </td>

                                <td class="fw-semibold">
                                    ₱<?= number_format((float)$sub['price'], 2) ?>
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
                                        <?= date('M d, Y', strtotime($sub['created_at'])) ?>
                                    </small>
                                </td>

                                <td class="text-end">

                                    <?php if ($sub['status'] === 'pending'): ?>

                                        <div class="d-flex justify-content-end gap-1 flex-wrap">

                                            <?php if ($sub['payment_status'] === 'unpaid'): ?>

                                                <button
                                                    class="btn btn-sm btn-outline-success"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#paymentModal"
                                                    data-id="<?= (int)$sub['id'] ?>"
                                                    data-name="<?= e($sub['full_name']) ?>">

                                                    <i class="bi bi-cash-coin"></i>
                                                    Verify Paid

                                                </button>

                                            <?php endif; ?>

                                            <button
                                                class="btn btn-sm btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#approveModal"
                                                data-id="<?= (int)$sub['id'] ?>"
                                                data-name="<?= e($sub['full_name']) ?>"
                                                data-payment="<?= e($sub['payment_status']) ?>">

                                                <i class="bi bi-check-lg"></i>
                                                Approve

                                            </button>

                                            <button
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#rejectModal"
                                                data-id="<?= (int)$sub['id'] ?>"
                                                data-name="<?= e($sub['full_name']) ?>">

                                                <i class="bi bi-x-lg"></i>
                                                Reject

                                            </button>

                                        </div>

                                    <?php else: ?>

                                        <span class="text-secondary small">
                                            No actions
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    <tr id="noResults" class="d-none">
                        <td colspan="7" class="text-center text-secondary py-4">
                            No matching subscriptions found.
                        </td>
                    </tr>

                    </tbody>

                </table>

            </div>

        </div>

    </div>


    <div class="text-center mt-5 mb-3">
        <small class="text-secondary">
            &copy; <?= date('Y') ?> Subscription Based.
            All rights reserved.
        </small>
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

                    <p class="mb-0">
                        Confirm that payment from
                        <strong id="paymentName"></strong>
                        has been received and verified.
                    </p>

                    <div class="alert alert-warning mt-3 mb-0 small">
                        Only continue after checking the actual payment.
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

                    <p class="mb-0">
                        Are you sure you want to approve
                        <strong id="approveName"></strong>'s subscription?
                    </p>

                    <div class="alert alert-info mt-3 mb-0 small">
                        The subscription period will start upon approval.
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

                    <p class="mb-0">
                        Are you sure you want to reject
                        <strong id="rejectName"></strong>'s subscription request?
                    </p>

                    <div class="alert alert-warning mt-3 mb-0 small">
                        The request will be marked as cancelled.
                    </div>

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

    // MODAL DATA

    document.getElementById('paymentModal').addEventListener('show.bs.modal', function (event) {

        const button = event.relatedTarget;

        document.getElementById('paymentId').value = button.dataset.id;
        document.getElementById('paymentName').textContent = button.dataset.name;

    });

    document.getElementById('approveModal').addEventListener('show.bs.modal', function (event) {

        const button = event.relatedTarget;

        document.getElementById('approveId').value = button.dataset.id;
        document.getElementById('approveName').textContent = button.dataset.name;

    });

    document.getElementById('rejectModal').addEventListener('show.bs.modal', function (event) {

        const button = event.relatedTarget;

        document.getElementById('rejectId').value = button.dataset.id;
        document.getElementById('rejectName').textContent = button.dataset.name;

    });


    // SEARCH AND FILTER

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

        rows.forEach(row => {

            const matchesSearch = row.dataset.search.includes(searchValue);
            const matchesStatus = !statusValue || row.dataset.status === statusValue;
            const matchesPayment = !paymentValue || row.dataset.payment === paymentValue;

            const show = matchesSearch && matchesStatus && matchesPayment;

            row.classList.toggle('d-none', !show);

            if (show) visible++;

        });

        noResults.classList.toggle('d-none', visible !== 0);

    }

    search.addEventListener('input', filterTable);
    status.addEventListener('change', filterTable);
    payment.addEventListener('change', filterTable);

});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
