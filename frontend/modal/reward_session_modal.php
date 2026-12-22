<div class="modal fade" id="rewardSessionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form action="../backend/reward_session_save.php" method="POST">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-calendar-plus me-2"></i>Create Reward Session
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

                    <div class="mb-3">
                        <label class="form-label">Session Title</label>
                        <input type="text" name="session_title"
                               class="form-control"
                               maxlength="150"
                               placeholder="Example: Reading Activity">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Class / Section</label>
                        <input type="text" name="class_name"
                               class="form-control"
                               maxlength="100"
                               placeholder="Example: Grade 4 - A">
                    </div>

                    <div class="alert alert-info small mb-0">
                        Create a session to organize the rewards you give to your students.
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-plus-circle me-1"></i> Create Session
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>