<div class="modal fade" id="myStudentsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold">My Students</h5>
                    <small class="text-muted">
                        <?= $totalStudents ?> registered student(s)
                    </small>
                </div>

                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">

                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

                    <div class="input-group" style="max-width:320px;">
                        <span class="input-group-text">
                            <i class="bi bi-search"></i>
                        </span>
                        <input type="text" id="studentSearch"
                               class="form-control"
                               placeholder="Search student...">
                    </div>

                    <button type="button" class="btn btn-primary"
                            data-bs-toggle="modal"
                            data-bs-target="#addStudentModal"
                            data-bs-dismiss="modal">
                        <i class="bi bi-plus-circle me-1"></i> Add Student
                    </button>

                </div>

                <?php if (empty($students)): ?>

                    <div class="text-center py-5">
                        <i class="bi bi-people display-4 text-muted"></i>
                        <h6 class="mt-3">No students found</h6>
                        <p class="text-muted">Add your first student to get started.</p>
                    </div>

                <?php else: ?>

                    <div class="table-responsive">

                        <table class="table table-hover align-middle" id="studentsTable">

                            <thead class="table-light">
                                <tr>
                                    <th>Student Name</th>
                                    <th>Class / Section</th>
                                    <th>Rewards</th>
                                    <th>Status</th>
                                    <th style="min-width:330px;">Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($students as $student): ?>

                                    <tr>
                                        <td class="fw-semibold">
                                            <?= h($student['student_name']) ?>
                                        </td>

                                        <td>
                                            <?= h($student['class_name'] ?: 'Not assigned') ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-info">
                                                <?= (int)$student['reward_count'] ?>
                                            </span>
                                        </td>

                                        <td>
                                            <span class="badge bg-<?= $student['status'] === 'active' ? 'success' : 'secondary' ?>">
                                                <?= h(ucfirst($student['status'])) ?>
                                            </span>
                                        </td>

                                        <td>

                                            <form action="../backend/reward_student_save.php"
                                                  method="POST"
                                                  class="student-edit-form">

                                                <input type="hidden" name="csrf_token"
                                                       value="<?= h($csrfToken) ?>">
                                                <input type="hidden" name="student_id"
                                                       value="<?= (int)$student['id'] ?>">

                                                <div class="input-group input-group-sm mb-2">
                                                    <input type="text" name="student_name"
                                                           class="form-control"
                                                           value="<?= h($student['student_name']) ?>"
                                                           maxlength="150" required>

                                                    <button type="submit" name="action" value="edit"
                                                            class="btn btn-outline-primary">
                                                        Save
                                                    </button>
                                                </div>

                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="class_name"
                                                           class="form-control"
                                                           value="<?= h($student['class_name'] ?? '') ?>"
                                                           maxlength="100"
                                                           placeholder="Class / Section">

                                                    <button type="submit" name="action" value="edit"
                                                            class="btn btn-outline-primary">
                                                        Save
                                                    </button>

                                                    <button type="submit" name="action" value="toggle"
                                                            class="btn btn-outline-<?= $student['status'] === 'active' ? 'warning' : 'success' ?>">
                                                        <?= $student['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                                    </button>
                                                </div>

                                            </form>

                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <!-- STUDENT PAGINATION -->

                    <?php if ($totalStudentPages > 1): ?>

                        <nav class="mt-3">
                            <ul class="pagination justify-content-end mb-0">

                                <li class="page-item <?= $studentPage <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link"
                                       href="?student_page=<?= max(1, $studentPage - 1) ?>&history_page=<?= $historyPage ?>&session_id=<?= $selectedSessionId ?>&show_students=1">
                                        Previous
                                    </a>
                                </li>

                                <?php for ($p = 1; $p <= $totalStudentPages; $p++): ?>

                                    <li class="page-item <?= $studentPage === $p ? 'active' : '' ?>">
                                        <a class="page-link"
                                           href="?student_page=<?= $p ?>&history_page=<?= $historyPage ?>&session_id=<?= $selectedSessionId ?>&show_students=1">
                                            <?= $p ?>
                                        </a>
                                    </li>

                                <?php endfor; ?>

                                <li class="page-item <?= $studentPage >= $totalStudentPages ? 'disabled' : '' ?>">
                                    <a class="page-link"
                                       href="?student_page=<?= min($totalStudentPages, $studentPage + 1) ?>&history_page=<?= $historyPage ?>&session_id=<?= $selectedSessionId ?>&show_students=1">
                                        Next
                                    </a>
                                </li>

                            </ul>
                        </nav>

                    <?php endif; ?>

                    <div class="small text-muted mt-2">
                        Showing <?= $totalStudents > 0 ? $studentOffset + 1 : 0 ?>
                        to <?= min($studentOffset + $perPage, $totalStudents) ?>
                        of <?= $totalStudents ?> students
                    </div>

                <?php endif; ?>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                    Close
                </button>
            </div>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const searchInput = document.getElementById('studentSearch');
    const table = document.getElementById('studentsTable');

    if (searchInput && table) {
        searchInput.addEventListener('input', function () {
            const search = this.value.toLowerCase();

            table.querySelectorAll('tbody tr').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().includes(search)
                    ? ''
                    : 'none';
            });
        });
    }

    // Reopen the students modal after changing pagination.
    const params = new URLSearchParams(window.location.search);

    if (params.get('show_students') === '1') {
        const modalElement = document.getElementById('myStudentsModal');

        if (modalElement && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }
    }
});
</script>