
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('teacher');

$user = currentUser();
$userId = (int) $user['id'];

$isAdmin = isAdmin();
$isTeacher = isTeacher();

$pageTitle = 'My Profile';
$currentPage = 'profile';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

// Get latest user information
$stmt = $pdo->prepare("
    SELECT id, full_name, email, role, status,
           profile_image, created_at, password
    FROM users
    WHERE id = :id
    LIMIT 1
");
$stmt->execute(['id' => $userId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    http_response_code(404);
    exit('User account not found.');
}

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['csrf_token'],
        $_POST['csrf_token'] ?? ''
    )) {
        $_SESSION['error'] = 'Invalid request. Please try again.';
        header('Location: profile.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    try {

        if ($action === 'update_profile') {

            $fullName = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($fullName === '' || $email === '') {
                throw new Exception('Full name and email are required.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Please enter a valid email address.');
            }

            $stmt = $pdo->prepare("
                SELECT id FROM users
                WHERE email = :email AND id != :id
                LIMIT 1
            ");
            $stmt->execute([
                'email' => $email,
                'id' => $userId
            ]);

            if ($stmt->fetch()) {
                throw new Exception('Email address is already being used.');
            }

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE users
                SET full_name = :name,
                    email = :email
                WHERE id = :id
            ");

            $stmt->execute([
                'name' => $fullName,
                'email' => $email,
                'id' => $userId
            ]);

            $_SESSION['full_name'] = $fullName;
            $_SESSION['email'] = $email;

            $pdo->commit();

            $_SESSION['success'] = 'Profile information updated successfully.';
        }

        elseif ($action === 'change_password') {

            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (
                $currentPassword === '' ||
                $newPassword === '' ||
                $confirmPassword === ''
            ) {
                throw new Exception('Please complete all password fields.');
            }

            if (!password_verify($currentPassword, $profile['password'])) {
                throw new Exception('Current password is incorrect.');
            }

            if (strlen($newPassword) < 8) {
                throw new Exception('New password must be at least 8 characters.');
            }

            if ($newPassword !== $confirmPassword) {
                throw new Exception('New passwords do not match.');
            }

            $hashedPassword = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare("
                UPDATE users
                SET password = :password
                WHERE id = :id
            ");

            $stmt->execute([
                'password' => $hashedPassword,
                'id' => $userId
            ]);

            $_SESSION['success'] = 'Password changed successfully.';
        }

        elseif ($action === 'upload_photo') {

            if (
                !isset($_FILES['profile_image']) ||
                $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK
            ) {
                throw new Exception('Please select a valid image.');
            }

            $file = $_FILES['profile_image'];

            if ($file['size'] > 2 * 1024 * 1024) {
                throw new Exception('Image must not exceed 2MB.');
            }

            $imageInfo = getimagesize($file['tmp_name']);

            if (!$imageInfo) {
                throw new Exception('Invalid image file.');
            }

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];

            $mime = $imageInfo['mime'];

            if (!isset($allowedTypes[$mime])) {
                throw new Exception('Only JPG, PNG, and WEBP images are allowed.');
            }

            $uploadDir = __DIR__ . '/../uploads/profiles/';

            if (!is_dir($uploadDir)) {
                if (!mkdir($uploadDir, 0755, true)) {
                    throw new Exception('Unable to create upload directory.');
                }
            }

            $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
            $destination = $uploadDir . $filename;

            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                throw new Exception('Unable to upload profile picture.');
            }

            $relativePath = 'uploads/profiles/' . $filename;

            $stmt = $pdo->prepare("
                UPDATE users
                SET profile_image = :image
                WHERE id = :id
            ");

            $stmt->execute([
                'image' => $relativePath,
                'id' => $userId
            ]);

            // Remove previous image only if it belongs to this upload directory.
            $oldImage = $profile['profile_image'] ?? '';

            if (
                $oldImage &&
                strpos($oldImage, 'uploads/profiles/') === 0 &&
                basename($oldImage) === substr($oldImage, strlen('uploads/profiles/'))
            ) {
                $oldPath = __DIR__ . '/../' . $oldImage;

                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }

            $_SESSION['success'] = 'Profile picture updated successfully.';
        }

        else {
            throw new Exception('Invalid request.');
        }

    } catch (Throwable $ex) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if ($action === 'upload_photo' && isset($destination) && is_file($destination)) {
            @unlink($destination);
        }

        $_SESSION['error'] = $ex instanceof PDOException
            ? 'Unable to update your profile. Please try again.'
            : $ex->getMessage();
    }

    header('Location: profile.php');
    exit;
}

