
<div class="modal fade" id="statusModal" tabindex="-1"
     aria-labelledby="statusModalLabel" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <form method="POST" action="teachers.php">

                <div class="modal-header">

                    <div>
                        <h5 class="modal-title fw-bold" id="statusModalLabel">
                            Manage Teacher
                        </h5>

                        <small class="text-secondary">
                            Update teacher account status.
                        </small>
                    </div>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal"></button>

                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token"
                           value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="teacher_id" id="teacher_id">

                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 mb-4">

                        <div id="teacher_initial"
                             class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold"
                             style="width:50px;height:50px;font-size:20px;">
                            T
                        </div>

                        <div>
                            <h6 class="fw-bold mb-1" id="teacher_name">
                                Teacher Name
                            </h6>

                            <small class="text-secondary">
                                Teacher Account
                            </small>
                        </div>

                    </div>

                    <label class="form-label fw-semibold">
                        Account Status
                    </label>

                    <select name="status" id="teacher_status"
                            class="form-select" required>

                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>

                    </select>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-light"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i>
                        Save Changes
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('statusModal');

    if (!modal || typeof bootstrap === 'undefined') {
        console.error('Bootstrap or teacher modal not loaded.');
        return;
    }

    modal.addEventListener('show.bs.modal', function (event) {

        const button = event.relatedTarget;

        if (!button) return;

        const id = button.dataset.id;
        const name = button.dataset.name;
        const status = button.dataset.status;

        document.getElementById('teacher_id').value = id;
        document.getElementById('teacher_name').textContent = name;
        document.getElementById('teacher_status').value = status;

        document.getElementById('teacher_initial').textContent =
            name.trim().charAt(0).toUpperCase();

    });

});
</script>
