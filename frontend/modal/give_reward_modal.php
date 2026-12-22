<div class="modal fade" id="giveRewardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">

            <form action="../backend/reward_give.php"
                  method="POST"
                  id="giveRewardForm">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="bi bi-gift me-2"></i>Give a Reward
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

                    <!-- SESSION -->

                    <div class="mb-3">
                        <label class="form-label">Reward Session</label>

                        <select name="session_id" class="form-select" required>
                            <option value="">Select Session</option>

                            <?php foreach ($sessions as $session): ?>
                                <option value="<?= (int)$session['id'] ?>"
                                    <?= $selectedSessionId === (int)$session['id'] ? 'selected' : '' ?>>

                                    <?= h($session['session_title'] ?: 'Untitled Session') ?>
                                    <?= !empty($session['class_name']) ? ' - ' . h($session['class_name']) : '' ?>

                                </option>
                            <?php endforeach; ?>

                        </select>

                        <?php if (empty($sessions)): ?>
                            <small class="text-danger">
                                You need to create a reward session first.
                            </small>
                        <?php endif; ?>
                    </div>


                    <!-- STUDENT -->

                    <div class="mb-3">
                        <label class="form-label">Select Student</label>

                        <select name="student_id" class="form-select" required>
                            <option value="">Choose Student</option>

                            <?php foreach ($activeRewardStudents as $student): ?>

                                <option value="<?= (int)$student['id'] ?>">
                                    <?= h($student['student_name']) ?>
                                    <?= !empty($student['class_name']) ? ' - ' . h($student['class_name']) : '' ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                        <?php if (empty($activeRewardStudents)): ?>
                            <small class="text-danger">
                                You need to add an active student first.
                            </small>
                        <?php endif; ?>
                    </div>


                    <!-- MESSAGE -->

                    <div class="mb-3">
                        <label class="form-label">Message (Optional)</label>

                        <input type="text" name="message"
                               class="form-control"
                               maxlength="255"
                               placeholder="Great job! Keep it up!">
                    </div>


                    <!-- REWARD ASSETS -->

                    <label class="form-label fw-semibold">Choose Reward</label>

                    <?php if (empty($rewardAssets)): ?>

                        <div class="alert alert-warning">
                            No active reward assets available. Please contact the administrator.
                        </div>

                    <?php else: ?>

                        <div class="row g-3">

                            <?php foreach ($rewardAssets as $asset): ?>

                                <div class="col-md-3 col-6">

                                    <label class="reward-option border rounded p-3 text-center d-block h-100"
                                           style="cursor:pointer;">

                                        <input type="radio"
                                               name="reward_asset_id"
                                               value="<?= (int)$asset['id'] ?>"
                                               class="form-check-input mb-2"
                                               required>

                                        <img src="<?= h(rewardImageUrl($asset['image_path'])) ?>"
                                             alt="<?= h($asset['reward_name']) ?>"
                                             style="width:85px;height:85px;object-fit:contain;display:block;margin:auto;">

                                        <div class="fw-semibold small mt-2">
                                            <?= h($asset['reward_name']) ?>
                                        </div>

                                        <small class="text-muted">
                                            <?= h(ucfirst($asset['reward_type'])) ?>
                                        </small>

                                    </label>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit"
                            class="btn btn-success"
                            <?= empty($sessions) || empty($activeRewardStudents) || empty($rewardAssets) ? 'disabled' : '' ?>>
                        <i class="bi bi-gift me-1"></i> Give Reward
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<style>
.reward-option {
    transition: all .2s ease;
}

.reward-option:hover {
    border-color: var(--bs-success) !important;
    background: #f0fff4;
}

.reward-option:has(input:checked) {
    border: 2px solid var(--bs-success) !important;
    background: #f0fff4;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('giveRewardForm');

    if (form) {
        form.addEventListener('submit', function (event) {

            const student = form.querySelector('[name="student_id"]');
            const session = form.querySelector('[name="session_id"]');
            const reward = form.querySelector('[name="reward_asset_id"]:checked');

            if (!session.value || !student.value || !reward) {
                event.preventDefault();
                alert('Please select a session, student, and reward.');
                return;
            }

            if (!confirm('Are you sure you want to give this reward?')) {
                event.preventDefault();
            }

        });
    }

});
</script>