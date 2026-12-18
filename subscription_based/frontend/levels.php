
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

$pageTitle = 'Level Management';
$currentPage = 'levels';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

$levels = [];
$pageError = '';

try {

    $stmt = $pdo->query("
        SELECT
            l.*,
            (
                SELECT COUNT(*)
                FROM level_categories lc
                WHERE lc.level_id = l.id
            ) AS category_count,
            (
                SELECT COUNT(*)
                FROM teaching_materials tm
                INNER JOIN level_categories lc2
                    ON lc2.id = tm.level_category_id
                WHERE lc2.level_id = l.id
            ) AS material_count
        FROM levels l
        ORDER BY l.id ASC
    ");

    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('Level Management: ' . $e->getMessage());
    $pageError = 'Unable to load levels. Please check your database structure.';

}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">
<main class="page-content">

    <!-- HEADER -->

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-1">Level Management</h3>
            <p class="text-secondary mb-0">
                Manage educational levels from Kindergarten to Level 15.
            </p>
        </div>

        <button class="btn btn-primary mt-3 mt-md-0"
                data-bs-toggle="modal"
                data-bs-target="#levelModal"
                id="addLevelButton">

            <i class="bi bi-plus-lg me-1"></i>
            Add New Level

        </button>

    </div>


    <!-- ALERTS -->

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            <?= e($success) ?>
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?= e($error) ?>
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($pageError): ?>
        <div class="alert alert-danger"><?= e($pageError) ?></div>
    <?php endif; ?>


    <!-- STATISTICS -->

    <?php

    $totalLevels = count($levels);
    $activeLevels = 0;
    $inactiveLevels = 0;

    foreach ($levels as $level) {
        if (($level['status'] ?? '') === 'active') {
            $activeLevels++;
        } else {
            $inactiveLevels++;
        }
    }

    ?>

    <div class="row g-3 mb-4">

        <div class="col-12 col-sm-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>
                            <p class="text-secondary small mb-2">Total Levels</p>
                            <h3 class="fw-bold mb-0"><?= $totalLevels ?></h3>
                        </div>

                        <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                            <i class="bi bi-layers fs-4"></i>
                        </div>

                    </div>

                </div>
            </div>

        </div>

        <div class="col-12 col-sm-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>
                            <p class="text-secondary small mb-2">Active Levels</p>
                            <h3 class="fw-bold mb-0"><?= $activeLevels ?></h3>
                        </div>

                        <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">
                            <i class="bi bi-check-circle fs-4"></i>
                        </div>

                    </div>

                </div>
            </div>

        </div>

        <div class="col-12 col-sm-4">

            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center">

                        <div>
                            <p class="text-secondary small mb-2">Inactive Levels</p>
                            <h3 class="fw-bold mb-0"><?= $inactiveLevels ?></h3>
                        </div>

                        <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                            <i class="bi bi-pause-circle fs-4"></i>
                        </div>

                    </div>

                </div>
            </div>

        </div>

    </div>


    <!-- LEVEL TABLE -->

    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

                <div>
                    <h5 class="fw-bold mb-1">Educational Levels</h5>
                    <p class="text-secondary small mb-0">
                        View and manage all registered levels.
                    </p>
                </div>

                <div class="mt-3 mt-md-0" style="min-width:220px">

                    <input type="search"
                           id="levelSearch"
                           class="form-control"
                           placeholder="Search level...">

                </div>

            </div>


            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th style="width:80px">#</th>
                            <th>Level Name</th>
                            <th>Description</th>
                            <th>Categories</th>
                            <th>Materials</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>

                    <tbody id="levelTableBody">

                    <?php if (empty($levels)): ?>

                        <tr>
                            <td colspan="7" class="text-center py-5 text-secondary">
                                <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                No levels found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($levels as $index => $level): ?>

                            <tr class="level-row">

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <div class="fw-semibold level-name">
                                        <?= e($level['level_name']) ?>
                                    </div>
                                </td>

                                <td>
                                    <small class="text-secondary">
                                        <?= e($level['description'] ?? 'No description') ?>
                                    </small>
                                </td>

                                <td>
                                    <span class="badge bg-info-subtle text-info">
                                        <?= (int)$level['category_count'] ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge bg-primary-subtle text-primary">
                                        <?= (int)$level['material_count'] ?>
                                    </span>
                                </td>

                                <td>

                                    <?php if (($level['status'] ?? '') === 'active'): ?>

                                        <span class="badge bg-success-subtle text-success">
                                            Active
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-secondary-subtle text-secondary">
                                            Inactive
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td class="text-end">

                                    <div class="dropdown">

                                        <button class="btn btn-light btn-sm border"
                                                data-bs-toggle="dropdown">
                                            <i class="bi bi-three-dots"></i>
                                        </button>

                                        <ul class="dropdown-menu dropdown-menu-end">

                                            <li>
                                                <button class="dropdown-item edit-level"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#levelModal"
                                                        data-id="<?= (int)$level['id'] ?>"
                                                        data-name="<?= e($level['level_name']) ?>"
                                                        data-description="<?= e($level['description'] ?? '') ?>">

                                                    <i class="bi bi-pencil me-2"></i>
                                                    Edit Level

                                                </button>
                                            </li>

                                            <li>
                                                <form method="POST"
                                                      action="../backend/level_process.php">

                                                    <input type="hidden" name="csrf_token"
                                                           value="<?= e($_SESSION['csrf_token']) ?>">

                                                    <input type="hidden" name="level_id"
                                                           value="<?= (int)$level['id'] ?>">

                                                    <input type="hidden" name="action"
                                                           value="toggle">

                                                    <button class="dropdown-item">

                                                        <i class="bi bi-arrow-repeat me-2"></i>

                                                        <?= ($level['status'] ?? '') === 'active'
                                                            ? 'Deactivate Level'
                                                            : 'Activate Level' ?>

                                                    </button>

                                                </form>
                                            </li>

                                            <li><hr class="dropdown-divider"></li>

                                            <li>

                                                <button class="dropdown-item text-danger delete-level"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteLevelModal"
                                                        data-id="<?= (int)$level['id'] ?>"
                                                        data-name="<?= e($level['level_name']) ?>">

                                                    <i class="bi bi-trash me-2"></i>
                                                    Delete Level

                                                </button>

                                            </li>

                                        </ul>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        <tr id="noLevelResults" class="d-none">
                            <td colspan="7" class="text-center text-secondary py-4">
                                No matching levels found.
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


<?php include __DIR__ . '/modal/level_modal.php'; ?>


<script>

document.addEventListener('DOMContentLoaded', function () {

    const addButton = document.getElementById('addLevelButton');

    addButton.addEventListener('click', function () {
        document.getElementById('levelModalTitle').textContent = 'Add New Level';
        document.getElementById('levelForm').reset();
        document.getElementById('levelAction').value = 'add';
        document.getElementById('levelId').value = '';
    });


    document.querySelectorAll('.edit-level').forEach(button => {

        button.addEventListener('click', function () {

            document.getElementById('levelModalTitle').textContent = 'Edit Level';

            document.getElementById('levelAction').value = 'edit';
            document.getElementById('levelId').value = this.dataset.id;
            document.getElementById('levelName').value = this.dataset.name;
            document.getElementById('levelDescription').value = this.dataset.description;

        });

    });


    document.querySelectorAll('.delete-level').forEach(button => {

        button.addEventListener('click', function () {

            document.getElementById('deleteLevelId').value = this.dataset.id;
            document.getElementById('deleteLevelName').textContent = this.dataset.name;

        });

    });


    // SEARCH

    const search = document.getElementById('levelSearch');
    const rows = document.querySelectorAll('.level-row');
    const noResults = document.getElementById('noLevelResults');

    search.addEventListener('input', function () {

        const keyword = this.value.toLowerCase();
        let count = 0;

        rows.forEach(row => {

            const show = row.textContent.toLowerCase().includes(keyword);

            row.classList.toggle('d-none', !show);

            if (show) count++;

        });

        if (noResults) {
            noResults.classList.toggle('d-none', count !== 0);
        }

    });

});

</script>

