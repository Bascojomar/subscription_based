
<!-- ADD / EDIT PAGE MODAL -->

<div class="modal fade" id="pageModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form id="pageForm"
                  action="../backend/material_pages_process.php"
                  method="POST"
                  enctype="multipart/form-data">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold" id="pageModalTitle">
                        Add Material Page
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= pageEscape($_SESSION['csrf_token']) ?>">

                    <input type="hidden"
                           name="action"
                           id="pageAction"
                           value="add">

                    <input type="hidden"
                           name="material_id"
                           value="<?= (int)$materialId ?>">

                    <input type="hidden"
                           name="page_id"
                           id="pageId">

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Page Number <span class="text-danger">*</span>
                        </label>

                        <input type="number"
                               name="page_number"
                               id="pageNumber"
                               class="form-control"
                               min="1"
                               required>

                    </div>

                    <div class="mb-3">

                        <label class="form-label fw-semibold">
                            Page Image
                            <span class="text-danger" id="pageFileRequired">*</span>
                        </label>

                        <input type="file"
                               name="page_image"
                               id="pageImage"
                               class="form-control"
                               accept=".jpg,.jpeg,.png,.webp"
                               required>

                        <small class="text-secondary">
                            Allowed formats: JPG, JPEG, PNG, WEBP.
                            Maximum file size: 5 MB.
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
                        Save Page
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- DELETE PAGE MODAL -->

<div class="modal fade" id="deletePageModal" tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form action="../backend/material_pages_process.php"
                  method="POST">

                <div class="modal-header">

                    <h5 class="modal-title fw-bold">
                        Delete Material Page
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body text-center py-4">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= pageEscape($_SESSION['csrf_token']) ?>">

                    <input type="hidden"
                           name="action"
                           value="delete">

                    <input type="hidden"
                           name="material_id"
                           value="<?= (int)$materialId ?>">

                    <input type="hidden"
                           name="page_id"
                           id="deletePageId">

                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center mx-auto mb-3"
                         style="width:65px;height:65px;">

                        <i class="bi bi-trash fs-3"></i>

                    </div>

                    <h5 class="fw-bold">Are you sure?</h5>

                    <p class="text-secondary mb-0">
                        Delete Page <strong id="deletePageNumber"></strong>?
                    </p>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash me-1"></i>
                        Delete Page
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>
