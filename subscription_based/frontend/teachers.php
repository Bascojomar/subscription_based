
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = currentUser();

$isAdmin = isAdmin();
$isTeacher = isTeacher();

if (!$isAdmin) {
    http_response_code(403);
    exit('Unauthorized access.');
}

// CSRF TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$pageTitle = 'Teacher Management';
$currentPage = 'teachers';

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$stats = [
    'total' => 0,
    'active' => 0,
    'inactive' => 0,
    'suspended' => 0
];

$teachers = [];


// =====================================
// UPDATE TEACHER STATUS
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $_SESSION['error'] = 'Invalid security token. Please try again.';

    } else {

        $teacherId = filter_input(
            INPUT_POST,
            'teacher_id',
            FILTER_VALIDATE_INT
        );

        $status = $_POST['status'] ?? '';

        if (
            !$teacherId ||
            !in_array($status, ['active', 'inactive', 'suspended'], true)
        ) {

            $_SESSION['error'] = 'Invalid teacher information.';

        } else {

            try {

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET status = ?
                    WHERE id = ?
                    AND role = 'teacher'
                ");

                $stmt->execute([$status, $teacherId]);

                if ($stmt->rowCount() > 0) {
                    $_SESSION['success'] = 'Teacher account updated successfully.';
                } else {

                    // Check if teacher exists and already has that status.
                    $check = $pdo->prepare("
                        SELECT id FROM users
                        WHERE id = ? AND role = 'teacher'
                    ");

                    $check->execute([$teacherId]);

                    if ($check->fetch()) {
                        $_SESSION['success'] = 'Teacher account status is unchanged.';
                    } else {
                        $_SESSION['error'] = 'Teacher account not found.';
                    }
                }

            } catch (PDOException $e) {

                error_log('Teacher status update: ' . $e->getMessage());

                $_SESSION['error'] = 'Unable to update teacher account.';
            }
        }
    }

    header('Location: teachers.php');
    exit;
}


// =====================================
// FETCH TEACHER STATISTICS AND RECORDS
// =====================================

