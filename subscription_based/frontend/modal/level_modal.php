
<!-- ADD / EDIT LEVEL MODAL -->

<div class="modal fade" id="levelModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form method="POST" action="../backend/level_process.php" id="levelForm">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold" id="levelModalTitle">
                        Add New Level
                    </h5>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden" name="action" id="levelAction" value="add">

                    <input type="hidden" name="level_id" id="levelId">

                    <div class="mb-3">

                        <label for="levelName" class="form-label fw-semibold">
                            Level Name <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                               name="level_name"
                               id="levelName"
                               class="form-control"
                               placeholder="e.g. Kindergarten, Grade 1"
                               maxlength="100"
                               required>

                    </div>

                    <div class="mb-3">

                        <label for="levelDescription" class="form-label fw-semibold">
                            Description
                        </label>

                        <textarea name="description"
                                  id="levelDescription"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Enter level description..."></textarea>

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
                        Save Level
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- DELETE LEVEL MODAL -->

<div class="modal fade" id="deleteLevelModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form method="POST" action="../backend/level_process.php">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">
                        Delete Level
                    </h5>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                    <input type="hidden" name="action" value="delete">

                    <input type="hidden" name="level_id" id="deleteLevelId">

                    <div class="text-center py-3">

                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center mx-auto mb-3"
                             style="width:65px;height:65px;">

                            <i class="bi bi-trash fs-3"></i>

                        </div>

                        <h5 class="fw-bold">Are you sure?</h5>

                        <p class="text-secondary mb-0">
                            You are about to delete
                            <strong id="deleteLevelName"></strong>.
                        </p>

                        <small class="text-danger d-block mt-2">
                            Levels with existing categories or materials cannot be deleted.
                        </small>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>
                        Delete Level
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>
