
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

$user = currentUser();
$isAdmin = isAdmin();
$isTeacher = isTeacher();

if (!$isAdmin) {
    http_response_code(403);
    exit('Unauthorized access.');
}

$currentPage = 'settings';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

function esc($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}


/**
 * Upload a branding image.
 * Returns the relative path, or null when no file was selected.
 */
function uploadBrandingImage($file, $type)
{
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The ' . $type . ' upload failed.');
    }

    $maxSize = ($type === 'logo') ? 2 * 1024 * 1024 : 1 * 1024 * 1024;

    if ((int)$file['size'] > $maxSize) {
        throw new RuntimeException(
            ucfirst($type) . ' must not exceed ' . ($type === 'logo' ? '2MB.' : '1MB.')
        );
    }

    if (
        empty($file['tmp_name']) ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        throw new RuntimeException('Invalid uploaded ' . $type . ' file.');
    }

    $imageInfo = @getimagesize($file['tmp_name']);

    if ($imageInfo === false) {
        throw new RuntimeException('The ' . $type . ' must be a valid image.');
    }

    $allowedTypes = [
        'image/png'  => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp'
    ];

    $mime = $imageInfo['mime'] ?? '';

    if (!isset($allowedTypes[$mime])) {
        throw new RuntimeException('Only PNG, JPG, and WEBP images are allowed.');
    }

    // Favicon images should be square to avoid distorted browser icons.
    if ($type === 'favicon' && (int)$imageInfo[0] !== (int)$imageInfo[1]) {
        throw new RuntimeException('The favicon image must be square (for example, 32 x 32 pixels).');
    }

    $uploadDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
        . DIRECTORY_SEPARATOR . 'branding' . DIRECTORY_SEPARATOR;

    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Unable to create the branding upload directory.');
    }

    $filename = $type . '_' . bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    $destination = $uploadDirectory . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Unable to save the uploaded ' . $type . '.');
    }

    return 'uploads/branding/' . $filename;
}

/**
 * Delete only files stored in this application's branding directory.
 */