// Reload profile information
$stmt = $pdo->prepare("
    SELECT id, full_name, email, role, status,
           profile_image, created_at
    FROM users
    WHERE id = :id
    LIMIT 1
");
$stmt->execute(['id' => $userId]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Get subscription information
$stmt = $pdo->prepare("
    SELECT ts.status, ts.start_date, ts.end_date,
           ts.payment_status, sp.plan_name, sp.price
    FROM teacher_subscriptions ts
    LEFT JOIN subscription_plans sp ON sp.id = ts.plan_id
    WHERE ts.teacher_id = :teacher_id
    ORDER BY
        CASE
            WHEN ts.status = 'active'
                 AND (ts.end_date IS NULL OR ts.end_date >= NOW())
            THEN 1
            WHEN ts.status = 'pending' THEN 2
            ELSE 3
        END,
        ts.created_at DESC
    LIMIT 1
");
$stmt->execute(['teacher_id' => $userId]);
$subscription = $stmt->fetch(PDO::FETCH_ASSOC);

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
?>

<div class="main-wrapper">
<main class="page-content">

    <div class="container-fluid">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold mb-1">My Profile</h3>
                <p class="text-muted mb-0">
                    Manage your personal information and account settings.
                </p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= e($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= e($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">

            <!-- PROFILE CARD -->
            <div class="col-lg-4">

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body text-center p-4">

                        <?php
                        $image = $profile['profile_image'] ?? '';
                        $imageUrl = '../' . ltrim($image, '/');
                        ?>

                        <img
                            src="<?= $image ? e($imageUrl) : 'https://ui-avatars.com/api/?name=' . urlencode($profile['full_name']) . '&background=0D6EFD&color=fff&size=150' ?>"
                            class="rounded-circle mb-3"
                            width="130"
                            height="130"
                            style="object-fit:cover;"
                            alt="Profile Picture"
                        >

                        <h5 class="fw-bold mb-1">
                            <?= e($profile['full_name']) ?>
                        </h5>

                        <p class="text-muted mb-2">
                            <?= e($profile['email']) ?>
                        </p>

                        <span class="badge bg-primary">
                            Teacher
                        </span>

                        <hr>

                        <form method="POST" enctype="multipart/form-data">

                            <input type="hidden" name="csrf_token"
                                   value="<?= e($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="upload_photo">

                            <div class="mb-3 text-start">
                                <label class="form-label fw-semibold">
                                    Change Profile Picture
                                </label>

                                <input
                                    type="file"
                                    name="profile_image"
                                    class="form-control"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                >

                                <small class="text-muted">
                                    JPG, PNG, or WEBP. Maximum 2MB.
                                </small>
                            </div>

                            <button class="btn btn-primary w-100">
                                <i class="bi bi-camera me-1"></i>
                                Upload Picture
                            </button>

                        </form>

                    </div>
                </div>

                <!-- ACCOUNT INFORMATION -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">

                        <h6 class="fw-bold mb-3">
                            <i class="bi bi-person-badge me-2"></i>
                            Account Information
                        </h6>

                        <div class="mb-3">
                            <small class="text-muted">User ID</small>
                            <div class="fw-semibold">#<?= e($profile['id']) ?></div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">Account Status</small>
                            <div>
                                <span class="badge <?= $profile['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= e(ucfirst($profile['status'])) ?>
                                </span>
                            </div>
                        </div>

                        <div>
                            <small class="text-muted">Date Registered</small>
                            <div class="fw-semibold">
                                <?= date('F d, Y', strtotime($profile['created_at'])) ?>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

            <!-- PROFILE SETTINGS -->
            <div class="col-lg-8">

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-1">Personal Information</h5>
                        <p class="text-muted mb-4">
                            Update your name and email address.
                        </p>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= e($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="update_profile">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Full Name</label>

                                <input
                                    type="text"
                                    name="full_name"
                                    class="form-control"
                                    maxlength="150"
                                    value="<?= e($profile['full_name']) ?>"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email Address</label>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    maxlength="150"
                                    value="<?= e($profile['email']) ?>"
                                    required
                                >
                            </div>

                            <button class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>
                                Save Changes
                            </button>

                        </form>

                    </div>
                </div>

                <!-- CHANGE PASSWORD -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-1">Change Password</h5>
                        <p class="text-muted mb-4">
                            Keep your account secure with a strong password.
                        </p>

                        <form method="POST">

                            <input type="hidden" name="csrf_token"
                                   value="<?= e($_SESSION['csrf_token']) ?>">

                            <input type="hidden" name="action" value="change_password">

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Current Password
                                </label>

                                <input
                                    type="password"
                                    name="current_password"
                                    class="form-control"
                                    autocomplete="current-password"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    New Password
                                </label>

                                <input
                                    type="password"
                                    name="new_password"
                                    class="form-control"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">
                                    Confirm New Password
                                </label>

                                <input
                                    type="password"
                                    name="confirm_password"
                                    class="form-control"
                                    minlength="8"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>

                            <button class="btn btn-dark">
                                <i class="bi bi-lock me-1"></i>
                                Update Password
                            </button>

                        </form>

                    </div>
                </div>

                <!-- SUBSCRIPTION -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">

                        <h5 class="fw-bold mb-3">
                            <i class="bi bi-credit-card me-2"></i>
                            Subscription Information
                        </h5>

                        <?php if ($subscription): ?>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <small class="text-muted">Current / Latest Plan</small>
                                    <h5 class="fw-bold mb-0">
                                        <?= e($subscription['plan_name'] ?? 'Subscription Plan') ?>
                                    </h5>
                                </div>

                                <?php
                                $subStatus = $subscription['status'];

                                if (
                                    $subStatus === 'active' &&
                                    $subscription['end_date'] !== null &&
                                    strtotime($subscription['end_date']) < time()
                                ) {
                                    $subStatus = 'expired';
                                }

                                $statusClass = [
                                    'active' => 'bg-success',
                                    'pending' => 'bg-warning text-dark',
                                    'expired' => 'bg-secondary',
                                    'cancelled' => 'bg-danger'
                                ][$subStatus] ?? 'bg-secondary';
                                ?>

                                <span class="badge <?= $statusClass ?>">
                                    <?= e(ucfirst($subStatus)) ?>
                                </span>
                            </div>

                            <div class="row g-3">

                                <div class="col-md-6">
                                    <small class="text-muted">Start Date</small>
                                    <div class="fw-semibold">
                                        <?= $subscription['start_date']
                                            ? date('M d, Y', strtotime($subscription['start_date']))
                                            : 'Not yet started' ?>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <small class="text-muted">Expiration Date</small>
                                    <div class="fw-semibold">
                                        <?= $subscription['end_date']
                                            ? date('M d, Y', strtotime($subscription['end_date']))
                                            : 'Not available' ?>
                                    </div>
                                </div>

                            </div>

                        <?php else: ?>

                            <p class="text-muted mb-3">
                                You don't have a subscription record yet.
                            </p>

                        <?php endif; ?>

                        <a href="subscriptions.php" class="btn btn-outline-primary mt-3">
                            <i class="bi bi-arrow-right-circle me-1"></i>
                            View My Subscription
                        </a>

                    </div>
                </div>

            </div>
        </div>

    </div>

</main>
</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
