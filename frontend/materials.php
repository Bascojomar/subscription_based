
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

$pageTitle = 'Teaching Materials';
$currentPage = 'materials';

function materialEscape($value): string
{
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// CSRF TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// FLASH MESSAGES
$successMessage = $_SESSION['success'] ?? '';
$errorMessage = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

// FILTERS
$search = trim($_GET['search'] ?? '');
$levelFilter = $_GET['level'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$statusFilter = $_GET['status'] ?? '';

// DATA
$materials = [];
$levels = [];
$levelCategories = [];

$totalMaterials = 0;
$publishedMaterials = 0;
$draftMaterials = 0;
$archivedMaterials = 0;

$pageError = '';

$materialTypes = [
    'book',
    'pdf',
    'worksheet',
    'presentation',
    'other'
];

$materialStatuses = [
    'published',
    'draft',
    'archived'
];

try {

    // ==========================================
    // GET ACTIVE LEVELS
    // ==========================================

    $stmt = $pdo->query("
        SELECT
            id,
            level_name,
            sort_order
        FROM levels
        WHERE status = 'active'
        ORDER BY sort_order ASC
    ");

    $levels = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // ==========================================
    // GET LEVEL AND CATEGORY COMBINATIONS
    // ==========================================

    $stmt = $pdo->query("
        SELECT
            lc.id,
            lc.level_id,
            lc.category_id,
            l.level_name,
            c.category_name

        FROM level_categories lc

        INNER JOIN levels l
            ON l.id = lc.level_id

        INNER JOIN categories c
            ON c.id = lc.category_id

        WHERE l.status = 'active'
          AND c.status = 'active'

        ORDER BY
            l.sort_order ASC,
            c.category_name ASC
    ");

    $levelCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // ==========================================
    // MATERIAL STATISTICS
    // ==========================================

    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS total,

            SUM(
                CASE WHEN status = 'published'
                THEN 1 ELSE 0 END
            ) AS published,

            SUM(
                CASE WHEN status = 'draft'
                THEN 1 ELSE 0 END
            ) AS drafts,

            SUM(
                CASE WHEN status = 'archived'
                THEN 1 ELSE 0 END
            ) AS archived

        FROM teaching_materials
    ");

    $counts = $stmt->fetch(PDO::FETCH_ASSOC);

    $totalMaterials = (int)($counts['total'] ?? 0);
    $publishedMaterials = (int)($counts['published'] ?? 0);
    $draftMaterials = (int)($counts['drafts'] ?? 0);
    $archivedMaterials = (int)($counts['archived'] ?? 0);


    // ==========================================
    // GET MATERIALS
    // ==========================================

    $sql = "
        SELECT
            tm.*,
            l.level_name,
            c.category_name,
            u.full_name AS uploader_name

        FROM teaching_materials tm

        INNER JOIN level_categories lc
            ON lc.id = tm.level_category_id

        INNER JOIN levels l
            ON l.id = lc.level_id

        INNER JOIN categories c
            ON c.id = lc.category_id

        LEFT JOIN users u
            ON u.id = tm.uploaded_by

        WHERE 1 = 1
    ";

    $params = [];


    // SEARCH
    if ($search !== '') {

        $sql .= "
            AND (
                tm.title LIKE ?
                OR tm.original_filename LIKE ?
                OR tm.description LIKE ?
            )
        ";

        $keyword = '%' . $search . '%';

        $params[] = $keyword;
        $params[] = $keyword;
        $params[] = $keyword;
    }


    // LEVEL FILTER
    if (
        $levelFilter !== ''
        && ctype_digit((string)$levelFilter)
    ) {

        $sql .= "
            AND l.id = ?
        ";

        $params[] = (int)$levelFilter;
    }


    // TYPE FILTER
    if (in_array($typeFilter, $materialTypes, true)) {

        $sql .= "
            AND tm.material_type = ?
        ";

        $params[] = $typeFilter;
    }


    // STATUS FILTER
    if (in_array($statusFilter, $materialStatuses, true)) {

        $sql .= "
            AND tm.status = ?
        ";

        $params[] = $statusFilter;
    }


    // ORDER
    $sql .= "
        ORDER BY tm.created_at DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);


} catch (Throwable $e) {

    error_log(
        'Materials Page Error: ' . $e->getMessage()
    );

    $pageError = 'Unable to load teaching materials. Please check your database structure.';

}


// ==========================================
// HEADER AND SIDEBAR
// ==========================================

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">

    <main class="page-content">

        <!-- PAGE HEADER -->

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

            <div>

                <h3 class="fw-bold mb-1">
                    Digital Teaching Library
                </h3>

                <p class="text-secondary mb-0">
                    Upload, organize, and manage your teaching materials.
                </p>

            </div>

            <button
                type="button"
                class="btn btn-primary mt-3 mt-md-0"
                id="addMaterialButton"
                data-bs-toggle="modal"
                data-bs-target="#materialModal">

                <i class="bi bi-plus-lg me-2"></i>
                Upload Material

            </button>

        </div>


        <!-- ALERTS -->

        <?php if ($successMessage): ?>

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>

                <?= materialEscape($successMessage) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>


        <?php if ($errorMessage): ?>

            <div class="alert alert-danger alert-dismissible fade show">

                <i class="bi bi-exclamation-triangle me-2"></i>

                <?= materialEscape($errorMessage) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
                </button>

            </div>

        <?php endif; ?>


        <?php if ($pageError): ?>

            <div class="alert alert-danger">

                <?= materialEscape($pageError) ?>

            </div>

        <?php endif; ?>


        <!-- STATISTICS -->

        <div class="row g-4 mb-4">

            <div class="col-12 col-sm-6 col-xl-3">

                <div class="card border-0 shadow-sm h-100">

                    <div class="card-body p-4">

                        <div class="d-flex justify-content-between align-items-center">

                            <div>

                                <p class="text-secondary small mb-2">
                                    Total Materials
                                </p>

                                <h3 class="fw-bold mb-0">
                                    <?= number_format($totalMaterials) ?>
                                </h3>

                            </div>

                            <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3">

                                <i class="bi bi-journal-bookmark fs-4"></i>

                            </div>

                        </div>

                        <small class="text-secondary d-block mt-3">
                            All uploaded materials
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
                                    Published
                                </p>

                                <h3 class="fw-bold mb-0">
                                    <?= number_format($publishedMaterials) ?>
                                </h3>

                            </div>

                            <div class="rounded-3 bg-success bg-opacity-10 text-success p-3">

                                <i class="bi bi-check-circle fs-4"></i>

                            </div>

                        </div>

                        <small class="text-secondary d-block mt-3">
                            Available materials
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
                                    Drafts
                                </p>

                                <h3 class="fw-bold mb-0">
                                    <?= number_format($draftMaterials) ?>
                                </h3>

                            </div>

                            <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3">

                                <i class="bi bi-file-earmark fs-4"></i>

                            </div>

                        </div>

                        <small class="text-secondary d-block mt-3">
                            Unpublished materials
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
                                    Archived
                                </p>

                                <h3 class="fw-bold mb-0">
                                    <?= number_format($archivedMaterials) ?>
                                </h3>

                            </div>

                            <div class="rounded-3 bg-secondary bg-opacity-10 text-secondary p-3">

                                <i class="bi bi-archive fs-4"></i>

                            </div>

                        </div>

                        <small class="text-secondary d-block mt-3">
                            Archived materials
                        </small>

                    </div>

                </div>

            </div>

        </div>


        <!-- MATERIAL TABLE -->

        <div class="card border-0 shadow-sm">

            <div class="card-body p-4">

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

                    <div>

                        <h5 class="fw-bold mb-1">
                            Teaching Materials
                        </h5>

                        <p class="text-secondary small mb-0">
                            Manage your uploaded books and learning resources.
                        </p>

                    </div>

                    <span class="badge bg-primary-subtle text-primary px-3 py-2 mt-2">

                        <?= count($materials) ?> Results

                    </span>

                </div>


                <!-- SEARCH AND FILTERS -->

                <form method="GET" class="mb-4">

                    <div class="row g-2">

                        <div class="col-12 col-lg-4">

                            <div class="input-group">

                                <span class="input-group-text bg-white">
                                    <i class="bi bi-search"></i>
                                </span>

                                <input
                                    type="text"
                                    name="search"
                                    class="form-control"
                                    placeholder="Search materials..."
                                    value="<?= materialEscape($search) ?>">

                            </div>

                        </div>


                        <div class="col-6 col-lg-2">

                            <select name="level" class="form-select">

                                <option value="">
                                    All Levels
                                </option>

                                <?php foreach ($levels as $level): ?>

                                    <option
                                        value="<?= (int)$level['id'] ?>"
                                        <?= (string)$levelFilter === (string)$level['id'] ? 'selected' : '' ?>>

                                        <?= materialEscape($level['level_name']) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-6 col-lg-2">

                            <select name="type" class="form-select">

                                <option value="">
                                    All Types
                                </option>

                                <?php foreach ($materialTypes as $type): ?>

                                    <option
                                        value="<?= materialEscape($type) ?>"
                                        <?= $typeFilter === $type ? 'selected' : '' ?>>

                                        <?= ucfirst($type) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-6 col-lg-2">

                            <select name="status" class="form-select">

                                <option value="">
                                    All Status
                                </option>

                                <?php foreach ($materialStatuses as $status): ?>

                                    <option
                                        value="<?= materialEscape($status) ?>"
                                        <?= $statusFilter === $status ? 'selected' : '' ?>>

                                        <?= ucfirst($status) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>


                        <div class="col-6 col-lg-2 d-flex gap-2">

                            <button
                                type="submit"
                                class="btn btn-primary flex-grow-1">

                                <i class="bi bi-funnel me-1"></i>
                                Filter

                            </button>

                            <a
                                href="materials.php"
                                class="btn btn-outline-secondary"
                                title="Reset Filters">

                                <i class="bi bi-arrow-counterclockwise"></i>

                            </a>

                        </div>

                    </div>

                </form>


                <!-- MATERIALS TABLE -->

                <div class="table-responsive">

                    <table class="table align-middle table-hover">

                        <thead class="table-light">

                            <tr>

                                <th>Material</th>
                                <th>Level / Category</th>
                                <th>Type</th>
                                <th>Pages</th>
                                <th>Access</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>

                            </tr>

                        </thead>


                        <tbody>

                        <?php if (empty($materials)): ?>

                            <tr>

                                <td colspan="7" class="text-center py-5">

                                    <i class="bi bi-folder2-open display-4 text-secondary"></i>

                                    <h6 class="fw-bold mt-3">
                                        No Materials Found
                                    </h6>

                                    <p class="text-secondary small mb-0">
                                        Upload your first teaching material or change your filters.
                                    </p>

                                </td>

                            </tr>

                        <?php else: ?>

                            <?php foreach ($materials as $material): ?>

                                <?php

                                $extension = strtoupper(
                                    pathinfo(
                                        $material['original_filename'] ?? '',
                                        PATHINFO_EXTENSION
                                    )
                                );

                                $cover = !empty($material['cover_image'])
                                    ? '../' . ltrim($material['cover_image'], '/')
                                    : null;

                                $status = $material['status'] ?? 'draft';

                                $statusClass = [
                                    'published' => 'success',
                                    'draft' => 'warning',
                                    'archived' => 'secondary'
                                ][$status] ?? 'secondary';

                                ?>

                                <tr>

                                    <!-- MATERIAL -->

                                    <td style="min-width:220px;">

                                        <div class="d-flex align-items-center gap-3">

                                            <?php if ($cover): ?>

                                                <img
                                                    src="<?= materialEscape($cover) ?>"
                                                    alt="Cover"
                                                    class="rounded border"
                                                    style="width:48px;height:60px;object-fit:cover;">

                                            <?php else: ?>

                                                <div
                                                    class="rounded bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center"
                                                    style="width:48px;height:60px;">

                                                    <i class="bi bi-file-earmark-pdf fs-3"></i>

                                                </div>

                                            <?php endif; ?>


                                            <div>

                                                <div class="fw-semibold">
                                                    <?= materialEscape($material['title']) ?>
                                                </div>

                                                <small class="text-secondary">

                                                    <?= materialEscape($extension ?: 'FILE') ?>

                                                    &bull;

                                                    <?= number_format(
                                                        ((int)($material['file_size'] ?? 0)) / 1048576,
                                                        2
                                                    ) ?>

                                                    MB

                                                </small>

                                            </div>

                                        </div>

                                    </td>


                                    <!-- LEVEL AND CATEGORY -->

                                    <td>

                                        <div class="fw-semibold">
                                            <?= materialEscape($material['level_name']) ?>
                                        </div>

                                        <small class="text-secondary">
                                            <?= materialEscape($material['category_name']) ?>
                                        </small>

                                    </td>


                                    <!-- TYPE -->

                                    <td>

                                        <span class="badge bg-light text-dark border">

                                            <?= ucfirst(materialEscape($material['material_type'])) ?>

                                        </span>

                                    </td>


                                    <!-- PAGES -->

                                    <td>

                                        <?= number_format((int)$material['total_pages']) ?>

                                        <small class="text-secondary">
                                            pages
                                        </small>

                                    </td>


                                    <!-- ACCESS -->

                                    <td>

                                        <?php if ($material['access_type'] === 'free'): ?>

                                            <span class="badge bg-success-subtle text-success">
                                                Free
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-primary-subtle text-primary">
                                                Subscription
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <!-- STATUS -->

                                    <td>

                                        <span class="badge bg-<?= $statusClass ?>-subtle text-<?= $statusClass ?>">

                                            <?= ucfirst(materialEscape($status)) ?>

                                        </span>

                                    </td>


                                    <!-- ACTIONS -->

                                    <td class="text-end">

                                        <div class="dropdown">

                                            <button
                                                class="btn btn-light btn-sm border"
                                                type="button"
                                                data-bs-toggle="dropdown">

                                                <i class="bi bi-three-dots-vertical"></i>

                                            </button>


                                            <ul class="dropdown-menu dropdown-menu-end">

                                                <li>

                                                    <a
                                                        class="dropdown-item"
                                                        href="material_view.php?id=<?= (int)$material['id'] ?>">

                                                        <i class="bi bi-eye me-2"></i>
                                                        View Details

                                                    </a>

                                                </li>


                                                <li>

                                                    <button
                                                        type="button"
                                                        class="dropdown-item edit-material"

                                                        data-id="<?= (int)$material['id'] ?>"

                                                        data-title="<?= materialEscape($material['title']) ?>"

                                                        data-description="<?= materialEscape($material['description'] ?? '') ?>"

                                                        data-level="<?= (int)$material['level_category_id'] ?>"

                                                        data-type="<?= materialEscape($material['material_type']) ?>"

                                                        data-access="<?= materialEscape($material['access_type']) ?>"

                                                        data-status="<?= materialEscape($status) ?>"

                                                        data-bs-toggle="modal"
                                                        data-bs-target="#materialModal">

                                                        <i class="bi bi-pencil-square me-2"></i>
                                                        Edit Material

                                                    </button>

                                                </li>


                                                <li>
                                                    <hr class="dropdown-divider">
                                                </li>


                                                <li>

                                                    <button
                                                        type="button"
                                                        class="dropdown-item text-danger delete-material"

                                                        data-id="<?= (int)$material['id'] ?>"

                                                        data-title="<?= materialEscape($material['title']) ?>"

                                                        data-bs-toggle="modal"
                                                        data-bs-target="#deleteMaterialModal">

                                                        <i class="bi bi-trash me-2"></i>
                                                        Delete Material

                                                    </button>

                                                </li>

                                            </ul>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- TABLE FOOTER -->

                <div class="d-flex flex-wrap justify-content-between align-items-center mt-3">

                    <small class="text-secondary">
                        Showing <?= count($materials) ?> material(s)
                    </small>

                    <small class="text-secondary">
                        Last updated materials are displayed first.
                    </small>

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


<!-- ======================================
     MATERIAL MODALS
====================================== -->

<?php include __DIR__ . '/modal/material_modal.php'; ?>


<!-- ======================================
     SELECT2 AND MATERIAL JAVASCRIPT
====================================== -->

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>

document.addEventListener('DOMContentLoaded', function () {

    // ======================================
    // ELEMENTS
    // ======================================

    const materialForm = document.getElementById('materialForm');

    const modalTitle = document.getElementById('materialModalTitle');

    const actionInput = document.getElementById('materialAction');

    const idInput = document.getElementById('materialId');

    const titleInput = document.getElementById('materialTitle');

    const descriptionInput = document.getElementById('materialDescription');

    const levelInput = document.getElementById('materialLevelCategory');

    const typeInput = document.getElementById('materialType');

    const accessInput = document.getElementById('materialAccess');

    const statusInput = document.getElementById('materialStatus');

    const fileInput = document.getElementById('materialFile');

    const requiredLabel = document.getElementById('fileRequired');

    const materialModal = document.getElementById('materialModal');


    if (!materialForm || !materialModal) {
        console.error('Material modal elements not found.');
        return;
    }


    // ======================================
    // INITIALIZE SELECT2
    // ======================================

    if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {

        const $levelInput = $('#materialLevelCategory');

        if (!$levelInput.hasClass('select2-hidden-accessible')) {

            $levelInput.select2({

                theme: 'bootstrap-5',

                width: '100%',

                placeholder: 'Search level or category...',

                allowClear: true,

                dropdownParent: $('#materialModal')

            });

        }

    } else {

        console.error('Select2 or jQuery was not loaded.');

    }


    // ======================================
    // UPDATE FILE REQUIREMENT
    // ======================================

    function updateFileRequirement() {

        const isEdit = actionInput.value === 'edit';

        fileInput.required = !isEdit;

        requiredLabel.classList.toggle('d-none', isEdit);

    }


    // ======================================
    // RESET FORM FOR ADD
    // ======================================

    function resetMaterialForm() {

        materialForm.reset();

        actionInput.value = 'add';

        idInput.value = '';

        modalTitle.textContent = 'Upload Teaching Material';

        fileInput.value = '';

        fileInput.required = true;

        requiredLabel.classList.remove('d-none');

        if (
            typeof jQuery !== 'undefined' &&
            jQuery.fn.select2
        ) {

            $('#materialLevelCategory')
                .val('')
                .trigger('change');

        }

    }


    // ======================================
    // ADD MATERIAL
    // ======================================

    const addButton = document.getElementById('addMaterialButton');

    if (addButton) {

        addButton.addEventListener('click', function () {

            resetMaterialForm();

        });

    }


    // ======================================
    // EDIT MATERIAL
    // ======================================

    document.querySelectorAll('.edit-material').forEach(button => {

        button.addEventListener('click', function () {

            materialForm.reset();

            actionInput.value = 'edit';

            idInput.value = this.dataset.id;

            titleInput.value = this.dataset.title;

            descriptionInput.value = this.dataset.description;

            typeInput.value = this.dataset.type;

            accessInput.value = this.dataset.access;

            statusInput.value = this.dataset.status;

            modalTitle.textContent = 'Edit Teaching Material';

            fileInput.value = '';

            fileInput.required = false;

            requiredLabel.classList.add('d-none');


            // UPDATE SELECT2 VALUE

            if (
                typeof jQuery !== 'undefined' &&
                jQuery.fn.select2
            ) {

                $('#materialLevelCategory')
                    .val(this.dataset.level)
                    .trigger('change');

            } else {

                levelInput.value = this.dataset.level;

            }

        });

    });


    // ======================================
    // DELETE MATERIAL
    // ======================================

    document.querySelectorAll('.delete-material').forEach(button => {

        button.addEventListener('click', function () {

            const deleteId = document.getElementById('deleteMaterialId');

            const deleteTitle = document.getElementById('deleteMaterialTitle');

            if (deleteId && deleteTitle) {

                deleteId.value = this.dataset.id;

                deleteTitle.textContent = this.dataset.title;

            }

        });

    });


    // ======================================
    // UPDATE FILE REQUIREMENT ON MODAL OPEN
    // ======================================

    materialModal.addEventListener('shown.bs.modal', function () {

        updateFileRequirement();

    });


    // ======================================
    // RESET WHEN MODAL CLOSES
    // ======================================

    materialModal.addEventListener('hidden.bs.modal', function () {

        if (actionInput.value === 'add') {

            resetMaterialForm();

        }

    });

});

</script>


<?php include __DIR__ . '/partials/footer.php'; ?>
