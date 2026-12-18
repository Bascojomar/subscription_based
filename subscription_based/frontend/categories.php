
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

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

$pageTitle = 'Book Categories';
$currentPage = 'categories';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function categoryEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

$levels = [];
$categories = [];
$pageError = '';

try {

    // GET LEVELS
    $stmt = $pdo->query("
        SELECT id, level_name
        FROM levels
        ORDER BY id ASC
    ");

    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // GET CATEGORIES
    $stmt = $pdo->query("
        SELECT
            lc.*,
            l.level_name,
            (
                SELECT COUNT(*)
                FROM teaching_materials tm
                WHERE tm.level_category_id = lc.id
            ) AS material_count
        FROM level_categories lc
        INNER JOIN levels l ON l.id = lc.level_id
        ORDER BY l.id ASC, lc.id DESC
    ");

    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {

    error_log('Categories Error: ' . $e->getMessage());
    $pageError = 'Unable to load categories. Please check your database structure.';

}

$totalCategories = count($categories);
$activeCategories = 0;
$inactiveCategories = 0;

foreach ($categories as $category) {

    if ($category['status'] === 'active') {
        $activeCategories++;
    } else {
        $inactiveCategories++;
    }

}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">

    <main class="page-content">

        <!-- PAGE HEADER -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

            <div>
                <h3 class="fw-bold mb-1">Book Categories</h3>

                <p class="text-secondary mb-0">
                    Organize learning materials under each educational level.
                </p>
            </div>

            <button class="btn btn-primary mt-3 mt-md-0"
                    data-bs-toggle="modal"
                    data-bs-target="#categoryModal"
                    id="addCategoryButton">

                <i class="bi bi-plus-lg me-1"></i>
                Add Category

            </button>

        </div>


        <!-- ALERTS -->
        <?php if ($success): ?>

            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>

                <?= categoryEscape($success) ?>

                <button class="btn-close" data-bs-dismiss="alert"></button>
            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>

                <?= categoryEscape($error) ?>

                <button class="btn-close" data-bs-dismiss="alert"></button>
            </div>

        <?php endif; ?>


        <?php if ($pageError): ?>

            <div class="alert alert-danger">
                <?= categoryEscape($pageError) ?>
            </div>

        <?php endif; ?>


        <!-- STATISTICS -->
        <div class="row g-4 mb-4">

            <div class="col-12 col-sm-4">

                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>
                                <p class="text-secondary small mb-2">
                                    Total Categories
                                </p>

                                <h3 class="fw-bold mb-0">
                                    <?= number_format($totalCategories) ?>
                                </h3>
                            </div>

                            <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">
                                <i class="bi bi-collection fs-4"></i>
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
                                <p class="text-secondary small mb-2">
                                    Active Categories
                                </p>

                                <h3 class="fw-bold mb-0">
                                    <?= number_format($activeCategories) ?>
                                </h3>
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
                                <p class="text-secondary small mb-2">
                                    Inactive Categories
                                </p>

                                <h3 class="fw-bold mb-0">
                                    <?= number_format($inactiveCategories) ?>
                                </h3>
                            </div>

                            <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">
                                <i class="bi bi-pause-circle fs-4"></i>
                            </div>

                        </div>

                    </div>
                </div>

            </div>

        </div>


        <!-- CATEGORY TABLE -->
        <div class="card border-0 shadow-sm">

            <div class="card-body p-4">

                <div class="mb-4">

                    <h5 class="fw-bold mb-1">
                        All Categories
                    </h5>

                    <p class="text-secondary small mb-0">
                        Manage categories assigned to each educational level.
                    </p>

                </div>


                <!-- FILTERS -->
                <div class="row g-3 mb-4">

                    <div class="col-12 col-md-4">

                        <select class="form-select" id="levelFilter">

                            <option value="">
                                All Educational Levels
                            </option>

                            <?php foreach ($levels as $level): ?>

                                <option value="<?= categoryEscape($level['level_name']) ?>">
                                    <?= categoryEscape($level['level_name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-12 col-md-5">

                        <input type="search"
                               class="form-control"
                               id="categorySearch"
                               placeholder="Search category...">

                    </div>

                </div>


                <!-- TABLE -->
                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>#</th>
                                <th>Category Name</th>
                                <th>Educational Level</th>
                                <th>Description</th>
                                <th>Materials</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>

                        </thead>


                        <tbody id="categoryTableBody">

                            <?php if (empty($categories)): ?>

                                <tr>
                                    <td colspan="7" class="text-center py-5 text-secondary">

                                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>

                                        No categories found.

                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($categories as $index => $category): ?>

                                    <tr class="category-row"
                                        data-level="<?= categoryEscape($category['level_name']) ?>">

                                        <td><?= $index + 1 ?></td>

                                        <td>
                                            <span class="fw-semibold">
                                                <?= categoryEscape($category['category_name']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="badge bg-primary-subtle text-primary">
                                                <?= categoryEscape($category['level_name']) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <small class="text-secondary">
                                                <?= categoryEscape($category['description'] ?: 'No description') ?>
                                            </small>
                                        </td>

                                        <td>
                                            <span class="badge bg-info-subtle text-info">
                                                <?= (int)$category['material_count'] ?>
                                            </span>
                                        </td>

                                        <td>

                                            <?php if ($category['status'] === 'active'): ?>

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

                                                        <button class="dropdown-item edit-category"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#categoryModal"
                                                                data-id="<?= (int)$category['id'] ?>"
                                                                data-level="<?= (int)$category['level_id'] ?>"
                                                                data-name="<?= categoryEscape($category['category_name']) ?>"
                                                                data-description="<?= categoryEscape($category['description'] ?? '') ?>">

                                                            <i class="bi bi-pencil me-2"></i>
                                                            Edit Category

                                                        </button>

                                                    </li>


                                                    <li>

                                                        <form method="POST"
                                                              action="../backend/category_process.php">

                                                            <input type="hidden"
                                                                   name="csrf_token"
                                                                   value="<?= categoryEscape($_SESSION['csrf_token']) ?>">

                                                            <input type="hidden"
                                                                   name="category_id"
                                                                   value="<?= (int)$category['id'] ?>">

                                                            <input type="hidden"
                                                                   name="action"
                                                                   value="toggle">

                                                            <button class="dropdown-item">

                                                                <i class="bi bi-arrow-repeat me-2"></i>

                                                                <?= $category['status'] === 'active'
                                                                    ? 'Deactivate Category'
                                                                    : 'Activate Category' ?>

                                                            </button>

                                                        </form>

                                                    </li>


                                                    <li>
                                                        <hr class="dropdown-divider">
                                                    </li>


                                                    <li>

                                                        <button class="dropdown-item text-danger delete-category"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#deleteCategoryModal"
                                                                data-id="<?= (int)$category['id'] ?>"
                                                                data-name="<?= categoryEscape($category['category_name']) ?>">

                                                            <i class="bi bi-trash me-2"></i>
                                                            Delete Category

                                                        </button>

                                                    </li>

                                                </ul>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                <tr id="noCategoryResults" class="d-none">

                                    <td colspan="7" class="text-center text-secondary py-4">
                                        No matching categories found.
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <!-- FOOTER -->
        <div class="text-center mt-5 mb-3">

            <small class="text-secondary">
                &copy; <?= date('Y') ?> Subscription Based.
                All rights reserved.
            </small>

        </div>

    </main>

</div>


<!-- CATEGORY MODALS -->
<?php include __DIR__ . '/modal/category_modal.php'; ?>


<!-- JAVASCRIPT -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    const addButton = document.getElementById('addCategoryButton');

    const categoryForm = document.getElementById('categoryForm');

    if (addButton && categoryForm) {

        addButton.addEventListener('click', function () {

            categoryForm.reset();

            document.getElementById('categoryModalTitle').textContent = 'Add New Category';

            document.getElementById('categoryAction').value = 'add';

            document.getElementById('categoryId').value = '';

        });

    }


    // EDIT CATEGORY
    document.querySelectorAll('.edit-category').forEach(button => {

        button.addEventListener('click', function () {

            document.getElementById('categoryModalTitle').textContent = 'Edit Category';

            document.getElementById('categoryAction').value = 'edit';

            document.getElementById('categoryId').value = this.dataset.id;

            document.getElementById('categoryLevel').value = this.dataset.level;

            document.getElementById('categoryName').value = this.dataset.name;

            document.getElementById('categoryDescription').value = this.dataset.description;

        });

    });


    // DELETE CATEGORY
    document.querySelectorAll('.delete-category').forEach(button => {

        button.addEventListener('click', function () {

            document.getElementById('deleteCategoryId').value = this.dataset.id;

            document.getElementById('deleteCategoryName').textContent = this.dataset.name;

        });

    });


    // SEARCH AND FILTER
    const search = document.getElementById('categorySearch');

    const filter = document.getElementById('levelFilter');

    const rows = document.querySelectorAll('.category-row');

    const noResults = document.getElementById('noCategoryResults');


    function filterCategories() {

        const keyword = search.value.toLowerCase();

        const selectedLevel = filter.value.toLowerCase();

        let visible = 0;

        rows.forEach(row => {

            const matchesSearch = row.textContent.toLowerCase().includes(keyword);

            const matchesLevel = !selectedLevel ||
                row.dataset.level.toLowerCase() === selectedLevel;

            const show = matchesSearch && matchesLevel;

            row.classList.toggle('d-none', !show);

            if (show) visible++;

        });


        if (noResults) {
            noResults.classList.toggle('d-none', visible !== 0);
        }

    }


    search.addEventListener('input', filterCategories);

    filter.addEventListener('change', filterCategories);

});

</script>


