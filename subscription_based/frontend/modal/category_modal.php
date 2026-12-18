
<!-- ADD / EDIT CATEGORY MODAL -->

<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <form method="POST"
                  action="../backend/category_process.php"
                  id="categoryForm">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="categoryModalTitle">
                        Add New Category
                    </h5>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden" name="action" id="categoryAction" value="add">

                    <input type="hidden" name="category_id" id="categoryId">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Educational Level <span class="text-danger">*</span>
                        </label>

                        <select name="level_id"
                                id="categoryLevel"
                                class="form-select"
                                required>

                            <option value="">Select Educational Level</option>

                            <?php foreach ($levels as $level): ?>
                                <option value="<?= (int)$level['id'] ?>">
                                    <?= htmlspecialchars($level['level_name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Category Name <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="category_name"
                               id="categoryName"
                               class="form-control"
                               placeholder="e.g. Mathematics, English, Science"
                               maxlength="150"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Description
                        </label>

                        <textarea name="description"
                                  id="categoryDescription"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Enter category description..."></textarea>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>
                        Save Category
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


<!-- DELETE CATEGORY MODAL -->

<div class="modal fade" id="deleteCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">

            <form method="POST" action="../backend/category_process.php">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Delete Category</h5>
                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden" name="action" value="delete">

                    <input type="hidden" name="category_id" id="deleteCategoryId">

                    <div class="text-center py-3">

                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center mx-auto mb-3"
                             style="width:65px;height:65px;">
                            <i class="bi bi-trash fs-3"></i>
                        </div>

                        <h5 class="fw-bold">Are you sure?</h5>

                        <p class="text-secondary mb-0">
                            You are about to delete
                            <strong id="deleteCategoryName"></strong>.
                        </p>

                        <small class="text-danger d-block mt-2">
                            Categories with existing teaching materials cannot be deleted.
                        </small>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>
                        Delete Category
                    </button>

                </div>

            </form>

        </div>
    </div>
</div>