try {

    $stmt = $pdo->query("
        SELECT status, COUNT(*) AS total
        FROM users
        WHERE role = 'teacher'
        GROUP BY status
    ");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

        if (isset($stats[$row['status']])) {
            $stats[$row['status']] = (int)$row['total'];
        }
    }

    $stats['total'] =
        $stats['active'] +
        $stats['inactive'] +
        $stats['suspended'];


    $sql = "
        SELECT
            id,
            full_name,
            email,
            status,
            created_at
        FROM users
        WHERE role = 'teacher'
    ";

    $params = [];

    if ($search !== '') {

        $sql .= " AND (full_name LIKE ? OR email LIKE ?)";

        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }

    if (in_array($statusFilter, ['active', 'inactive', 'suspended'], true)) {

        $sql .= " AND status = ?";

        $params[] = $statusFilter;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('Teacher management: ' . $e->getMessage());

    $error = 'Unable to load teacher records. Please check your database.';
}


// =====================================
// PAGE LAYOUT
// =====================================

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">

    <main class="page-content">

        <!-- PAGE HEADER -->

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

            <div>
                <h3 class="fw-bold mb-1">Teacher Management</h3>

                <p class="text-secondary mb-0">
                    Manage registered teachers and their account access.
                </p>
            </div>

            <div class="text-secondary small mt-3 mt-md-0">
                <i class="bi bi-calendar3 me-1"></i>
                <?= date('F d, Y') ?>
            </div>

        </div>


        <!-- ALERTS -->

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


        <!-- STATISTICS -->

        <div class="row g-4 mb-4">

            <div class="col-12 col-sm-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>
                                <p class="text-secondary small mb-2">Total Teachers</p>
                                <h3 class="fw-bold mb-0">
                                    <?= number_format($stats['total']) ?>
                                </h3>
                            </div>

                            <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                                <i class="bi bi-people fs-4"></i>
                            </div>

                        </div>

                        <small class="text-secondary d-block mt-3">
                            All registered teacher accounts
                        </small>

                    </div>
                </div>

            </div>


            <div class="col-12 col-sm-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>
                                <p class="text-secondary small mb-2">Active Teachers</p>
                                <h3 class="fw-bold mb-0">
                                    <?= number_format($stats['active']) ?>
                                </h3>
                            </div>

                            <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
                                <i class="bi bi-person-check fs-4"></i>
                            </div>

                        </div>

                        <small class="text-secondary d-block mt-3">
                            Active teacher accounts
                        </small>

                    </div>
                </div>

            </div>


            <div class="col-12 col-sm-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>
                                <p class="text-secondary small mb-2">Inactive Teachers</p>
                                <h3 class="fw-bold mb-0">
                                    <?= number_format($stats['inactive']) ?>
                                </h3>
                            </div>

                            <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                                <i class="bi bi-person-dash fs-4"></i>
                            </div>

                        </div>

                        <small class="text-secondary d-block mt-3">
                            Inactive teacher accounts
                        </small>

                    </div>
                </div>

            </div>


            <div class="col-12 col-sm-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>
                                <p class="text-secondary small mb-2">Suspended Teachers</p>
                                <h3 class="fw-bold mb-0">
                                    <?= number_format($stats['suspended']) ?>
                                </h3>
                            </div>

                            <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-3">
                                <i class="bi bi-person-x fs-4"></i>
                            </div>

                        </div>

                        <small class="text-secondary d-block mt-3">
                            Restricted teacher accounts
                        </small>

                    </div>
                </div>

            </div>

        </div>


        <!-- TEACHER TABLE -->

        <div class="card border-0 shadow-sm">

            <div class="card-body p-4">

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

                    <div>
                        <h5 class="fw-bold mb-1">Registered Teachers</h5>

                        <p class="text-secondary small mb-0">
                            View and manage all teacher accounts.
                        </p>
                    </div>

                    <span class="badge bg-primary-subtle text-primary px-3 py-2 mt-2 mt-md-0">
                        <?= count($teachers) ?> Records
                    </span>

                </div>


                <!-- SEARCH -->

                <form method="GET" class="row g-3 mb-4">

                    <div class="col-12 col-md-6">

                        <div class="input-group">

                            <span class="input-group-text bg-light border-0">
                                <i class="bi bi-search text-secondary"></i>
                            </span>

                            <input
                                type="text"
                                name="search"
                                class="form-control bg-light border-0"
                                placeholder="Search teacher name or email..."
                                value="<?= e($search) ?>"
                            >

                        </div>

                    </div>


                    <div class="col-12 col-md-3">

                        <select name="status" class="form-select bg-light border-0">

                            <option value="">All Status</option>

                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>
                                Active
                            </option>

                            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>
                                Inactive
                            </option>

                            <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>
                                Suspended
                            </option>

                        </select>

                    </div>


                    <div class="col-12 col-md-3 d-flex gap-2">

                        <button type="submit" class="btn btn-primary flex-fill">
                            <i class="bi bi-funnel me-1"></i>
                            Filter
                        </button>

                        <a href="teachers.php" class="btn btn-light border">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>

                    </div>

                </form>


                <!-- TABLE -->

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">

                            <tr>
                                <th class="py-3">Teacher Information</th>
                                <th class="py-3">Status</th>
                                <th class="py-3">Date Registered</th>
                                <th class="py-3 text-end">Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                        <?php if (!empty($teachers)): ?>

                            <?php foreach ($teachers as $teacher): ?>

                                <?php
                                $badgeClass = match ($teacher['status']) {
                                    'active' => 'success',
                                    'inactive' => 'secondary',
                                    'suspended' => 'danger',
                                    default => 'secondary'
                                };
                                ?>

                                <tr>

                                    <td>

                                        <div class="d-flex align-items-center gap-3">

                                            <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                                                 style="width:45px;height:45px;font-weight:700;">

                                                <?= strtoupper(substr($teacher['full_name'], 0, 1)) ?>

                                            </div>

                                            <div>
                                                <div class="fw-semibold">
                                                    <?= e($teacher['full_name']) ?>
                                                </div>

                                                <small class="text-secondary">
                                                    <?= e($teacher['email']) ?>
                                                </small>
                                            </div>

                                        </div>

                                    </td>


                                    <td>
                                        <span class="badge bg-<?= $badgeClass ?>-subtle text-<?= $badgeClass ?> px-3 py-2">
                                            <?= ucfirst(e($teacher['status'])) ?>
                                        </span>
                                    </td>


                                    <td>
                                        <div class="small fw-medium">
                                            <?= date('M d, Y', strtotime($teacher['created_at'])) ?>
                                        </div>

                                        <small class="text-secondary">
                                            <?= date('h:i A', strtotime($teacher['created_at'])) ?>
                                        </small>
                                    </td>
                                    <td class="text-end">

                                        <div class="d-flex justify-content-end gap-2">

                                            <a href="teacher_edit.php?id=<?= (int)$teacher['id'] ?>"
                                            class="btn btn-sm btn-primary">

                                                <i class="bi bi-person-gear me-1"></i>
                                                Profile

                                            </a>

                                            <button
                                                type="button"
                                                class="btn btn-sm btn-light border"
                                                data-bs-toggle="modal"
                                                data-bs-target="#statusModal"
                                                data-id="<?= (int)$teacher['id'] ?>"
                                                data-name="<?= e($teacher['full_name']) ?>"
                                                data-status="<?= e($teacher['status']) ?>">

                                                <i class="bi bi-sliders me-1"></i>
                                                Manage

                                            </button>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="4" class="text-center py-5">

                                    <i class="bi bi-people display-5 text-secondary"></i>

                                    <h6 class="fw-bold mt-3">
                                        No Teachers Found
                                    </h6>

                                    <p class="text-secondary small mb-0">
                                        No teacher accounts match your search.
                                    </p>

                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <div class="text-center mt-5 mb-3">
            <small class="text-secondary">
                &copy; <?= date('Y') ?> Subscription Based. All rights reserved.
            </small>
        </div>

    </main>

</div>


<!-- INCLUDE MODAL -->

<?php include __DIR__ . '/modal/teacher_status_modal.php'; ?>


<?php include __DIR__ . '/partials/footer.php'; ?>
