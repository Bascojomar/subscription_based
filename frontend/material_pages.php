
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

$pageTitle = 'Material Pages';
$currentPage = 'materials';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function pageEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

$materialId = filter_input(INPUT_GET, 'material_id', FILTER_VALIDATE_INT) ?: 0;

$materials = [];
$material = null;
$pages = [];
$pageError = '';

try {

    // GET ALL MATERIALS
    $stmt = $pdo->query("
        SELECT id, title
        FROM teaching_materials
        ORDER BY title ASC
    ");

    $materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // GET SELECTED MATERIAL
    if ($materialId > 0) {

        $stmt = $pdo->prepare("
            SELECT *
            FROM teaching_materials
            WHERE id = ?
        ");

        $stmt->execute([$materialId]);

        $material = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($material) {

            $stmt = $pdo->prepare("
                SELECT *
                FROM material_pages
                WHERE material_id = ?
                ORDER BY page_number ASC
            ");

            $stmt->execute([$materialId]);

            $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } else {
            $materialId = 0;
        }
    }

} catch (PDOException $e) {

    error_log('Material Pages Error: ' . $e->getMessage());

    $pageError = 'Unable to load material pages.';

}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">
<main class="page-content">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>
            <h3 class="fw-bold mb-1">Material Pages</h3>
            <p class="text-secondary mb-0">
                Manage individual pages of your digital teaching books.
            </p>
        </div>

        <?php if ($material): ?>

            <button class="btn btn-primary mt-3"
                    data-bs-toggle="modal"
                    data-bs-target="#pageModal">

                <i class="bi bi-plus-lg me-1"></i>
                Add Pages

            </button>

        <?php endif; ?>

    </div>


    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= pageEscape($success) ?>
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error || $pageError): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= pageEscape($error ?: $pageError) ?>
            <button class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>


    <!-- MATERIAL SELECTOR -->

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <label class="form-label fw-semibold">
                Select Teaching Material
            </label>

            <form method="GET">

                <div class="row g-2">

                    <div class="col-md-9">

                        <select name="material_id" class="form-select" required>

                            <option value="">Choose a teaching material</option>

                            <?php foreach ($materials as $item): ?>

                                <option value="<?= (int)$item['id'] ?>"
                                    <?= $materialId === (int)$item['id'] ? 'selected' : '' ?>>

                                    <?= pageEscape($item['title']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-3">

                        <button class="btn btn-dark w-100">
                            <i class="bi bi-search me-1"></i>
                            Load Pages
                        </button>

                    </div>

                </div>

            </form>

        </div>
    </div>


    <?php if ($material): ?>

        <!-- MATERIAL INFORMATION -->

        <div class="card border-0 shadow-sm mb-4">

            <div class="card-body p-4">

                <div class="d-flex justify-content-between flex-wrap gap-3">

                    <div>
                        <small class="text-secondary">Selected Material</small>
                        <h5 class="fw-bold mb-1">
                            <?= pageEscape($material['title']) ?>
                        </h5>
                        <small class="text-secondary">
                            <?= count($pages) ?> uploaded page(s)
                        </small>
                    </div>

                    <div>
                        <a href="materials.php"
                           class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-arrow-left me-1"></i>
                            Back to Materials
                        </a>
                    </div>

                </div>

            </div>

        </div>


        <!-- PAGE LIST -->

        <div class="card border-0 shadow-sm">

            <div class="card-body p-4">

                <h5 class="fw-bold mb-3">Uploaded Pages</h5>

                <?php if (empty($pages)): ?>

                    <div class="text-center py-5">

                        <i class="bi bi-file-earmark-image display-4 text-secondary"></i>

                        <h6 class="fw-bold mt-3">No Pages Uploaded</h6>

                        <p class="text-secondary small">
                            Start adding pages to this teaching material.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="row g-4">

                        <?php foreach ($pages as $page): ?>

                            <?php
                            $image = !empty($page['page_image'])
                                ? '../' . ltrim($page['page_image'], '/')
                                : '';
                            ?>

                            <div class="col-6 col-md-4 col-lg-3">

                                <div class="card h-100 border shadow-sm">

                                    <?php if ($image): ?>

                                        <img src="<?= pageEscape($image) ?>"
                                             class="card-img-top"
                                             alt="Page <?= (int)$page['page_number'] ?>"
                                             style="height:230px;object-fit:contain;background:#f8f9fa;">

                                    <?php else: ?>

                                        <div class="d-flex align-items-center justify-content-center bg-light"
                                             style="height:230px;">
                                            <i class="bi bi-image fs-1 text-secondary"></i>
                                        </div>

                                    <?php endif; ?>

                                    <div class="card-body">

                                        <div class="d-flex justify-content-between align-items-center">

                                            <strong>
                                                Page <?= (int)$page['page_number'] ?>
                                            </strong>

                                            <div class="dropdown">

                                                <button class="btn btn-light btn-sm border"
                                                        data-bs-toggle="dropdown">
                                                    <i class="bi bi-three-dots"></i>
                                                </button>

                                                <ul class="dropdown-menu dropdown-menu-end">

                                                    <li>

                                                        <button class="dropdown-item edit-page"
                                                                data-id="<?= (int)$page['id'] ?>"
                                                                data-number="<?= (int)$page['page_number'] ?>"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#editPageModal">

                                                            <i class="bi bi-pencil me-2"></i>
                                                            Edit Page

                                                        </button>

                                                    </li>

                                                    <li>

                                                        <form method="POST"
                                                              action="../backend/material_page_process.php">

                                                            <input type="hidden" name="csrf_token"
                                                                   value="<?= pageEscape($_SESSION['csrf_token']) ?>">

                                                            <input type="hidden" name="action" value="delete">

                                                            <input type="hidden" name="page_id"
                                                                   value="<?= (int)$page['id'] ?>">

                                                            <input type="hidden" name="material_id"
                                                                   value="<?= $materialId ?>">

                                                            <button class="dropdown-item text-danger"
                                                                    onclick="return confirm('Delete this page?')">

                                                                <i class="bi bi-trash me-2"></i>
                                                                Delete Page

                                                            </button>

                                                        </form>

                                                    </li>

                                                </ul>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>
        </div>

    <?php else: ?>

        <div class="alert alert-info">
            Select a teaching material above to manage its pages.
        </div>

    <?php endif; ?>


    <div class="text-center mt-5 mb-3">
        <small class="text-secondary">
            &copy; <?= date('Y') ?> Subscription Based.
            All rights reserved.
        </small>
    </div>

</main>
</div>


<!-- ADD PAGES MODAL -->

<div class="modal fade" id="pageModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form action="../backend/material_page_process.php"
                  method="POST"
                  enctype="multipart/form-data">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Add Material Pages</h5>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                           value="<?= pageEscape($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action" value="add">

                    <input type="hidden" name="material_id"
                           value="<?= $materialId ?>">

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Starting Page Number
                        </label>

                        <input type="number"
                               name="page_number"
                               class="form-control"
                               min="1"
                               value="<?= count($pages) + 1 ?>"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Page Images
                        </label>

                        <input type="file"
                               name="page_images[]"
                               class="form-control"
                               accept=".jpg,.jpeg,.png,.webp"
                               multiple
                               required>

                        <small class="text-secondary">
                            You can select multiple page images.
                        </small>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i>
                        Upload Pages
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- EDIT PAGE MODAL -->

<div class="modal fade" id="editPageModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form action="../backend/material_page_process.php"
                  method="POST"
                  enctype="multipart/form-data">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Material Page</h5>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                           value="<?= pageEscape($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="action" value="edit">

                    <input type="hidden" name="material_id"
                           value="<?= $materialId ?>">

                    <input type="hidden" name="page_id" id="editPageId">

                    <div class="mb-3">

                        <label class="form-label fw-semibold">Page Number</label>

                        <input type="number"
                               name="page_number"
                               id="editPageNumber"
                               class="form-control"
                               min="1"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Replace Page Image
                        </label>

                        <input type="file"
                               name="page_image"
                               class="form-control"
                               accept=".jpg,.jpeg,.png,.webp">

                        <small class="text-secondary">
                            Leave blank to keep the current image.
                        </small>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Save Changes
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll('.edit-page').forEach(button => {

        button.addEventListener('click', function () {

            document.getElementById('editPageId').value = this.dataset.id;

            document.getElementById('editPageNumber').value =
                this.dataset.number;

        });

    });

});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