function deleteBrandingFile($relativePath)
{
    if (!is_string($relativePath) || strpos($relativePath, 'uploads/branding/') !== 0) {
        return;
    }

    $filename = basename($relativePath);

    if ($filename === '' || $filename === '.' || $filename === '..') {
        return;
    }

    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
        . DIRECTORY_SEPARATOR . 'branding' . DIRECTORY_SEPARATOR . $filename;

    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/* =====================================
   DEFAULT SETTINGS
===================================== */

$defaults = [
    'system_name' => 'Subscription Based',
    'system_description' => 'Teaching Materials and Subscription Management System',
    'system_logo' => '',
    'system_favicon' => '',
    'school_name' => '',
    'school_address' => '',
    'school_email' => '',
    'school_contact' => '',

    'subscription_enabled' => '1',
    'default_subscription_days' => '30',
    'default_subscription_price' => '0',
    'default_access_type' => 'subscription',

    'gcash_account_name' => '',
    'gcash_number' => '',
    'gcash_instructions' => 'Send your payment through GCash and enter your reference number. Upload a screenshot of your payment before submitting your subscription request.',

    'max_upload_size_mb' => '50',
    'timezone' => 'Asia/Manila',
    'maintenance_mode' => '0'
];

$settings = $defaults;

/* =====================================
   LOAD SETTINGS
===================================== */

try {
    $stmt = $pdo->query("
        SELECT setting_key, setting_value
        FROM system_settings
    ");

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (array_key_exists($row['setting_key'], $defaults)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
} catch (PDOException $e) {
    $error = 'Unable to load system settings.';
}

/* =====================================
   DEFAULT SUBSCRIPTION PLANS
   Insert only if no plans exist.
===================================== */

try {
    $planCount = (int)$pdo->query("
        SELECT COUNT(*) FROM subscription_plans
    ")->fetchColumn();

    if ($planCount === 0) {
        $defaultPlans = [
            [
                'Monthly Plan',
                'Access to the teaching library for 30 days.',
                199.00,
                'monthly',
                30
            ],
            [
                'Quarterly Plan',
                'Access to the teaching library for 90 days.',
                499.00,
                'quarterly',
                90
            ],
            [
                'Annual Plan',
                'Access to the teaching library for 365 days.',
                1499.00,
                'yearly',
                365
            ]
        ];

        $insertPlan = $pdo->prepare("
            INSERT INTO subscription_plans
            (
                plan_name,
                description,
                price,
                billing_interval,
                duration_days,
                status
            )
            VALUES (?, ?, ?, ?, ?, 'active')
        ");

        foreach ($defaultPlans as $plan) {
            $insertPlan->execute($plan);
        }
    }
} catch (PDOException $e) {
    $error = 'Unable to initialize subscription plans. Please check your database table.';
}

/* =====================================
   SAVE SETTINGS
===================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {

        $newSettings = [
            'system_name' => trim($_POST['system_name'] ?? ''),
            'system_description' => trim($_POST['system_description'] ?? ''),
            'system_logo' => $settings['system_logo'] ?? '',
            'system_favicon' => $settings['system_favicon'] ?? '',
            'school_name' => trim($_POST['school_name'] ?? ''),
            'school_address' => trim($_POST['school_address'] ?? ''),
            'school_email' => trim($_POST['school_email'] ?? ''),
            'school_contact' => trim($_POST['school_contact'] ?? ''),

            'subscription_enabled' => isset($_POST['subscription_enabled']) ? '1' : '0',
            'default_subscription_days' => trim($_POST['default_subscription_days'] ?? '30'),
            'default_subscription_price' => trim($_POST['default_subscription_price'] ?? '0'),

            'gcash_account_name' => trim($_POST['gcash_account_name'] ?? ''),
            'gcash_number' => trim($_POST['gcash_number'] ?? ''),
            'gcash_instructions' => trim($_POST['gcash_instructions'] ?? ''),

            'default_access_type' => $_POST['default_access_type'] ?? 'subscription',
            'max_upload_size_mb' => trim($_POST['max_upload_size_mb'] ?? '50'),
            'timezone' => trim($_POST['timezone'] ?? 'Asia/Manila'),
            'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0'
        ];

        $submittedPlans = $_POST['plans'] ?? [];

        /* =====================================
           VALIDATE GENERAL SETTINGS
        ===================================== */

        if ($newSettings['system_name'] === '') {
            $error = 'System name is required.';

        } elseif (
            $newSettings['school_email'] !== '' &&
            !filter_var($newSettings['school_email'], FILTER_VALIDATE_EMAIL)
        ) {
            $error = 'Please enter a valid school email address.';

        } elseif (
            !ctype_digit($newSettings['default_subscription_days']) ||
            (int)$newSettings['default_subscription_days'] < 1
        ) {
            $error = 'Subscription duration must be at least 1 day.';

        } elseif (
            !is_numeric($newSettings['default_subscription_price']) ||
            (float)$newSettings['default_subscription_price'] < 0
        ) {
            $error = 'Please enter a valid default subscription price.';

        } elseif (
            !ctype_digit($newSettings['max_upload_size_mb']) ||
            (int)$newSettings['max_upload_size_mb'] < 1
        ) {
            $error = 'Maximum upload size must be at least 1 MB.';

        } elseif (
            !in_array($newSettings['default_access_type'], ['free', 'subscription'], true)
        ) {
            $error = 'Invalid default access type.';

        } elseif (
            !in_array($newSettings['timezone'], timezone_identifiers_list(), true)
        ) {
            $error = 'Invalid timezone selected.';
        }

        /* =====================================
           VALIDATE SUBSCRIPTION PLANS
        ===================================== */

        $validatedPlans = [];

        $allowedIntervals = [
            'monthly',
            'quarterly',
            'yearly',
            'lifetime'
        ];

        $allowedStatuses = [
            'active',
            'inactive'
        ];

        if ($error === '') {

            foreach ($submittedPlans as $index => $plan) {

                $planId = trim((string)($plan['id'] ?? ''));
                $planName = trim($plan['plan_name'] ?? '');
                $description = trim($plan['description'] ?? '');
                $price = trim((string)($plan['price'] ?? ''));
                $interval = $plan['billing_interval'] ?? 'monthly';
                $duration = trim((string)($plan['duration_days'] ?? ''));
                $status = $plan['status'] ?? 'active';

                // Ignore completely empty new rows.
                if (
                    $planId === '' &&
                    $planName === '' &&
                    $description === '' &&
                    $price === '' &&
                    $duration === ''
                ) {
                    continue;
                }

                if ($planName === '') {
                    $error = 'Plan name is required for every subscription plan.';
                    break;
                }

                if (
                    !is_numeric($price) ||
                    (float)$price < 0
                ) {
                    $error = 'Please enter a valid price for ' . $planName . '.';
                    break;
                }

                if (
                    !ctype_digit($duration) ||
                    (int)$duration < 1
                ) {
                    $error = 'Please enter a valid duration for ' . $planName . '.';
                    break;
                }

                if (!in_array($interval, $allowedIntervals, true)) {
                    $error = 'Invalid billing interval for ' . $planName . '.';
                    break;
                }

                if (!in_array($status, $allowedStatuses, true)) {
                    $error = 'Invalid status for ' . $planName . '.';
                    break;
                }

                $validatedPlans[] = [
                    'id' => $planId,
                    'plan_name' => $planName,
                    'description' => $description,
                    'price' => (float)$price,
                    'billing_interval' => $interval,
                    'duration_days' => (int)$duration,
                    'status' => $status
                ];
            }
        }

        /* =====================================
           PROCESS BRANDING UPLOADS
        ===================================== */

        $newBrandingFiles = [];

        if ($error === '') {
            try {
                $newLogo = uploadBrandingImage($_FILES['system_logo'] ?? null, 'logo');
                $newFavicon = uploadBrandingImage($_FILES['system_favicon'] ?? null, 'favicon');

                if ($newLogo !== null) {
                    $newSettings['system_logo'] = $newLogo;
                    $newBrandingFiles[] = $newLogo;
                }

                if ($newFavicon !== null) {
                    $newSettings['system_favicon'] = $newFavicon;
                    $newBrandingFiles[] = $newFavicon;
                }
            } catch (Throwable $e) {
                foreach ($newBrandingFiles as $uploadedPath) {
                    deleteBrandingFile($uploadedPath);
                }

                error_log('Branding upload error: ' . $e->getMessage());
                $error = $e->getMessage();
            }
        }

        /* =====================================
           SAVE EVERYTHING
        ===================================== */

        if ($error === '') {

            $oldLogo = $settings['system_logo'] ?? '';
            $oldFavicon = $settings['system_favicon'] ?? '';

            try {
                $pdo->beginTransaction();

                /* SAVE SYSTEM SETTINGS */

                $settingsSQL = "
                    INSERT INTO system_settings
                    (setting_key, setting_value)
                    VALUES (:setting_key, :setting_value)
                    ON DUPLICATE KEY UPDATE
                    setting_value = VALUES(setting_value)
                ";

                $settingsStmt = $pdo->prepare($settingsSQL);

                foreach ($newSettings as $key => $value) {
                    $settingsStmt->execute([
                        ':setting_key' => $key,
                        ':setting_value' => $value
                    ]);
                }

                /* SAVE SUBSCRIPTION PLANS */

                $existingIds = $pdo->query("
                    SELECT id FROM subscription_plans
                ")->fetchAll(PDO::FETCH_COLUMN);

                $existingIds = array_map('strval', $existingIds);

                $updatePlan = $pdo->prepare("
                    UPDATE subscription_plans
                    SET
                        plan_name = :plan_name,
                        description = :description,
                        price = :price,
                        billing_interval = :billing_interval,
                        duration_days = :duration_days,
                        status = :status
                    WHERE id = :id
                ");

                $insertPlan = $pdo->prepare("
                    INSERT INTO subscription_plans
                    (
                        plan_name,
                        description,
                        price,
                        billing_interval,
                        duration_days,
                        status
                    )
                    VALUES
                    (
                        :plan_name,
                        :description,
                        :price,
                        :billing_interval,
                        :duration_days,
                        :status
                    )
                ");

                foreach ($validatedPlans as $plan) {

                    $planData = [
                        ':plan_name' => $plan['plan_name'],
                        ':description' => $plan['description'],
                        ':price' => $plan['price'],
                        ':billing_interval' => $plan['billing_interval'],
                        ':duration_days' => $plan['duration_days'],
                        ':status' => $plan['status']
                    ];

                    if ($plan['id'] !== '') {

                        if (!in_array($plan['id'], $existingIds, true)) {
                            throw new RuntimeException('Invalid subscription plan selected.');
                        }

                        $planData[':id'] = (int)$plan['id'];

                        $updatePlan->execute($planData);

                    } else {

                        $insertPlan->execute($planData);
                    }
                }

                $pdo->commit();

                if (
                    !empty($newSettings['system_logo']) &&
                    $newSettings['system_logo'] !== $oldLogo
                ) {
                    deleteBrandingFile($oldLogo);
                }

                if (
                    !empty($newSettings['system_favicon']) &&
                    $newSettings['system_favicon'] !== $oldFavicon
                ) {
                    deleteBrandingFile($oldFavicon);
                }

                $settings = $newSettings;
                $success = 'Settings, branding, subscription plans, and GCash configuration successfully saved!';

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                foreach ($newBrandingFiles as $uploadedPath) {
                    deleteBrandingFile($uploadedPath);
                }

                error_log('Settings save error: ' . $e->getMessage());

                $error = 'Failed to save settings. Please check your database and try again.';
                $settings = $newSettings;
            }
        } else {
            $settings = $newSettings;
        }
    }
}

/* =====================================
   LOAD SUBSCRIPTION PLANS
===================================== */

try {
    $stmt = $pdo->query("
        SELECT *
        FROM subscription_plans
        ORDER BY id ASC
    ");

    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $plans = [];
    $error = $error ?: 'Unable to load subscription plans.';
}

/* =====================================
   TIMEZONE OPTIONS
===================================== */

$timezones = [
    'Asia/Manila' => 'Asia/Manila (Philippines)',
    'Asia/Singapore' => 'Asia/Singapore',
    'Asia/Tokyo' => 'Asia/Tokyo',
    'Asia/Hong_Kong' => 'Asia/Hong_Kong',
    'UTC' => 'UTC'
];

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';
?>

<style>
/* =====================================
   SETTINGS PAGE
===================================== */

.settings-heading {
    margin-bottom: 25px;
}

.settings-heading h2 {
    font-size: 25px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 6px;
}

.settings-heading p {
    color: #64748b;
    margin: 0;
    font-size: 14px;
}

.settings-card {
    width: 100%;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    margin-bottom: 22px;
    overflow: hidden;
}

.settings-card-header {
    padding: 18px 22px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    gap: 12px;
}

.settings-card-header .icon-box {
    width: 40px;
    height: 40px;
    min-width: 40px;
    border-radius: 10px;
    background: #eff6ff;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

.settings-card-header h5 {
    font-size: 16px;
    font-weight: 700;
    margin: 0;
    color: #1e293b;
}

.settings-card-header small {
    color: #64748b;
    font-size: 12px;
}

.settings-card-body {
    padding: 22px;
}

.settings-card .form-label {
    font-weight: 600;
    color: #334155;
    font-size: 13px;
    margin-bottom: 7px;
}

.settings-card .form-control,
.settings-card .form-select {
    width: 100%;
    min-height: 43px;
    border-color: #cbd5e1;
    border-radius: 7px;
    font-size: 14px;
}

.settings-card textarea.form-control {
    min-height: 90px;
    resize: vertical;
}

.settings-card .form-control:focus,
.settings-card .form-select:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
}

.settings-card .input-group-text {
    background: #f8fafc;
    border-color: #cbd5e1;
    color: #475569;
    font-size: 13px;
}

.setting-toggle {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 15px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    margin-bottom: 20px;
    background: #fff;
}

.setting-toggle strong {
    display: block;
    color: #334155;
    font-size: 14px;
    margin-bottom: 3px;
}

.setting-toggle small {
    color: #64748b;
    font-size: 12px;
}

.setting-toggle .form-check {
    margin: 0;
    padding-left: 2.5em;
}

.setting-toggle .form-check-input {
    cursor: pointer;
    width: 2.3em;
    height: 1.2em;
    margin-top: 0;
}

.setting-toggle .form-check-input:checked {
    background-color: #2563eb;
    border-color: #2563eb;
}

.settings-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    padding: 5px 0 30px;
}

.btn-save-settings {
    background: #2563eb;
    border: none;
    color: #fff;
    padding: 11px 24px;
    border-radius: 7px;
    font-weight: 600;
    font-size: 14px;
    transition: .2s ease;
}

.btn-save-settings:hover {
    background: #1d4ed8;
    color: #fff;
}

.btn-add-plan {
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #bfdbfe;
    padding: 9px 15px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
}

.btn-add-plan:hover {
    background: #dbeafe;
    color: #1d4ed8;
}

.btn-remove-plan {
    background: #fff1f2;
    color: #e11d48;
    border: 1px solid #fecdd3;
    padding: 8px 12px;
    border-radius: 7px;
    font-size: 13px;
}

.plan-item {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px;
    margin-bottom: 15px;
    background: #fff;
}

.plan-item:last-child {
    margin-bottom: 0;
}

.plan-item-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 16px;
}

.plan-item-heading strong {
    color: #334155;
    font-size: 14px;
}

.plan-status-active {
    color: #15803d;
    background: #dcfce7;
}

.plan-status-inactive {
    color: #64748b;
    background: #f1f5f9;
}

.settings-card .alert {
    border-radius: 9px;
    font-size: 14px;
}

@media (max-width: 768px) {
    .settings-heading h2 {
        font-size: 22px;
    }

    .settings-card-header {
        padding: 15px;
    }

    .settings-card-body {
        padding: 17px;
    }

    .settings-actions {
        justify-content: stretch;
    }

    .btn-save-settings {
        width: 100%;
    }

    .plan-item {
        padding: 14px;
    }
}
</style>

<div class="main-wrapper">
<main class="page-content">

    <!-- PAGE HEADER -->

    <div class="settings-heading">
        <h2>
            <i class="bi bi-gear me-2"></i>
            System Settings
        </h2>
        <p>Manage your school's information, subscription plans, GCash payments, and system configuration.</p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            <?= esc($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-circle me-2"></i>
            <?= esc($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= esc($_SESSION['csrf_token']) ?>"
        >

        <!-- SCHOOL INFORMATION -->

        <div class="settings-card">

            <div class="settings-card-header">
                <div class="icon-box">
                    <i class="bi bi-building"></i>
                </div>

                <div>
                    <h5>School Information</h5>
                    <small>Basic information about your school or institution.</small>
                </div>
            </div>

            <div class="settings-card-body">
                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">School Name</label>
                        <input
                            type="text"
                            name="school_name"
                            class="form-control"
                            value="<?= esc($settings['school_name']) ?>"
                            placeholder="Enter school name"
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">School Email</label>
                        <input
                            type="email"
                            name="school_email"
                            class="form-control"
                            value="<?= esc($settings['school_email']) ?>"
                            placeholder="school@example.com"
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Contact Number</label>
                        <input
                            type="text"
                            name="school_contact"
                            class="form-control"
                            value="<?= esc($settings['school_contact']) ?>"
                            placeholder="Enter contact number"
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">School Address</label>
                        <input
                            type="text"
                            name="school_address"
                            class="form-control"
                            value="<?= esc($settings['school_address']) ?>"
                            placeholder="Enter school address"
                        >
                    </div>

                </div>
            </div>
        </div>

        <!-- GENERAL SETTINGS -->

        <div class="settings-card">

            <div class="settings-card-header">
                <div class="icon-box">
                    <i class="bi bi-sliders"></i>
                </div>

                <div>
                    <h5>General Settings</h5>
                    <small>Customize the name and description of the system.</small>
                </div>
            </div>

            <div class="settings-card-body">

                <div class="mb-3">
                    <label class="form-label">System Name</label>
                    <input
                        type="text"
                        name="system_name"
                        class="form-control"
                        value="<?= esc($settings['system_name']) ?>"
                        required
                    >
                </div>

                <div>
                    <label class="form-label">System Description</label>
                    <textarea
                        name="system_description"
                        class="form-control"
                        rows="3"
                    ><?= esc($settings['system_description']) ?></textarea>
                </div>

            </div>
        </div>

        <!-- BRANDING CONFIGURATION -->

        <div class="settings-card">

            <div class="settings-card-header">
                <div class="icon-box">
                    <i class="bi bi-palette"></i>
                </div>

                <div>
                    <h5>Branding Configuration</h5>
                    <small>Upload the logo and favicon used by your system.</small>
                </div>
            </div>

            <div class="settings-card-body">

                <div class="row g-4">

                    <div class="col-md-6">
                        <label class="form-label">System Logo</label>

                        <div class="border rounded p-3 mb-3 d-flex align-items-center justify-content-center"
                             style="min-height:120px;background:#f8fafc;">
                            <?php if (!empty($settings['system_logo'])): ?>
                                <img
                                    src="../<?= esc($settings['system_logo']) ?>"
                                    alt="Current System Logo"
                                    style="max-width:100%;max-height:100px;object-fit:contain;"
                                >
                            <?php else: ?>
                                <span class="text-muted small">No system logo uploaded</span>
                            <?php endif; ?>
                        </div>

                        <input
                            type="file"
                            name="system_logo"
                            class="form-control"
                            accept="image/png,image/jpeg,image/webp"
                        >

                        <small class="text-muted">
                            PNG, JPG, or WEBP. Maximum 2MB. Transparent PNG is recommended.
                            Leave empty to keep the current logo.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">System Favicon</label>

                        <div class="border rounded p-3 mb-3 d-flex align-items-center justify-content-center"
                             style="min-height:120px;background:#f8fafc;">
                            <?php if (!empty($settings['system_favicon'])): ?>
                                <img
                                    src="../<?= esc($settings['system_favicon']) ?>"
                                    alt="Current System Favicon"
                                    style="width:48px;height:48px;object-fit:contain;"
                                >
                            <?php else: ?>
                                <span class="text-muted small">No favicon uploaded</span>
                            <?php endif; ?>
                        </div>

                        <input
                            type="file"
                            name="system_favicon"
                            class="form-control"
                            accept="image/png,image/jpeg,image/webp"
                        >

                        <small class="text-muted">
                            PNG, JPG, or WEBP. Maximum 1MB. Use a square image,
                            preferably 32 x 32 or 48 x 48 pixels.
                            Leave empty to keep the current favicon.
                        </small>
                    </div>

                </div>

            </div>
        </div>

        <!-- SUBSCRIPTION CONFIGURATION -->

        <div class="settings-card">

            <div class="settings-card-header">
                <div class="icon-box">
                    <i class="bi bi-credit-card"></i>
                </div>

                <div>
                    <h5>Subscription Configuration</h5>
                    <small>Configure subscription availability and default settings.</small>
                </div>
            </div>

            <div class="settings-card-body">

                <div class="setting-toggle">
                    <div>
                        <strong>Enable Subscriptions</strong>
                        <small>Allow teachers to subscribe to the teaching library.</small>
                    </div>

                    <div class="form-check form-switch">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="subscription_enabled"
                            value="1"
                            <?= $settings['subscription_enabled'] === '1' ? 'checked' : '' ?>
                        >
                    </div>
                </div>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Default Subscription Duration</label>
                        <div class="input-group">
                            <input
                                type="number"
                                min="1"
                                name="default_subscription_days"
                                class="form-control"
                                value="<?= esc($settings['default_subscription_days']) ?>"
                                required
                            >
                            <span class="input-group-text">Days</span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Default Subscription Price (₱)</label>
                        <input
                            type="number"
                            min="0"
                            step="0.01"
                            name="default_subscription_price"
                            class="form-control"
                            value="<?= esc($settings['default_subscription_price']) ?>"
                            required
                        >
                    </div>

                </div>
            </div>
        </div>

        <!-- SUBSCRIPTION PLANS -->

        <div class="settings-card">

            <div class="settings-card-header">
                <div class="icon-box">
                    <i class="bi bi-tags"></i>
                </div>

                <div class="flex-grow-1">
                    <h5>Subscription Plans</h5>
                    <small>Manage the plans displayed on the teacher's My Subscription page.</small>
                </div>

                <button
                    type="button"
                    class="btn-add-plan"
                    id="addPlanBtn"
                >
                    <i class="bi bi-plus-lg me-1"></i>
                    Add Plan
                </button>
            </div>

            <div class="settings-card-body">

                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    Inactive plans will not be available for new subscription requests. Existing subscriptions will not be deleted.
                </div>

                <div id="plansContainer">

                    <?php foreach ($plans as $index => $plan): ?>

                        <div class="plan-item">

                            <div class="plan-item-heading">
                                <strong>
                                    <i class="bi bi-card-list me-1"></i>
                                    Subscription Plan
                                </strong>

                                <button
                                    type="button"
                                    class="btn-remove-plan"
                                    onclick="removePlan(this)"
                                    title="Remove unsaved plan row"
                                >
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>

                            <input
                                type="hidden"
                                name="plans[<?= $index ?>][id]"
                                value="<?= (int)$plan['id'] ?>"
                            >

                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label class="form-label">Plan Name</label>
                                    <input
                                        type="text"
                                        name="plans[<?= $index ?>][plan_name]"
                                        class="form-control"
                                        value="<?= esc($plan['plan_name']) ?>"
                                        required
                                    >
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Price (₱)</label>
                                    <input
                                        type="number"
                                        name="plans[<?= $index ?>][price]"
                                        class="form-control"
                                        min="0"
                                        step="0.01"
                                        value="<?= esc($plan['price']) ?>"
                                        required
                                    >
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Description</label>
                                    <textarea
                                        name="plans[<?= $index ?>][description]"
                                        class="form-control"
                                        rows="2"
                                    ><?= esc($plan['description']) ?></textarea>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Billing Interval</label>
                                    <select
                                        name="plans[<?= $index ?>][billing_interval]"
                                        class="form-select"
                                    >
                                        <option value="monthly" <?= $plan['billing_interval'] === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                                        <option value="quarterly" <?= $plan['billing_interval'] === 'quarterly' ? 'selected' : '' ?>>Quarterly</option>
                                        <option value="yearly" <?= $plan['billing_interval'] === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                                        <option value="lifetime" <?= $plan['billing_interval'] === 'lifetime' ? 'selected' : '' ?>>Lifetime</option>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Duration</label>
                                    <div class="input-group">
                                        <input
                                            type="number"
                                            name="plans[<?= $index ?>][duration_days]"
                                            class="form-control"
                                            min="1"
                                            value="<?= esc($plan['duration_days']) ?>"
                                            required
                                        >
                                        <span class="input-group-text">Days</span>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Plan Status</label>
                                    <select
                                        name="plans[<?= $index ?>][status]"
                                        class="form-select"
                                    >
                                        <option value="active" <?= $plan['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= $plan['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>

                            </div>
                        </div>

                    <?php endforeach; ?>

                </div>

                <?php if (empty($plans)): ?>
                    <p class="text-muted mb-0">No subscription plans found. Add a plan to get started.</p>
                <?php endif; ?>

            </div>
        </div>

        <!-- GCASH CONFIGURATION -->

        <div class="settings-card">

            <div class="settings-card-header">
                <div class="icon-box">
                    <i class="bi bi-wallet2"></i>
                </div>

                <div>
                    <h5>GCash Payment Configuration</h5>
                    <small>Set the GCash account where teachers will send their subscription payments.</small>
                </div>
            </div>

            <div class="settings-card-body">

                <div class="alert alert-info">
                    <i class="bi bi-info-circle me-2"></i>
                    These details will be displayed on the teacher's subscription payment form.
                </div>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">GCash Account Name</label>
                        <input
                            type="text"
                            name="gcash_account_name"
                            class="form-control"
                            value="<?= esc($settings['gcash_account_name']) ?>"
                            placeholder="Enter GCash account name"
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">GCash Number</label>
                        <input
                            type="text"
                            name="gcash_number"
                            class="form-control"
                            value="<?= esc($settings['gcash_number']) ?>"
                            placeholder="09XX XXX XXXX"
                        >
                    </div>

                    <div class="col-12">
                        <label class="form-label">Payment Instructions</label>
                        <textarea
                            name="gcash_instructions"
                            class="form-control"
                            rows="4"
                            placeholder="Enter payment instructions for teachers"
                        ><?= esc($settings['gcash_instructions']) ?></textarea>
                    </div>

                </div>

                <div class="mt-3 small text-muted">
                    <i class="bi bi-shield-check me-1"></i>
                    Make sure the GCash account details are correct before accepting payments.
                </div>

            </div>
        </div>

        <!-- LIBRARY CONFIGURATION -->

        <div class="settings-card">

            <div class="settings-card-header">
                <div class="icon-box">
                    <i class="bi bi-book"></i>
                </div>

                <div>
                    <h5>Library Configuration</h5>
                    <small>Set the default access and upload configuration.</small>
                </div>
            </div>

            <div class="settings-card-body">

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Default Material Access</label>

                        <select name="default_access_type" class="form-select">
                            <option
                                value="subscription"
                                <?= $settings['default_access_type'] === 'subscription' ? 'selected' : '' ?>
                            >
                                Subscription Only
                            </option>

                            <option
                                value="free"
                                <?= $settings['default_access_type'] === 'free' ? 'selected' : '' ?>
                            >
                                Free Access
                            </option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Maximum Upload Size</label>

                        <div class="input-group">
                            <input
                                type="number"
                                min="1"
                                name="max_upload_size_mb"
                                class="form-control"
                                value="<?= esc($settings['max_upload_size_mb']) ?>"
                                required
                            >
                            <span class="input-group-text">MB</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- SYSTEM CONFIGURATION -->

        <div class="settings-card">

            <div class="settings-card-header">
                <div class="icon-box">
                    <i class="bi bi-wrench-adjustable"></i>
                </div>

                <div>
                    <h5>System Configuration</h5>
                    <small>Manage timezone and maintenance settings.</small>
                </div>
            </div>

            <div class="settings-card-body">

                <div class="mb-3">
                    <label class="form-label">System Timezone</label>

                    <select name="timezone" class="form-select">

                        <?php foreach ($timezones as $value => $label): ?>

                            <option
                                value="<?= esc($value) ?>"
                                <?= $settings['timezone'] === $value ? 'selected' : '' ?>
                            >
                                <?= esc($label) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="setting-toggle">
                    <div>
                        <strong>Maintenance Mode</strong>
                        <small>Enable or disable maintenance mode for the system.</small>
                    </div>

                    <div class="form-check form-switch">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            name="maintenance_mode"
                            value="1"
                            <?= $settings['maintenance_mode'] === '1' ? 'checked' : '' ?>
                        >
                    </div>
                </div>

            </div>
        </div>

        <!-- SAVE BUTTON -->

        <div class="settings-actions">
            <button
                type="submit"
                name="save_settings"
                class="btn btn-save-settings"
            >
                <i class="bi bi-check-lg me-2"></i>
                Save All Settings
            </button>
        </div>

    </form>

</main>
</div>

<!-- ADD PLAN TEMPLATE -->

<template id="planTemplate">
    <div class="plan-item">

        <div class="plan-item-heading">
            <strong>
                <i class="bi bi-card-list me-1"></i>
                New Subscription Plan
            </strong>

            <button
                type="button"
                class="btn-remove-plan"
                onclick="removePlan(this)"
            >
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <input type="hidden" name="plans[__INDEX__][id]" value="">

        <div class="row g-3">

            <div class="col-md-6">
                <label class="form-label">Plan Name</label>
                <input
                    type="text"
                    name="plans[__INDEX__][plan_name]"
                    class="form-control"
                    placeholder="e.g. Semi-Annual Plan"
                    required
                >
            </div>

            <div class="col-md-6">
                <label class="form-label">Price (₱)</label>
                <input
                    type="number"
                    name="plans[__INDEX__][price]"
                    class="form-control"
                    min="0"
                    step="0.01"
                    value="0"
                    required
                >
            </div>

            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea
                    name="plans[__INDEX__][description]"
                    class="form-control"
                    rows="2"
                    placeholder="Describe this subscription plan"
                ></textarea>
            </div>

            <div class="col-md-4">
                <label class="form-label">Billing Interval</label>
                <select
                    name="plans[__INDEX__][billing_interval]"
                    class="form-select"
                >
                    <option value="monthly">Monthly</option>
                    <option value="quarterly">Quarterly</option>
                    <option value="yearly">Yearly</option>
                    <option value="lifetime">Lifetime</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Duration</label>
                <div class="input-group">
                    <input
                        type="number"
                        name="plans[__INDEX__][duration_days]"
                        class="form-control"
                        min="1"
                        value="30"
                        required
                    >
                    <span class="input-group-text">Days</span>
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Plan Status</label>
                <select
                    name="plans[__INDEX__][status]"
                    class="form-select"
                >
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

        </div>
    </div>
</template>

<script>
let planIndex = <?= count($plans) ?>;

document.getElementById('addPlanBtn').addEventListener('click', function () {

    const template = document.getElementById('planTemplate');
    const container = document.getElementById('plansContainer');

    let html = template.innerHTML.replaceAll('__INDEX__', planIndex);

    container.insertAdjacentHTML('beforeend', html);

    planIndex++;
});

function removePlan(button) {

    const planItem = button.closest('.plan-item');
    const idInput = planItem.querySelector('input[type="hidden"]');

    // Existing plans cannot be deleted here.
    // Change their status to Inactive instead.
    if (idInput && idInput.value !== '') {
        alert('Existing plans cannot be deleted. Set the plan status to Inactive instead.');
        return;
    }

    planItem.remove();
}
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
