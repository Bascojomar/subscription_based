<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

$user = currentUser();
$isAdmin = isAdmin();
$isTeacher = isTeacher();

if (!$isAdmin && !$isTeacher) {
    http_response_code(403);
    exit('403 - Unauthorized Access');
}

$pageTitle = 'Student Rewards';
$currentPage = 'rewards';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$flash = $_SESSION['reward_flash'] ?? null;
unset($_SESSION['reward_flash']);

function rewardImageUrl($path)
{
    return '../' . ltrim($path, '/');
}

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* =====================================================
   ADMIN DATA
===================================================== */

$assets = [];
$adminStats = [
    'total' => 0,
    'active' => 0,
    'inactive' => 0,
    'used' => 0
];

if ($isAdmin) {

    $stmt = $pdo->query("
        SELECT
            ra.*,
            u.full_name AS uploader_name,
            COUNT(DISTINCT re.id) AS usage_count
        FROM reward_assets ra
        LEFT JOIN users u ON u.id = ra.uploaded_by
        LEFT JOIN reward_events re ON re.reward_asset_id = ra.id
        GROUP BY ra.id
        ORDER BY ra.created_at DESC
    ");

    $assets = $stmt->fetchAll();

    $adminStats['total'] = count($assets);

    foreach ($assets as $asset) {
        if ($asset['status'] === 'active') {
            $adminStats['active']++;
        } else {
            $adminStats['inactive']++;
        }

        if ((int)$asset['usage_count'] > 0) {
            $adminStats['used']++;
        }
    }
}

/* =====================================================
   TEACHER DATA
===================================================== */

$students = [];
$sessions = [];
$activeRewardStudents = [];
$rewardAssets = [];
$events = [];

$selectedSessionId = 0;

$totalStudents = 0;
$activeStudents = 0;
$totalRewards = 0;

$studentPage = max(1, (int)($_GET['student_page'] ?? 1));
$historyPage = max(1, (int)($_GET['history_page'] ?? 1));

$perPage = 10;

$studentOffset = ($studentPage - 1) * $perPage;
$historyOffset = ($historyPage - 1) * $perPage;

$totalStudentPages = 1;
$totalHistoryPages = 1;
$totalHistory = 0;

if ($isTeacher) {

    /* STUDENT COUNTS */

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_students,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_students
        FROM reward_students
        WHERE teacher_id = ?
    ");

    $stmt->execute([$user['id']]);
    $studentCounts = $stmt->fetch();

    $totalStudents = (int)($studentCounts['total_students'] ?? 0);
    $activeStudents = (int)($studentCounts['active_students'] ?? 0);

    $totalStudentPages = max(1, (int)ceil($totalStudents / $perPage));

    if ($studentPage > $totalStudentPages) {
        $studentPage = $totalStudentPages;
        $studentOffset = ($studentPage - 1) * $perPage;
    }

    /* TOTAL REWARDS */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM reward_events re
        INNER JOIN reward_sessions rs ON rs.id = re.session_id
        WHERE rs.teacher_id = ?
    ");

    $stmt->execute([$user['id']]);
    $totalRewards = (int)$stmt->fetchColumn();

    /* PAGINATED STUDENTS */

    $stmt = $pdo->prepare("
        SELECT
            s.*,
            (
                SELECT COUNT(*)
                FROM reward_events re
                INNER JOIN reward_sessions rs ON rs.id = re.session_id
                WHERE re.student_id = s.id
                  AND rs.teacher_id = s.teacher_id
            ) AS reward_count
        FROM reward_students s
        WHERE s.teacher_id = ?
        ORDER BY s.student_name ASC
        LIMIT $perPage OFFSET $studentOffset
    ");

    /* ALL ACTIVE STUDENTS FOR GIVE REWARD MODAL */

    $stmt = $pdo->prepare("
        SELECT id, student_name, class_name
        FROM reward_students
        WHERE teacher_id = ?
        AND status = 'active'
        ORDER BY student_name ASC
    ");

    $stmt->execute([$user['id']]);
    $activeRewardStudents = $stmt->fetchAll();

    $stmt->execute([$user['id']]);
    $students = $stmt->fetchAll();

    /* REWARD SESSIONS */

    $stmt = $pdo->prepare("
        SELECT *
        FROM reward_sessions
        WHERE teacher_id = ?
        ORDER BY created_at DESC
    ");

    $stmt->execute([$user['id']]);
    $sessions = $stmt->fetchAll();

    /* SELECTED SESSION */

    if (!empty($sessions)) {

        $requestedSessionId = (int)($_GET['session_id'] ?? 0);

        foreach ($sessions as $session) {
            if ((int)$session['id'] === $requestedSessionId) {
                $selectedSessionId = $requestedSessionId;
                break;
            }
        }

        if (!$selectedSessionId) {
            $selectedSessionId = (int)$sessions[0]['id'];
        }
    }

    /* ACTIVE REWARD ASSETS */

    $stmt = $pdo->query("
        SELECT *
        FROM reward_assets
        WHERE status = 'active'
        ORDER BY reward_type, reward_name
    ");

    $rewardAssets = $stmt->fetchAll();

    /* REWARD HISTORY COUNT */

    if ($selectedSessionId) {

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM reward_events re
            INNER JOIN reward_sessions rs ON rs.id = re.session_id
            WHERE rs.id = ?
              AND rs.teacher_id = ?
        ");

        $stmt->execute([$selectedSessionId, $user['id']]);
        $totalHistory = (int)$stmt->fetchColumn();

        $totalHistoryPages = max(1, (int)ceil($totalHistory / $perPage));

        if ($historyPage > $totalHistoryPages) {
            $historyPage = $totalHistoryPages;
            $historyOffset = ($historyPage - 1) * $perPage;
        }

        /* PAGINATED HISTORY */

        $stmt = $pdo->prepare("
            SELECT
                re.*,
                ra.reward_name,
                ra.reward_type,
                ra.image_path,
                s.student_name
            FROM reward_events re
            INNER JOIN reward_sessions rs ON rs.id = re.session_id
            INNER JOIN reward_assets ra ON ra.id = re.reward_asset_id
            LEFT JOIN reward_students s ON s.id = re.student_id
            WHERE rs.id = ?
              AND rs.teacher_id = ?
            ORDER BY re.displayed_at DESC
            LIMIT $perPage OFFSET $historyOffset
        ");

        $stmt->execute([$selectedSessionId, $user['id']]);
        $events = $stmt->fetchAll();
    }
}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
?>

<div class="main-wrapper">
<main class="page-content">

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">
                <?= $isAdmin ? 'Rewards Management' : 'Student Rewards' ?>
            </h3>
            <p class="text-muted mb-0">
                <?= $isAdmin
                    ? 'Manage reward assets for teachers.'
                    : 'Manage students and track their rewards.' ?>
            </p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type'] ?? 'info') ?> alert-dismissible fade show">
            <?= h($flash['message'] ?? '') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>


    <!-- =================================================
         ADMIN VIEW
    ================================================== -->

    <?php if ($isAdmin): ?>

        <div class="row g-3 mb-4">

            <?php
            $adminCards = [
                ['Total Rewards', $adminStats['total'], 'bi-gift', 'primary'],
                ['Active Rewards', $adminStats['active'], 'bi-check-circle', 'success'],
                ['Inactive Rewards', $adminStats['inactive'], 'bi-pause-circle', 'secondary'],
                ['Rewards Used', $adminStats['used'], 'bi-star', 'warning']
            ];
            ?>

            <?php foreach ($adminCards as $card): ?>
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <div class="text-muted small"><?= h($card[0]) ?></div>
                                    <h3 class="fw-bold mb-0"><?= (int)$card[1] ?></h3>
                                </div>
                                <i class="bi <?= h($card[2]) ?> fs-2 text-<?= h($card[3]) ?>"></i>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

        </div>

        <!-- ADD REWARD -->

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">Add New Reward</h5>
            </div>

            <div class="card-body">

                <form action="../backend/reward_asset_process.php"
                      method="POST"
                      enctype="multipart/form-data">

                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="add">

                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="form-label">Reward Name</label>
                            <input type="text" name="reward_name"
                                   class="form-control" maxlength="100" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Reward Type</label>
                            <select name="reward_type" class="form-select" required>
                                <option value="">Select Type</option>
                                <option value="star">Star</option>
                                <option value="sticker">Sticker</option>
                                <option value="trophy">Trophy</option>
                                <option value="badge">Badge</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">Reward Image</label>
                            <input type="file" name="reward_image"
                                   class="form-control"
                                   accept=".jpg,.jpeg,.png,.webp" required>
                            <small class="text-muted">JPG, PNG, WEBP. Maximum 2MB.</small>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="col-12">
                            <button class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i> Add Reward
                            </button>
                        </div>

                    </div>
                </form>

            </div>
        </div>


        <!-- REWARD ASSETS -->

        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">Reward Assets</h5>
            </div>

            <div class="card-body">

                <?php if (empty($assets)): ?>

                    <div class="text-center py-5">
                        <i class="bi bi-gift display-4 text-muted"></i>
                        <p class="text-muted mt-2">No reward assets available.</p>
                    </div>

                <?php else: ?>

                    <div class="row g-3">

                        <?php foreach ($assets as $asset): ?>

                            <div class="col-xl-3 col-lg-4 col-md-6">

                                <div class="card h-100 shadow-sm">

                                    <div class="bg-light text-center p-3">
                                        <img src="<?= h(rewardImageUrl($asset['image_path'])) ?>"
                                             style="width:120px;height:120px;object-fit:contain;"
                                             alt="<?= h($asset['reward_name']) ?>">
                                    </div>

                                    <div class="card-body">

                                        <div class="d-flex justify-content-between gap-2">
                                            <h6 class="fw-bold"><?= h($asset['reward_name']) ?></h6>
                                            <span class="badge bg-<?= $asset['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                <?= h(ucfirst($asset['status'])) ?>
                                            </span>
                                        </div>

                                        <p class="small text-muted mb-2">
                                            <?= h(ucfirst($asset['reward_type'])) ?>
                                            · Used <?= (int)$asset['usage_count'] ?> time(s)
                                        </p>

                                        <p class="small text-muted">
                                            <?= h($asset['description'] ?? '') ?>
                                        </p>

                                        <hr>

                                        <form action="../backend/reward_asset_process.php"
                                              method="POST"
                                              enctype="multipart/form-data">

                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="action" value="edit">
                                            <input type="hidden" name="asset_id" value="<?= (int)$asset['id'] ?>">

                                            <label class="form-label small">Reward Name</label>
                                            <input type="text" name="reward_name"
                                                   class="form-control form-control-sm mb-2"
                                                   value="<?= h($asset['reward_name']) ?>" required>

                                            <label class="form-label small">Reward Type</label>
                                            <select name="reward_type" class="form-select form-select-sm mb-2">
                                                <?php foreach (['star','sticker','trophy','badge','other'] as $type): ?>
                                                    <option value="<?= h($type) ?>"
                                                        <?= $asset['reward_type'] === $type ? 'selected' : '' ?>>
                                                        <?= h(ucfirst($type)) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <label class="form-label small">Description</label>
                                            <textarea name="description"
                                                      class="form-control form-control-sm mb-2"
                                                      rows="2"><?= h($asset['description'] ?? '') ?></textarea>

                                            <label class="form-label small">Replace Image</label>
                                            <input type="file" name="reward_image"
                                                   class="form-control form-control-sm mb-3"
                                                   accept=".jpg,.jpeg,.png,.webp">

                                            <button class="btn btn-primary btn-sm w-100">
                                                <i class="bi bi-save me-1"></i> Save Changes
                                            </button>
                                        </form>

                                        <div class="d-flex gap-2 mt-2">

                                            <form action="../backend/reward_asset_process.php"
                                                  method="POST" class="flex-fill">
                                                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="asset_id" value="<?= (int)$asset['id'] ?>">

                                                <button class="btn btn-outline-secondary btn-sm w-100">
                                                    <?= $asset['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                                </button>
                                            </form>

                                            <form action="../backend/reward_asset_process.php"
                                                  method="POST" class="flex-fill"
                                                  onsubmit="return confirm('Delete this reward?')">

                                                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="asset_id" value="<?= (int)$asset['id'] ?>">

                                                <button class="btn btn-outline-danger btn-sm w-100">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </form>

                                        </div>

                                    </div>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>
        </div>

    <?php endif; ?>


    <!-- =================================================
         TEACHER VIEW
    ================================================== -->

    <?php if ($isTeacher): ?>

        <!-- SUMMARY CARDS -->

        <div class="row g-3 mb-4">

            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Total Students</div>
                            <h3 class="fw-bold mb-0"><?= $totalStudents ?></h3>
                        </div>
                        <i class="bi bi-people fs-1 text-primary"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-muted small">Total Rewards Given</div>
                            <h3 class="fw-bold mb-0"><?= $totalRewards ?></h3>
                        </div>
                        <i class="bi bi-gift fs-1 text-success"></i>
                    </div>
                </div>
            </div>

        </div>


        <!-- QUICK ACTIONS -->

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">Quick Actions</h5>
            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-md-3 col-6">
                        <button type="button"
                                class="btn btn-outline-primary w-100 py-3"
                                data-bs-toggle="modal"
                                data-bs-target="#addStudentModal">
                            <i class="bi bi-person-plus fs-3 d-block mb-2"></i>
                            Add Student
                        </button>
                    </div>

                    <div class="col-md-3 col-6">
                        <button type="button"
                                class="btn btn-outline-success w-100 py-3"
                                data-bs-toggle="modal"
                                data-bs-target="#giveRewardModal">
                            <i class="bi bi-gift fs-3 d-block mb-2"></i>
                            Give a Reward
                        </button>
                    </div>

                    <div class="col-md-3 col-6">
                        <button type="button"
                                class="btn btn-outline-warning w-100 py-3"
                                data-bs-toggle="modal"
                                data-bs-target="#rewardSessionModal">
                            <i class="bi bi-calendar-plus fs-3 d-block mb-2"></i>
                            Reward Session
                        </button>
                    </div>

                    <div class="col-md-3 col-6">
                        <button type="button"
                                class="btn btn-outline-info w-100 py-3"
                                data-bs-toggle="modal"
                                data-bs-target="#myStudentsModal">
                            <i class="bi bi-people fs-3 d-block mb-2"></i>
                            My Students
                        </button>
                    </div>

                </div>

            </div>
        </div>


        <!-- SESSION SELECTOR -->

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body">

                <form method="GET" action="rewards.php" class="row align-items-end g-2">

                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Selected Reward Session</label>

                        <select name="session_id" class="form-select">
                            <?php if (empty($sessions)): ?>
                                <option value="">No sessions available</option>
                            <?php else: ?>
                                <?php foreach ($sessions as $session): ?>
                                    <option value="<?= (int)$session['id'] ?>"
                                        <?= $selectedSessionId === (int)$session['id'] ? 'selected' : '' ?>>
                                        <?= h($session['session_title'] ?: 'Untitled Session') ?>
                                        <?= !empty($session['class_name']) ? ' - ' . h($session['class_name']) : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <button class="btn btn-primary w-100">
                            <i class="bi bi-arrow-repeat me-1"></i> Load Session
                        </button>
                    </div>

                </form>

            </div>
        </div>


        <!-- REWARD HISTORY -->

        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">Reward History</h5>
                <span class="badge bg-primary"><?= $totalHistory ?> Records</span>
            </div>

            <div class="card-body">

                <?php if (!$selectedSessionId): ?>

                    <div class="text-center py-4">
                        <i class="bi bi-calendar-x display-5 text-muted"></i>
                        <p class="text-muted mt-2">Create a reward session first.</p>
                    </div>

                <?php elseif (empty($events)): ?>

                    <div class="text-center py-4">
                        <i class="bi bi-gift display-5 text-muted"></i>
                        <p class="text-muted mt-2">No rewards given in this session yet.</p>
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>
                                <tr>
                                    <th>Reward</th>
                                    <th>Student</th>
                                    <th>Message</th>
                                    <th>Date</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($events as $event): ?>

                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <img src="<?= h(rewardImageUrl($event['image_path'])) ?>"
                                                     style="width:42px;height:42px;object-fit:contain;"
                                                     alt="">

                                                <div>
                                                    <div class="fw-semibold"><?= h($event['reward_name']) ?></div>
                                                    <small class="text-muted"><?= h(ucfirst($event['reward_type'])) ?></small>
                                                </div>
                                            </div>
                                        </td>

                                        <td><?= h($event['student_name'] ?? 'Unknown Student') ?></td>

                                        <td><?= h($event['message'] ?? '') ?></td>

                                        <td class="small text-muted">
                                            <?= !empty($event['displayed_at'])
                                                ? date('M d, Y h:i A', strtotime($event['displayed_at']))
                                                : '-' ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- HISTORY PAGINATION -->

                    <?php if ($totalHistoryPages > 1): ?>

                        <nav class="mt-3">
                            <ul class="pagination justify-content-end mb-0">

                                <li class="page-item <?= $historyPage <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link"
                                       href="?session_id=<?= $selectedSessionId ?>&student_page=<?= $studentPage ?>&history_page=<?= max(1, $historyPage - 1) ?>">
                                        Previous
                                    </a>
                                </li>

                                <?php for ($p = 1; $p <= $totalHistoryPages; $p++): ?>
                                    <li class="page-item <?= $historyPage === $p ? 'active' : '' ?>">
                                        <a class="page-link"
                                           href="?session_id=<?= $selectedSessionId ?>&student_page=<?= $studentPage ?>&history_page=<?= $p ?>">
                                            <?= $p ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <li class="page-item <?= $historyPage >= $totalHistoryPages ? 'disabled' : '' ?>">
                                    <a class="page-link"
                                       href="?session_id=<?= $selectedSessionId ?>&student_page=<?= $studentPage ?>&history_page=<?= min($totalHistoryPages, $historyPage + 1) ?>">
                                        Next
                                    </a>
                                </li>

                            </ul>
                        </nav>

                    <?php endif; ?>

                <?php endif; ?>

            </div>
        </div>


        <!-- MODAL FILES -->

        <?php include __DIR__ . '/modal/add_student_modal.php'; ?>
        <?php include __DIR__ . '/modal/my_students_modal.php'; ?>
        <?php include __DIR__ . '/modal/reward_session_modal.php'; ?>
        <?php include __DIR__ . '/modal/give_reward_modal.php'; ?>

    <?php endif; ?>

</div>
</main>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>