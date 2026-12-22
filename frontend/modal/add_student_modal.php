<div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">

            <form action="../backend/reward_student_save.php" method="POST">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-person-plus me-2"></i>Add Student
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label class="form-label">Student Name</label>
                        <input type="text" name="student_name"
                               class="form-control"
                               maxlength="150"
                               placeholder="Enter student name"
                               required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Class / Section</label>
                        <input type="text" name="class_name"
                               class="form-control"
                               maxlength="100"
                               placeholder="Example: Grade 4 - A">
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Save Student
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>