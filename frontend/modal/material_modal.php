
<!-- ADD / EDIT MATERIAL MODAL -->

<div class="modal fade" id="materialModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content border-0 shadow">
<style>
.select2-container {
    width: 100% !important;
}

.select2-container--bootstrap-5 .select2-selection {
    min-height: 38px;
    padding: 4px 8px;
}

.select2-container--bootstrap-5 .select2-selection--single {
    display: flex;
    align-items: center;
}

.select2-dropdown {
    z-index: 1060;
}
</style>
            <form id="materialForm"
                  action="../backend/material_process.php"
                  method="POST"
                  enctype="multipart/form-data">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold" id="materialModalTitle">
                        Upload Teaching Material
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>

                </div>


                <div class="modal-body">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= materialEscape($_SESSION['csrf_token']) ?>">

                    <input type="hidden"
                           name="action"
                           id="materialAction"
                           value="add">

                    <input type="hidden"
                           name="material_id"
                           id="materialId">


                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Material Title <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="title"
                               id="materialTitle"
                               class="form-control"
                               maxlength="255"
                               placeholder="Enter material title"
                               required>

                    </div>


                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Description
                        </label>

                        <textarea name="description"
                                  id="materialDescription"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Enter material description"></textarea>

                    </div>


                    <div class="row g-3">

                        <div class="col-md-6">

    <label class="form-label fw-semibold">
        Educational Level and Category
        <span class="text-danger">*</span>
    </label>

    <select name="level_category_id"
            id="materialLevelCategory"
            class="form-select"
            required>

        <option value="">Search or select level and category</option>

        <?php foreach ($levelCategories as $lc): ?>

            <option value="<?= (int)$lc['id'] ?>">
                <?= materialEscape($lc['level_name']) ?>
                - 
                <?= materialEscape($lc['category_name']) ?>
            </option>

        <?php endforeach; ?>

    </select>

    <small class="text-secondary">
        Type the educational level or category name to search.
    </small>

</div>


                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Material Type
                            </label>

                            <select name="material_type"
                                    id="materialType"
                                    class="form-select"
                                    required>

                                <option value="book">Book</option>
                                <option value="pdf">PDF</option>
                                <option value="worksheet">Worksheet</option>
                                <option value="presentation">Presentation</option>
                                <option value="other">Other</option>

                            </select>

                        </div>


                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Access Type
                            </label>

                            <select name="access_type"
                                    id="materialAccess"
                                    class="form-select">

                                <option value="subscription">Subscription Based</option>
                                <option value="free">Free</option>

                            </select>

                        </div>


                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Status
                            </label>

                            <select name="status"
                                    id="materialStatus"
                                    class="form-select">

                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                                <option value="archived">Archived</option>

                            </select>

                        </div>

                    </div>


                    <hr class="my-4">


                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Material File
                            <span class="text-danger" id="fileRequired">*</span>
                        </label>

                        <input type="file"
                               name="material_file"
                               id="materialFile"
                               class="form-control"
                               accept=".pdf,.ppt,.pptx,.doc,.docx,.xls,.xlsx"
                               required>

                        <small class="text-secondary">
                            Allowed: PDF, PPT, PPTX, DOC, DOCX, XLS, XLSX.
                            Maximum file size: 50 MB.
                        </small>

                    </div>


                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Book Cover Image
                        </label>

                        <input type="file"
                               name="cover_image"
                               class="form-control"
                               accept=".jpg,.jpeg,.png,.webp">

                        <small class="text-secondary">
                            JPG, PNG, or WEBP. Maximum file size: 5 MB.
                        </small>

                    </div>

                </div>


                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">

                        <i class="bi bi-save me-1"></i>
                        Save Material

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- DELETE MODAL -->

<div class="modal fade" id="deleteMaterialModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form action="../backend/material_process.php" method="POST">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">
                        Delete Material
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>

                </div>


                <div class="modal-body text-center py-4">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= materialEscape($_SESSION['csrf_token']) ?>">

                    <input type="hidden"
                           name="action"
                           value="delete">

                    <input type="hidden"
                           name="material_id"
                           id="deleteMaterialId">

                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center mx-auto mb-3"
                         style="width:65px;height:65px;">

                        <i class="bi bi-trash fs-3"></i>

                    </div>

                    <h5 class="fw-bold">Are you sure?</h5>

                    <p class="text-secondary mb-0">
                        You are about to delete
                        <strong id="deleteMaterialTitle"></strong>.
                    </p>

                    <small class="text-danger">
                        The uploaded file and cover image will also be deleted.
                    </small>

                </div>


                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-danger">

                        <i class="bi bi-trash me-1"></i>
                        Delete Material

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const action = document.getElementById('materialAction');
    const file = document.getElementById('materialFile');
    const requiredLabel = document.getElementById('fileRequired');

    function updateFileRequirement() {

        const isEdit = action.value === 'edit';

        file.required = !isEdit;

        requiredLabel.classList.toggle('d-none', isEdit);

    }

    document.getElementById('addMaterialButton')
        ?.addEventListener('click', function () {

            setTimeout(updateFileRequirement, 0);

        });

    document.querySelectorAll('.edit-material').forEach(button => {

        button.addEventListener('click', function () {

            setTimeout(updateFileRequirement, 0);

        });

    });

});
</script>
