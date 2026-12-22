
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();
requireRole('admin');

$user = currentUser();
$isAdmin = isAdmin();
$isTeacher = isTeacher();

$pageTitle = 'Student Rewards';
$currentPage = 'student_rewards';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rewardImageUrl($path) {
    return '../' . ltrim((string)$path, '/');
}

function paginationUrl($params = []) {
    $query = array_merge($_GET, $params);
    return 'student_rewards.php?' . http_build_query($query);
}

// =====================================================
// SEARCH AND STUDENT PAGINATION
// =====================================================

$search = trim($_GET['search'] ?? '');

$studentPerPage = 10;
$studentPage = max(1, (int)($_GET['page'] ?? 1));

$searchTerm = '%' . $search . '%';

// Count DISTINCT students who received rewards
$countStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT rs.id)
    FROM reward_students rs
    INNER JOIN reward_events re
        ON re.student_id = rs.id
    INNER JOIN reward_sessions rse
        ON rse.id = re.session_id
        AND rse.teacher_id = rs.teacher_id
    INNER JOIN users u
        ON u.id = rs.teacher_id
    WHERE (
        rs.student_name LIKE ?
        OR COALESCE(rs.class_name, '') LIKE ?
        OR u.full_name LIKE ?
    )
");

$countStmt->execute([
    $searchTerm,
    $searchTerm,
    $searchTerm
]);

$totalStudents = (int)$countStmt->fetchColumn();

$totalStudentPages = max(
    1,
    (int)ceil($totalStudents / $studentPerPage)
);

$studentPage = min($studentPage, $totalStudentPages);

$studentOffset = ($studentPage - 1) * $studentPerPage;

// Get students
$studentsStmt = $pdo->prepare("
    SELECT
        rs.id,
        rs.student_name,
        rs.class_name,
        rs.status,
        rs.teacher_id,
        u.full_name AS teacher_name,
        COUNT(re.id) AS total_rewards,
        MAX(re.displayed_at) AS latest_reward
    FROM reward_students rs
    INNER JOIN reward_events re
        ON re.student_id = rs.id
    INNER JOIN reward_sessions rse
        ON rse.id = re.session_id
        AND rse.teacher_id = rs.teacher_id
    INNER JOIN users u
        ON u.id = rs.teacher_id
    WHERE (
        rs.student_name LIKE ?
        OR COALESCE(rs.class_name, '') LIKE ?
        OR u.full_name LIKE ?
    )
    GROUP BY
        rs.id,
        rs.student_name,
        rs.class_name,
        rs.status,
        rs.teacher_id,
        u.full_name
    ORDER BY latest_reward DESC, rs.student_name ASC
    LIMIT $studentPerPage OFFSET $studentOffset
");

$studentsStmt->execute([
    $searchTerm,
    $searchTerm,
    $searchTerm
]);

$students = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);


// =====================================================
// DASHBOARD STATISTICS
// =====================================================

