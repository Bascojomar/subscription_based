
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

$user = currentUser();

$isAdmin = isAdmin();
$isTeacher = isTeacher();

if (!$isAdmin && !$isTeacher) {
    http_response_code(403);
    exit('Unauthorized access.');
}

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';

$userName = $user['full_name'] ?? 'User';
$userEmail = $user['email'] ?? '';

$stats = [
    'teachers' => 0,
    'subscriptions' => 0,
    'materials' => 0,
    'rewards' => 0,
    'books' => 0,
    'levels' => 0,
    'rewards_given' => 0
];

try {

    if ($isAdmin) {

        // TOTAL TEACHERS
        $stmt = $pdo->query("
            SELECT COUNT(*)
            FROM users
            WHERE role = 'teacher'
            AND status = 'active'
        ");
        $stats['teachers'] = (int) $stmt->fetchColumn();

        // ACTIVE SUBSCRIPTIONS
        $stmt = $pdo->query("
            SELECT COUNT(*)
            FROM teacher_subscriptions
            WHERE status = 'active'
            AND (end_date IS NULL OR end_date >= NOW())
        ");
        $stats['subscriptions'] = (int) $stmt->fetchColumn();

        // PUBLISHED TEACHING MATERIALS
        $stmt = $pdo->query("
            SELECT COUNT(*)
            FROM teaching_materials
            WHERE status = 'published'
        ");
        $stats['materials'] = (int) $stmt->fetchColumn();

        // ACTIVE REWARD ASSETS
        $stmt = $pdo->query("
            SELECT COUNT(*)
            FROM reward_assets
            WHERE status = 'active'
        ");
        $stats['rewards'] = (int) $stmt->fetchColumn();

    }

    if ($isTeacher) {

        $teacherId = (int) $user['id'];

        // ACCESSIBLE LEVELS
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT level_id)
            FROM teacher_level_access
            WHERE teacher_id = ?
            AND (expires_at IS NULL OR expires_at >= NOW())
        ");
        $stmt->execute([$teacherId]);

        $stats['levels'] = (int) $stmt->fetchColumn();

        // REWARDS GIVEN
        $stmt = $pdo->prepare("
            SELECT COUNT(re.id)
            FROM reward_events re
            INNER JOIN reward_sessions rs
                ON rs.id = re.session_id
            WHERE rs.teacher_id = ?
        ");
        $stmt->execute([$teacherId]);

        $stats['rewards_given'] = (int) $stmt->fetchColumn();

    }

} catch (PDOException $e) {

    error_log('Dashboard statistics error: ' . $e->getMessage());

    $dashboardError = 'Unable to load dashboard statistics. Please check your database configuration.';

}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">

    <main class="page-content">

        <?php if (isset($dashboardError)): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= htmlspecialchars($dashboardError) ?>
            </div>
        <?php endif; ?>


        <?php if ($isAdmin): ?>

            <!-- ADMIN DASHBOARD HEADER -->

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

                <div>
                    <h3 class="fw-bold mb-1">Dashboard Overview</h3>

                    <p class="text-secondary mb-0">
                        Welcome back, <?= htmlspecialchars($userName) ?>!
                        Here's your platform overview.
                    </p>
                </div>

                <div class="text-secondary small mt-3 mt-md-0">
                    <i class="bi bi-calendar3 me-1"></i>
                    <?= date('F d, Y') ?>
                </div>

            </div>


            <!-- ADMIN STATISTICS -->

            <div class="row g-4 mb-4">

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <p class="text-secondary small mb-2">
                                        Total Teachers
                                    </p>

                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($stats['teachers']) ?>
                                    </h3>
                                </div>

                                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                                    <i class="bi bi-people fs-4"></i>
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
                                    <p class="text-secondary small mb-2">
                                        Active Subscriptions
                                    </p>

                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($stats['subscriptions']) ?>
                                    </h3>
                                </div>

                                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
                                    <i class="bi bi-credit-card fs-4"></i>
                                </div>

                            </div>

                            <small class="text-secondary d-block mt-3">
                                Currently active subscriptions
                            </small>

                        </div>
                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <p class="text-secondary small mb-2">
                                        Teaching Materials
                                    </p>

                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($stats['materials']) ?>
                                    </h3>
                                </div>

                                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                                    <i class="bi bi-journal-bookmark fs-4"></i>
                                </div>

                            </div>

                            <small class="text-secondary d-block mt-3">
                                Published learning materials
                            </small>

                        </div>
                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <p class="text-secondary small mb-2">
                                        Reward Assets
                                    </p>

                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($stats['rewards']) ?>
                                    </h3>
                                </div>

                                <div class="rounded-3 bg-info bg-opacity-10 text-info p-3">
                                    <i class="bi bi-trophy fs-4"></i>
                                </div>

                            </div>

                            <small class="text-secondary d-block mt-3">
                                Active classroom rewards
                            </small>

                        </div>
                    </div>
                </div>

            </div>


            <!-- ADMIN LOWER SECTION -->

            <div class="row g-4">

                <div class="col-12 col-xl-8">

                    <div class="card border-0 shadow-sm h-100">

                        <div class="card-body p-4">

                            <h5 class="fw-bold mb-1">
                                Platform Management
                            </h5>

                            <p class="text-secondary small mb-4">
                                Manage the main features of your teaching platform.
                            </p>


                            <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-3">

                                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                                    <i class="bi bi-people fs-4"></i>
                                </div>

                                <div>
                                    <h6 class="fw-semibold mb-1">
                                        Teacher Management
                                    </h6>

                                    <p class="text-secondary small mb-0">
                                        Manage teacher accounts and registrations.
                                    </p>
                                </div>

                            </div>


                            <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-3">

                                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
                                    <i class="bi bi-book fs-4"></i>
                                </div>

                                <div>
                                    <h6 class="fw-semibold mb-1">
                                        Digital Teaching Library
                                    </h6>

                                    <p class="text-secondary small mb-0">
                                        Upload and organize books and learning materials.
                                    </p>
                                </div>

                            </div>


                            <div class="d-flex align-items-center gap-3">

                                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                                    <i class="bi bi-credit-card fs-4"></i>
                                </div>

                                <div>
                                    <h6 class="fw-semibold mb-1">
                                        Subscription Management
                                    </h6>

                                    <p class="text-secondary small mb-0">
                                        Manage teacher subscriptions and access.
                                    </p>
                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <div class="col-12 col-xl-4">

                    <div class="card border-0 shadow-sm h-100">

                        <div class="card-body p-4">

                            <h5 class="fw-bold mb-4">
                                Administrator Profile
                            </h5>

                            <div class="text-center py-3">

                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center mx-auto mb-3"
                                     style="width:80px;height:80px;font-size:30px;font-weight:700;">

                                    <?= strtoupper(substr($userName, 0, 1)) ?>

                                </div>

                                <h5 class="fw-bold mb-1">
                                    <?= htmlspecialchars($userName) ?>
                                </h5>

                                <p class="text-secondary small mb-3">
                                    <?= htmlspecialchars($userEmail) ?>
                                </p>

                                <span class="badge bg-primary-subtle text-primary px-3 py-2">
                                    Administrator
                                </span>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


        <?php elseif ($isTeacher): ?>


            <!-- TEACHER DASHBOARD HEADER -->

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

                <div>
                    <h3 class="fw-bold mb-1">
                        My Dashboard
                    </h3>

                    <p class="text-secondary mb-0">
                        Welcome back, <?= htmlspecialchars($userName) ?>!
                        Ready for your next lesson?
                    </p>
                </div>

                <div class="text-secondary small mt-3 mt-md-0">
                    <i class="bi bi-calendar3 me-1"></i>
                    <?= date('F d, Y') ?>
                </div>

            </div>


            <!-- TEACHER STATISTICS -->

            <div class="row g-4 mb-4">

                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <p class="text-secondary small mb-2">
                                        Accessible Levels
                                    </p>

                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($stats['levels']) ?>
                                    </h3>
                                </div>

                                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                                    <i class="bi bi-layers fs-4"></i>
                                </div>

                            </div>

                            <small class="text-secondary d-block mt-3">
                                Levels granted to your account
                            </small>

                        </div>
                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <p class="text-secondary small mb-2">
                                        Rewards Given
                                    </p>

                                    <h3 class="fw-bold mb-0">
                                        <?= number_format($stats['rewards_given']) ?>
                                    </h3>
                                </div>

                                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                                    <i class="bi bi-trophy fs-4"></i>
                                </div>

                            </div>

                            <small class="text-secondary d-block mt-3">
                                Total rewards given to students
                            </small>

                        </div>
                    </div>
                </div>


                <div class="col-12 col-sm-6 col-xl-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <div>
                                    <p class="text-secondary small mb-2">
                                        Account Status
                                    </p>

                                    <h5 class="fw-bold mb-0 text-success">
                                        <?= ucfirst(htmlspecialchars($user['status'] ?? 'active')) ?>
                                    </h5>
                                </div>

                                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
                                    <i class="bi bi-person-check fs-4"></i>
                                </div>

                            </div>

                            <small class="text-secondary d-block mt-3">
                                Your account information
                            </small>

                        </div>
                    </div>
                </div>

            </div>


            <!-- TEACHER QUICK ACCESS -->

            <div class="card border-0 shadow-sm mb-4">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-1">
                        Your Teaching Resources
                    </h5>

                    <p class="text-secondary small mb-4">
                        Quickly access your teaching tools.
                    </p>

                    <div class="row g-3">

                        <div class="col-12 col-md-6">

                            <div class="border rounded-3 p-4 h-100">

                                <div class="text-primary mb-3">
                                    <i class="bi bi-book-half fs-2"></i>
                                </div>

                                <h6 class="fw-bold">
                                    Digital Teaching Library
                                </h6>

                                <p class="text-secondary small">
                                    Browse books and learning materials.
                                </p>

                                <a href="library.php" class="btn btn-primary btn-sm">
                                    Browse Library
                                    <i class="bi bi-arrow-right ms-1"></i>
                                </a>

                            </div>

                        </div>


                        <div class="col-12 col-md-6">

                            <div class="border rounded-3 p-4 h-100">

                                <div class="text-warning mb-3">
                                    <i class="bi bi-trophy fs-2"></i>
                                </div>

                                <h6 class="fw-bold">
                                    Student Rewards
                                </h6>

                                <p class="text-secondary small">
                                    Access interactive stars, stickers, and trophies.
                                </p>

                                <a href="rewards.php" class="btn btn-outline-primary btn-sm">
                                    View Rewards
                                    <i class="bi bi-arrow-right ms-1"></i>
                                </a>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- TEACHER PROFILE -->

            <div class="card border-0 shadow-sm">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">
                        My Account
                    </h5>

                    <div class="d-flex align-items-center gap-3">

                        <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center"
                             style="width:55px;height:55px;font-size:22px;font-weight:700;">

                            <?= strtoupper(substr($userName, 0, 1)) ?>

                        </div>

                        <div>

                            <h6 class="fw-bold mb-1">
                                <?= htmlspecialchars($userName) ?>
                            </h6>

                            <p class="text-secondary small mb-1">
                                <?= htmlspecialchars($userEmail) ?>
                            </p>

                            <span class="badge bg-success">
                                Teacher Account
                            </span>

                        </div>

                    </div>

                </div>

            </div>


        <?php endif; ?>


        <!-- FOOTER -->

        <div class="text-center mt-5 mb-3">

            <small class="text-secondary">
                &copy; <?= date('Y') ?> Subscription Based.
                All rights reserved.
            </small>

        </div>

    </main>

</div>
