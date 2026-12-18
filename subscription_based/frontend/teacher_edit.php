
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = currentUser();
$isAdmin = isAdmin();
$isTeacher = isTeacher();

if (!$isAdmin) {
    http_response_code(403);
    exit('Unauthorized access.');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$pageTitle = 'Teacher Profile';
$currentPage = 'teachers';

$teacherId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$teacherId) {
    header('Location: teachers.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);


// FETCH TEACHER

$stmt = $pdo->prepare("
    SELECT *
    FROM users
    WHERE id = ?
    AND role = 'teacher'
    LIMIT 1
");

$stmt->execute([$teacherId]);

$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    http_response_code(404);
    exit('Teacher not found.');
}


// UPDATE PROFILE

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'Invalid security token.';

    } else {

        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($fullName === '' || strlen($fullName) > 150) {

            $error = 'Please enter a valid full name.';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {

            $error = 'Please enter a valid email address.';

        } else {

            // CHECK DUPLICATE EMAIL

            $check = $pdo->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                AND id != ?
                LIMIT 1
            ");

            $check->execute([$email, $teacherId]);

            if ($check->fetch()) {

                $error = 'Email address is already being used.';

            } else {

                $profileImage = $teacher['profile_image'];
                $newImagePath = null;

                // IMAGE UPLOAD

                if (
                    isset($_FILES['profile_image']) &&
                    $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE
                ) {

                    if ($_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {

                        $error = 'Image upload failed.';

                    } elseif ($_FILES['profile_image']['size'] > 2 * 1024 * 1024) {

                        $error = 'Image must not exceed 2MB.';

                    } else {

                        $tmpFile = $_FILES['profile_image']['tmp_name'];

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($tmpFile);

                        $allowedTypes = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        if (!isset($allowedTypes[$mime]) || !getimagesize($tmpFile)) {

                            $error = 'Only JPG, PNG, and WEBP images are allowed.';

                        } else {

                            $uploadDir = __DIR__ . '/../uploads/profiles/';

                            if (!is_dir($uploadDir)) {
                                mkdir($uploadDir, 0755, true);
                            }

                            $filename = bin2hex(random_bytes(16)) .
                                '.' . $allowedTypes[$mime];

                            $destination = $uploadDir . $filename;

                            if (move_uploaded_file($tmpFile, $destination)) {

                                $newImagePath = 'uploads/profiles/' . $filename;
                                $profileImage = $newImagePath;

                            } else {

                                $error = 'Unable to save profile image.';

                            }
                        }
                    }
                }

                if ($error === '') {

                    try {

                        $stmt = $pdo->prepare("
                            UPDATE users
                            SET
                                full_name = ?,
                                email = ?,
                                profile_image = ?
                            WHERE id = ?
                            AND role = 'teacher'
                        ");

                        $stmt->execute([
                            $fullName,
                            $email,
                            $profileImage,
                            $teacherId
                        ]);

                        // REMOVE OLD IMAGE AFTER SUCCESSFUL UPDATE

                        if ($newImagePath !== null && !empty($teacher['profile_image'])) {

                            $oldImage = $teacher['profile_image'];

                            if (
                                strpos($oldImage, 'uploads/profiles/') === 0
                            ) {

                                $oldPath = __DIR__ . '/../' . $oldImage;

                                if (is_file($oldPath)) {
                                    unlink($oldPath);
                                }
                            }
                        }

                        $_SESSION['success'] = 'Teacher profile updated successfully.';

                        header('Location: teacher_edit.php?id=' . $teacherId);
                        exit;

                    } catch (PDOException $e) {

                        error_log('Teacher profile update: ' . $e->getMessage());

                        if ($newImagePath !== null) {
                            $newPath = __DIR__ . '/../' . $newImagePath;

                            if (is_file($newPath)) {
                                unlink($newPath);
                            }
                        }

                        $error = 'Unable to update teacher profile.';
                    }
                }
            }
        }
    }

    // Keep entered values after validation errors

    $teacher['full_name'] = $fullName;
    $teacher['email'] = $email;

    if (!empty($profileImage) && $error !== '') {
        $teacher['profile_image'] = $profileImage;
    }
}


// FETCH LATEST SUBSCRIPTION

$stmt = $pdo->prepare("
    SELECT *
    FROM teacher_subscriptions
    WHERE teacher_id = ?
    ORDER BY created_at DESC
    LIMIT 1
");

$stmt->execute([$teacherId]);

$subscription = $stmt->fetch(PDO::FETCH_ASSOC);


// PROFILE IMAGE

$profileImageUrl = '';

if (!empty($teacher['profile_image'])) {

    $profileImageUrl = '../' . ltrim($teacher['profile_image'], '/');

}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">

    <main class="page-content">

        <!-- HEADER -->

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

            <div>
                <h3 class="fw-bold mb-1">Teacher Profile</h3>

                <p class="text-secondary mb-0">
                    View and manage teacher account information.
                </p>
            </div>

            <a href="teachers.php" class="btn btn-light border mt-3 mt-md-0">
                <i class="bi bi-arrow-left me-1"></i>
                Back to Teachers
            </a>

        </div>


        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-2"></i>
                <?= e($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>


        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?= e($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>


        <div class="row g-4">

            <!-- PROFILE INFORMATION -->

            <div class="col-12 col-xl-8">

                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-1">Personal Information</h5>

                        <p class="text-secondary small mb-4">
                            Update the teacher's personal information.
                        </p>

                        <form method="POST"
                              enctype="multipart/form-data">

                            <input type="hidden"
                                   name="csrf_token"
                                   value="<?= e($_SESSION['csrf_token']) ?>">

                            <!-- PROFILE IMAGE -->

                            <div class="mb-4 text-center">

                                <div class="position-relative d-inline-block">

                                    <?php if ($profileImageUrl): ?>

                                        <img
                                            id="imagePreview"
                                            src="<?= e($profileImageUrl) ?>"
                                            class="rounded-circle border"
                                            style="width:120px;height:120px;object-fit:cover;"
                                            alt="Teacher profile">

                                    <?php else: ?>

                                        <div id="imagePlaceholder"
                                             class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold"
                                             style="width:120px;height:120px;font-size:40px;">

                                            <?= strtoupper(substr($teacher['full_name'], 0, 1)) ?>

                                        </div>

                                        <img
                                            id="imagePreview"
                                            src=""
                                            class="rounded-circle border d-none"
                                            style="width:120px;height:120px;object-fit:cover;"
                                            alt="Teacher profile">

                                    <?php endif; ?>

                                </div>

                                <div class="mt-3">

                                    <label for="profile_image"
                                           class="btn btn-outline-primary btn-sm">

                                        <i class="bi bi-camera me-1"></i>
                                        Change Photo

                                    </label>

                                    <input
                                        type="file"
                                        name="profile_image"
                                        id="profile_image"
                                        class="d-none"
                                        accept="image/jpeg,image/png,image/webp">

                                    <div class="text-secondary small mt-2">
                                        JPG, PNG or WEBP. Maximum 2MB.
                                    </div>

                                </div>

                            </div>


                            <hr class="my-4">


                            <!-- FULL NAME -->

                            <div class="mb-3">

                                <label class="form-label fw-semibold">
                                    Full Name
                                </label>

                                <input
                                    type="text"
                                    name="full_name"
                                    class="form-control"
                                    maxlength="150"
                                    value="<?= e($teacher['full_name']) ?>"
                                    required>

                            </div>


                            <!-- EMAIL -->

                            <div class="mb-4">

                                <label class="form-label fw-semibold">
                                    Email Address
                                </label>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    maxlength="150"
                                    value="<?= e($teacher['email']) ?>"
                                    required>

                            </div>


                            <div class="d-flex justify-content-end gap-2">

                                <a href="teachers.php"
                                   class="btn btn-light border">
                                    Cancel
                                </a>

                                <button type="submit"
                                        class="btn btn-primary">

                                    <i class="bi bi-check-circle me-1"></i>
                                    Save Changes

                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>


            <!-- ACCOUNT INFORMATION -->

            <div class="col-12 col-xl-4">

                <div class="card border-0 shadow-sm mb-4">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-4">
                            Account Information
                        </h5>

                        <div class="mb-3">

                            <small class="text-secondary d-block mb-1">
                                Account ID
                            </small>

                            <strong>#<?= (int)$teacher['id'] ?></strong>

                        </div>

                        <div class="mb-3">

                            <small class="text-secondary d-block mb-1">
                                Account Status
                            </small>

                            <?php

                            $statusClass = [
                                'active' => 'success',
                                'inactive' => 'secondary',
                                'suspended' => 'danger'
                            ][$teacher['status']] ?? 'secondary';

                            ?>

                            <span class="badge bg-<?= $statusClass ?>-subtle text-<?= $statusClass ?> px-3 py-2">

                                <?= ucfirst(e($teacher['status'])) ?>

                            </span>

                        </div>

                        <div class="mb-3">

                            <small class="text-secondary d-block mb-1">
                                Registration Date
                            </small>

                            <strong>
                                <?= date('F d, Y', strtotime($teacher['created_at'])) ?>
                            </strong>

                        </div>

                        <div>

                            <small class="text-secondary d-block mb-1">
                                Email Address
                            </small>

                            <strong class="text-break">
                                <?= e($teacher['email']) ?>
                            </strong>

                        </div>

                    </div>

                </div>


                <!-- SUBSCRIPTION INFORMATION -->

                <div class="card border-0 shadow-sm">

                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-credit-card text-primary me-2"></i>
                            Subscription
                        </h5>

                        <?php if ($subscription): ?>

                            <div class="mb-3">

                                <small class="text-secondary d-block mb-1">
                                    Subscription Status
                                </small>

                                <strong>
                                    <?= ucfirst(e($subscription['status'])) ?>
                                </strong>

                            </div>

                            <div class="mb-3">

                                <small class="text-secondary d-block mb-1">
                                    Payment Status
                                </small>

                                <strong>
                                    <?= ucfirst(e($subscription['payment_status'])) ?>
                                </strong>

                            </div>

                            <div class="mb-3">

                                <small class="text-secondary d-block mb-1">
                                    Start Date
                                </small>

                                <strong>
                                    <?= date('M d, Y', strtotime($subscription['start_date'])) ?>
                                </strong>

                            </div>

                            <div>

                                <small class="text-secondary d-block mb-1">
                                    End Date
                                </small>

                                <strong>

                                    <?= !empty($subscription['end_date'])
                                        ? date('M d, Y', strtotime($subscription['end_date']))
                                        : 'No expiration date' ?>

                                </strong>

                            </div>

                        <?php else: ?>

                            <div class="text-center py-3">

                                <i class="bi bi-credit-card-2-front display-5 text-secondary"></i>

                                <p class="text-secondary small mt-3 mb-0">
                                    No subscription record found.
                                </p>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>


        <div class="text-center mt-5 mb-3">
            <small class="text-secondary">
                &copy; <?= date('Y') ?> Subscription Based.
                All rights reserved.
            </small>
        </div>

    </main>

</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('profile_image');
    const preview = document.getElementById('imagePreview');
    const placeholder = document.getElementById('imagePlaceholder');

    input.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) return;

        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            alert('Please select a JPG, PNG, or WEBP image.');
            this.value = '';
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert('Image must not exceed 2MB.');
            this.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {

            preview.src = event.target.result;
            preview.classList.remove('d-none');

            if (placeholder) {
                placeholder.classList.add('d-none');
            }
        };

        reader.readAsDataURL(file);

    });

});
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