$totalRewardStmt = $pdo->query("
    SELECT COUNT(*)
    FROM reward_events re
    INNER JOIN reward_sessions rs
        ON rs.id = re.session_id
");

$totalRewards = (int)$totalRewardStmt->fetchColumn();

$totalTeachersStmt = $pdo->query("
    SELECT COUNT(DISTINCT rs.teacher_id)
    FROM reward_students rs
    INNER JOIN reward_events re
        ON re.student_id = rs.id
    INNER JOIN reward_sessions rse
        ON rse.id = re.session_id
        AND rse.teacher_id = rs.teacher_id
");

$totalTeachers = (int)$totalTeachersStmt->fetchColumn();

$todayRewardsStmt = $pdo->query("
    SELECT COUNT(*)
    FROM reward_events re
    INNER JOIN reward_sessions rs
        ON rs.id = re.session_id
    WHERE DATE(re.displayed_at) = CURDATE()
");

$todayRewards = (int)$todayRewardsStmt->fetchColumn();


// =====================================================
// SELECTED STUDENT AND REWARD HISTORY
// =====================================================

$selectedStudentId = max(0, (int)($_GET['student_id'] ?? 0));

$selectedStudent = null;
$rewardHistory = [];

$historyPage = max(1, (int)($_GET['history_page'] ?? 1));
$historyPerPage = 8;
$totalHistory = 0;
$totalHistoryPages = 1;
$historyOffset = 0;

if ($selectedStudentId > 0) {

    // Verify student has reward records
    $studentDetailStmt = $pdo->prepare("
        SELECT
            rs.id,
            rs.teacher_id,
            rs.student_name,
            rs.class_name,
            rs.status,
            u.full_name AS teacher_name
        FROM reward_students rs
        INNER JOIN users u
            ON u.id = rs.teacher_id
        WHERE rs.id = ?
        AND EXISTS (
            SELECT 1
            FROM reward_events re
            INNER JOIN reward_sessions rse
                ON rse.id = re.session_id
            WHERE re.student_id = rs.id
            AND rse.teacher_id = rs.teacher_id
        )
        LIMIT 1
    ");

    $studentDetailStmt->execute([$selectedStudentId]);
    $selectedStudent = $studentDetailStmt->fetch(PDO::FETCH_ASSOC);

    if ($selectedStudent) {

        // Count reward history
        $historyCountStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM reward_events re
            INNER JOIN reward_sessions rse
                ON rse.id = re.session_id
            WHERE re.student_id = ?
            AND rse.teacher_id = ?
        ");

        $historyCountStmt->execute([
            $selectedStudentId,
            $selectedStudent['teacher_id'] ?? 0
        ]);

        $totalHistory = (int)$historyCountStmt->fetchColumn();

        $totalHistoryPages = max(
            1,
            (int)ceil($totalHistory / $historyPerPage)
        );

        $historyPage = min($historyPage, $totalHistoryPages);
        $historyOffset = ($historyPage - 1) * $historyPerPage;

        // Paginated reward history
        $historyStmt = $pdo->prepare("
            SELECT
                re.id,
                re.message,
                re.displayed_at,
                ra.reward_name,
                ra.reward_type,
                ra.image_path,
                rse.session_title,
                rse.class_name AS session_class,
                u.full_name AS teacher_name
            FROM reward_events re
            INNER JOIN reward_sessions rse
                ON rse.id = re.session_id
            INNER JOIN reward_assets ra
                ON ra.id = re.reward_asset_id
            INNER JOIN users u
                ON u.id = rse.teacher_id
            WHERE re.student_id = ?
            AND rse.teacher_id = ?
            ORDER BY re.displayed_at DESC, re.id DESC
            LIMIT $historyPerPage OFFSET $historyOffset
        ");

        $historyStmt->execute([
            $selectedStudentId,
            $selectedStudent['teacher_id']
        ]);

        $rewardHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
?>

<style>
.student-rewards-page {
    color: #263247;
}

.student-rewards-page .page-heading h3 {
    font-weight: 750;
    letter-spacing: -.5px;
}

.student-rewards-page .stat-card {
    border: 1px solid #edf0f5;
    border-radius: 15px;
    background: #fff;
    transition: .2s ease;
}

.student-rewards-page .stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(20, 35, 60, .07) !important;
}

.student-rewards-page .stat-icon {
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    font-size: 23px;
    flex-shrink: 0;
}

.student-rewards-page .content-card {
    border: 1px solid #edf0f5;
    border-radius: 15px;
    background: #fff;
    overflow: hidden;
}

.student-rewards-page .content-card-header {
    padding: 20px 22px;
    border-bottom: 1px solid #edf0f5;
    background: #fff;
}

.student-rewards-page .table {
    margin-bottom: 0;
}

.student-rewards-page .table thead th {
    background: #f8f9fc;
    color: #697586;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .6px;
    font-weight: 700;
    padding: 15px 16px;
    border-bottom: 1px solid #edf0f5;
    white-space: nowrap;
}

.student-rewards-page .table tbody td {
    padding: 15px 16px;
    vertical-align: middle;
    border-bottom: 1px solid #f0f2f6;
}

.student-rewards-page .table tbody tr:last-child td {
    border-bottom: 0;
}

.student-rewards-page .student-avatar {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: #edf3ff;
    color: #3569c8;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    flex-shrink: 0;
}

.student-rewards-page .reward-count {
    background: #fff5d9;
    color: #a66b00;
    border-radius: 8px;
    padding: 6px 10px;
    font-weight: 700;
    font-size: 12px;
}

.student-rewards-page .history-item {
    border: 1px solid #edf0f5;
    border-radius: 13px;
    padding: 17px;
    height: 100%;
    transition: .2s ease;
}

.student-rewards-page .history-item:hover {
    border-color: #cbd7ed;
    box-shadow: 0 5px 15px rgba(20, 35, 60, .05);
}

.student-rewards-page .reward-image {
    width: 65px;
    height: 65px;
    object-fit: contain;
    background: #f8f9fc;
    border-radius: 12px;
    padding: 7px;
    flex-shrink: 0;
}

.student-rewards-page .pagination {
    gap: 4px;
}

.student-rewards-page .pagination .page-link {
    border-radius: 8px;
    border: 1px solid #e7eaf0;
    color: #4c5b70;
    min-width: 34px;
    text-align: center;
}

.student-rewards-page .pagination .active .page-link {
    background: #315fba;
    border-color: #315fba;
    color: white;
}

.student-rewards-page .search-box {
    max-width: 410px;
    width: 100%;
}

.student-rewards-page .search-box .form-control {
    border-radius: 9px 0 0 9px;
    border-right: 0;
}

.student-rewards-page .search-box .btn {
    border-radius: 0 9px 9px 0;
}

.student-rewards-page .empty-state {
    padding: 55px 20px;
    text-align: center;
}

.student-rewards-page .empty-icon {
    width: 70px;
    height: 70px;
    margin: 0 auto 15px;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f4f9;
    color: #8491a5;
    font-size: 30px;
}

.student-rewards-page .student-profile {
    background: #f8faff;
    border: 1px solid #e8edf7;
    border-radius: 13px;
    padding: 18px;
}

@media(max-width: 767px) {
    .student-rewards-page .content-card-header {
        padding: 16px;
    }

    .student-rewards-page .search-box {
        max-width: 100%;
    }
}
</style>

<div class="main-wrapper">
<main class="page-content student-rewards-page">

    <!-- PAGE HEADER -->
    <div class="page-heading d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">Student Rewards</h3>
            <p class="text-muted mb-0">
                Monitor students who received rewards from teachers.
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-dark border px-3 py-2">
                <i class="bi bi-eye me-1"></i> Viewing Only
            </span>
        </div>
    </div>


    <!-- STATISTICS -->
    <div class="row g-3 mb-4">

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon text-primary" style="background:#edf3ff;">
                        <i class="bi bi-people"></i>
                    </div>
                    <div>
                        <div class="small text-muted mb-1">Students Rewarded</div>
                        <h3 class="fw-bold mb-0">
                            <?= number_format($totalStudents) ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon text-warning" style="background:#fff5dc;">
                        <i class="bi bi-award"></i>
                    </div>
                    <div>
                        <div class="small text-muted mb-1">Total Rewards Given</div>
                        <h3 class="fw-bold mb-0">
                            <?= number_format($totalRewards) ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon text-success" style="background:#eaf8ef;">
                        <i class="bi bi-person-check"></i>
                    </div>
                    <div>
                        <div class="small text-muted mb-1">Active Reward Teachers</div>
                        <h3 class="fw-bold mb-0">
                            <?= number_format($totalTeachers) ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon text-info" style="background:#e9f7fb;">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div>
                        <div class="small text-muted mb-1">Rewards Today</div>
                        <h3 class="fw-bold mb-0">
                            <?= number_format($todayRewards) ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>

    </div>


    <!-- SELECTED STUDENT HISTORY -->
    <?php if ($selectedStudentId > 0): ?>

        <?php if ($selectedStudent): ?>

            <div class="content-card shadow-sm mb-4">

                <div class="content-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="fw-bold mb-1">
                            <i class="bi bi-award text-warning me-2"></i>
                            Student Reward History
                        </h5>
                        <small class="text-muted">
                            All rewards received by this student
                        </small>
                    </div>

                    <a href="<?= h(paginationUrl([
                        'student_id' => null,
                        'history_page' => null
                    ])) ?>"
                       class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-arrow-left me-1"></i>
                        Back to Students
                    </a>
                </div>

                <div class="card-body p-3 p-md-4">

                    <!-- STUDENT PROFILE -->
                    <div class="student-profile mb-4">

                        <div class="row align-items-center g-3">

                            <div class="col-md-5">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="student-avatar"
                                         style="width:55px;height:55px;font-size:20px;">
                                        <i class="bi bi-person-fill"></i>
                                    </div>

                                    <div>
                                        <div class="small text-muted">Student Name</div>
                                        <h5 class="fw-bold mb-0">
                                            <?= h($selectedStudent['student_name']) ?>
                                        </h5>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="small text-muted">Class / Section</div>
                                <div class="fw-semibold">
                                    <?= h($selectedStudent['class_name'] ?: 'Not specified') ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="small text-muted">Teacher</div>
                                <div class="fw-semibold">
                                    <?= h($selectedStudent['teacher_name']) ?>
                                </div>
                            </div>

                        </div>

                    </div>


                    <!-- HISTORY HEADING -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

                        <div>
                            <h6 class="fw-bold mb-1">Rewards Received</h6>
                            <small class="text-muted">
                                <?= number_format($totalHistory) ?> total reward records
                            </small>
                        </div>

                        <span class="reward-count">
                            <i class="bi bi-award me-1"></i>
                            <?= number_format($totalHistory) ?> Rewards
                        </span>

                    </div>


                    <!-- REWARD HISTORY CARDS -->
                    <?php if (!empty($rewardHistory)): ?>

                        <div class="row g-3">

                            <?php foreach ($rewardHistory as $reward): ?>

                                <div class="col-12 col-md-6 col-xl-4">

                                    <div class="history-item">

                                        <div class="d-flex align-items-center gap-3 mb-3">

                                            <?php if (!empty($reward['image_path'])): ?>

                                                <img
                                                    src="<?= h(rewardImageUrl($reward['image_path'])) ?>"
                                                    class="reward-image"
                                                    alt="<?= h($reward['reward_name']) ?>"
                                                    onerror="this.style.display='none';"
                                                >

                                            <?php else: ?>

                                                <div class="reward-image d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-award fs-2 text-warning"></i>
                                                </div>

                                            <?php endif; ?>

                                            <div class="min-w-0">
                                                <h6 class="fw-bold mb-1">
                                                    <?= h($reward['reward_name']) ?>
                                                </h6>

                                                <span class="badge bg-warning-subtle text-warning-emphasis">
                                                    <?= h(ucfirst($reward['reward_type'])) ?>
                                                </span>
                                            </div>

                                        </div>

                                        <div class="small text-muted mb-2">
                                            <i class="bi bi-book me-1"></i>
                                            <?= h($reward['session_title'] ?: 'Untitled Session') ?>
                                        </div>

                                        <?php if (!empty($reward['session_class'])): ?>
                                            <div class="small text-muted mb-2">
                                                <i class="bi bi-people me-1"></i>
                                                <?= h($reward['session_class']) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($reward['message'])): ?>
                                            <div class="p-2 rounded-3 small mb-3"
                                                 style="background:#f8f9fc;">
                                                <i class="bi bi-chat-left-quote text-primary me-1"></i>
                                                <?= h($reward['message']) ?>
                                            </div>
                                        <?php endif; ?>

                                        <hr class="my-2">

                                        <div class="d-flex justify-content-between align-items-center gap-2">
                                            <div class="small text-muted">
                                                <i class="bi bi-person me-1"></i>
                                                <?= h($reward['teacher_name']) ?>
                                            </div>

                                            <div class="small text-muted text-end">
                                                <?= $reward['displayed_at']
                                                    ? date('M d, Y', strtotime($reward['displayed_at']))
                                                    : 'No date' ?>
                                            </div>
                                        </div>

                                        <div class="small text-muted mt-1">
                                            <i class="bi bi-clock me-1"></i>
                                            <?= $reward['displayed_at']
                                                ? date('h:i A', strtotime($reward['displayed_at']))
                                                : '' ?>
                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        </div>


                        <!-- HISTORY PAGINATION -->
                        <?php if ($totalHistoryPages > 1): ?>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4 pt-3 border-top">

                                <small class="text-muted">
                                    Showing <?= $historyOffset + 1 ?>
                                    to <?= min($historyOffset + $historyPerPage, $totalHistory) ?>
                                    of <?= number_format($totalHistory) ?> rewards
                                </small>

                                <nav aria-label="Reward history pagination">
                                    <ul class="pagination pagination-sm mb-0">

                                        <li class="page-item <?= $historyPage <= 1 ? 'disabled' : '' ?>">
                                            <a class="page-link"
                                               href="<?= h(paginationUrl([
                                                   'history_page' => max(1, $historyPage - 1)
                                               ])) ?>">
                                                <i class="bi bi-chevron-left"></i>
                                            </a>
                                        </li>

                                        <?php
                                        $historyStart = max(1, $historyPage - 2);
                                        $historyEnd = min($totalHistoryPages, $historyPage + 2);
                                        ?>

                                        <?php for ($i = $historyStart; $i <= $historyEnd; $i++): ?>

                                            <li class="page-item <?= $i === $historyPage ? 'active' : '' ?>">
                                                <a class="page-link"
                                                   href="<?= h(paginationUrl([
                                                       'history_page' => $i
                                                   ])) ?>">
                                                    <?= $i ?>
                                                </a>
                                            </li>

                                        <?php endfor; ?>

                                        <li class="page-item <?= $historyPage >= $totalHistoryPages ? 'disabled' : '' ?>">
                                            <a class="page-link"
                                               href="<?= h(paginationUrl([
                                                   'history_page' => min($totalHistoryPages, $historyPage + 1)
                                               ])) ?>">
                                                <i class="bi bi-chevron-right"></i>
                                            </a>
                                        </li>

                                    </ul>
                                </nav>

                            </div>

                        <?php endif; ?>

                    <?php else: ?>

                        <div class="empty-state">
                            <div class="empty-icon">
                                <i class="bi bi-award"></i>
                            </div>
                            <h6 class="fw-bold">No Reward History</h6>
                            <p class="text-muted small mb-0">
                                This student does not have any reward records yet.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>
            </div>

        <?php else: ?>

            <div class="alert alert-warning border-0 shadow-sm">
                <i class="bi bi-exclamation-circle me-2"></i>
                Student not found or no reward records are available.
            </div>

        <?php endif; ?>

    <?php endif; ?>


    <!-- STUDENT TABLE -->
    <div class="content-card shadow-sm">

        <div class="content-card-header">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                <div>
                    <h5 class="fw-bold mb-1">Students with Rewards</h5>
                    <small class="text-muted">
                        View reward activity from all teachers
                    </small>
                </div>

                <form method="GET" action="student_rewards.php"
                      class="search-box">

                    <div class="input-group">

                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search student, class or teacher..."
                            value="<?= h($search) ?>"
                        >

                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-search"></i>
                        </button>

                    </div>

                </form>

            </div>

            <?php if ($search !== ''): ?>
                <div class="mt-3 small text-muted">
                    Search results for:
                    <strong><?= h($search) ?></strong>
                    <a href="student_rewards.php" class="ms-2 text-decoration-none">
                        Clear search
                    </a>
                </div>
            <?php endif; ?>

        </div>


        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>
                    <tr>
                        <th style="width:60px;">#</th>
                        <th>Student</th>
                        <th>Class / Section</th>
                        <th>Teacher</th>
                        <th>Total Rewards</th>
                        <th>Latest Reward</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($students)): ?>

                        <?php foreach ($students as $index => $student): ?>

                            <tr>

                                <td class="text-muted">
                                    <?= $studentOffset + $index + 1 ?>
                                </td>

                                <td>
                                    <div class="d-flex align-items-center gap-2">

                                        <div class="student-avatar">
                                            <?= h(strtoupper(substr($student['student_name'], 0, 1))) ?>
                                        </div>

                                        <div>
                                            <div class="fw-semibold">
                                                <?= h($student['student_name']) ?>
                                            </div>
                                            <small class="text-muted">
                                                Student ID: #<?= (int)$student['id'] ?>
                                            </small>
                                        </div>

                                    </div>
                                </td>

                                <td>
                                    <?= h($student['class_name'] ?: 'Not specified') ?>
                                </td>

                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-person-circle text-muted"></i>
                                        <?= h($student['teacher_name']) ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="reward-count">
                                        <i class="bi bi-award me-1"></i>
                                        <?= number_format($student['total_rewards']) ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="small fw-medium">
                                        <?= $student['latest_reward']
                                            ? date('M d, Y', strtotime($student['latest_reward']))
                                            : 'N/A' ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= $student['latest_reward']
                                            ? date('h:i A', strtotime($student['latest_reward']))
                                            : '' ?>
                                    </small>
                                </td>

                                <td class="text-center">
                                    <a
                                        href="<?= h(paginationUrl([
                                            'student_id' => (int)$student['id'],
                                            'history_page' => 1
                                        ])) ?>"
                                        class="btn btn-sm btn-primary px-3"
                                    >
                                        <i class="bi bi-eye me-1"></i>
                                        View
                                    </a>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7">
                                <div class="empty-state">

                                    <div class="empty-icon">
                                        <i class="bi bi-people"></i>
                                    </div>

                                    <h6 class="fw-bold">No Students Found</h6>

                                    <p class="text-muted small mb-0">
                                        <?php if ($search !== ''): ?>
                                            No students matched your search.
                                        <?php else: ?>
                                            No students have received rewards yet.
                                        <?php endif; ?>
                                    </p>

                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>


        <!-- STUDENT PAGINATION -->
        <?php if ($totalStudentPages > 1): ?>

            <div class="p-3 p-md-4 border-top">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                    <small class="text-muted">
                        Showing
                        <?= $studentOffset + 1 ?>
                        to
                        <?= min($studentOffset + $studentPerPage, $totalStudents) ?>
                        of
                        <?= number_format($totalStudents) ?> students
                    </small>

                    <nav aria-label="Student pagination">

                        <ul class="pagination pagination-sm mb-0">

                            <li class="page-item <?= $studentPage <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link"
                                   href="<?= h(paginationUrl([
                                       'page' => max(1, $studentPage - 1)
                                   ])) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>

                            <?php
                            $studentStart = max(1, $studentPage - 2);
                            $studentEnd = min($totalStudentPages, $studentPage + 2);
                            ?>

                            <?php for ($i = $studentStart; $i <= $studentEnd; $i++): ?>

                                <li class="page-item <?= $i === $studentPage ? 'active' : '' ?>">
                                    <a class="page-link"
                                       href="<?= h(paginationUrl([
                                           'page' => $i
                                       ])) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>

                            <?php endfor; ?>

                            <li class="page-item <?= $studentPage >= $totalStudentPages ? 'disabled' : '' ?>">
                                <a class="page-link"
                                   href="<?= h(paginationUrl([
                                       'page' => min($totalStudentPages, $studentPage + 1)
                                   ])) ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>

                        </ul>

                    </nav>

                </div>

            </div>

        <?php endif; ?>

    </div>

    <div class="text-center mt-4 mb-2">
        <small class="text-muted">
            <i class="bi bi-shield-lock me-1"></i>
            Student reward records are displayed for administrative monitoring only.
        </small>
    </div>

</main>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
