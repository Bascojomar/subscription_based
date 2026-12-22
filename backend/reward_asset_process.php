<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../frontend/rewards.php');
    exit;
}

function reward_redirect(string $type, string $message): void
{
    $_SESSION['reward_flash'] = [
        'type' => $type,
        'message' => $message
    ];

    header('Location: ../frontend/rewards.php');
    exit;
}

function reward_remove_file(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }

    // Only delete files inside the rewards upload directory.
    $uploadDir = realpath(dirname(__DIR__) . '/uploads/rewards');

    if (!$uploadDir) {
        return;
    }

    $candidate = dirname(__DIR__) . '/' . ltrim($relativePath, '/');
    $realFile = realpath($candidate);

    if (
        $realFile &&
        is_file($realFile) &&
        strpos($realFile, $uploadDir . DIRECTORY_SEPARATOR) === 0
    ) {
        @unlink($realFile);
    }
}

function reward_upload_image(): ?string
{
    if (
        !isset($_FILES['reward_image']) ||
        $_FILES['reward_image']['error'] === UPLOAD_ERR_NO_FILE
    ) {
        return null;
    }

    $file = $_FILES['reward_image'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed. Please try again.');
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Image must not exceed 2 MB.');
    }

    $imageInfo = @getimagesize($file['tmp_name']);

    if ($imageInfo === false) {
        throw new RuntimeException('Invalid image file.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowedTypes[$mime])) {
        throw new RuntimeException('Only JPG, PNG, and WEBP images are allowed.');
    }

    $projectRoot = dirname(__DIR__);
    $uploadDir = $projectRoot . '/uploads/rewards';

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Unable to create the rewards upload folder.');
        }
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Unable to save the uploaded image.');
    }

    return 'uploads/rewards/' . $filename;
}

$action = $_POST['action'] ?? '';
$assetId = isset($_POST['asset_id']) ? (int)$_POST['asset_id'] : 0;

$sessionToken = $_SESSION['csrf_token'] ?? '';
$postToken = $_POST['csrf_token'] ?? '';

if (
    !$sessionToken ||
    !$postToken ||
    !hash_equals($sessionToken, $postToken)
) {
    reward_redirect('danger', 'Invalid security token. Please try again.');
}

$allowedActions = ['add', 'edit', 'toggle', 'delete'];

if (!in_array($action, $allowedActions, true)) {
    reward_redirect('danger', 'Invalid reward action.');
}

$newImagePath = null;
$oldImagePath = null;

try {

    // ADD REWARD
    if ($action === 'add') {

        $rewardName = trim($_POST['reward_name'] ?? '');
        $rewardType = $_POST['reward_type'] ?? '';
        $description = trim($_POST['description'] ?? '');

        $allowedTypes = ['star', 'sticker', 'trophy', 'badge', 'other'];

        if ($rewardName === '' || strlen($rewardName) > 100) {
            throw new RuntimeException('Please enter a valid reward name.');
        }

        if (!in_array($rewardType, $allowedTypes, true)) {
            throw new RuntimeException('Please select a valid reward type.');
        }

        if (strlen($description) > 5000) {
            throw new RuntimeException('Description is too long.');
        }

        $newImagePath = reward_upload_image();

        if (!$newImagePath) {
            throw new RuntimeException('Please select a reward image.');
        }

        $stmt = $pdo->prepare("
            INSERT INTO reward_assets
                (reward_name, reward_type, image_path, description, status, uploaded_by)
            VALUES
                (:name, :type, :image, :description, 'active', :uploaded_by)
        ");

        $stmt->execute([
            'name' => $rewardName,
            'type' => $rewardType,
            'image' => $newImagePath,
            'description' => $description !== '' ? $description : null,
            'uploaded_by' => (int)currentUser()['id']
        ]);

        reward_redirect('success', 'Reward asset uploaded successfully.');
    }

    // GET EXISTING ASSET
    if ($assetId <= 0) {
        throw new RuntimeException('Invalid reward asset.');
    }

    $findStmt = $pdo->prepare("
        SELECT id, image_path, status
        FROM reward_assets
        WHERE id = ?
        LIMIT 1
    ");
    $findStmt->execute([$assetId]);

    $asset = $findStmt->fetch();

    if (!$asset) {
        throw new RuntimeException('Reward asset not found.');
    }

    $oldImagePath = $asset['image_path'];

    // EDIT REWARD
    if ($action === 'edit') {

        $rewardName = trim($_POST['reward_name'] ?? '');
        $rewardType = $_POST['reward_type'] ?? '';
        $description = trim($_POST['description'] ?? '');

        $allowedTypes = ['star', 'sticker', 'trophy', 'badge', 'other'];

        if ($rewardName === '' || strlen($rewardName) > 100) {
            throw new RuntimeException('Please enter a valid reward name.');
        }

        if (!in_array($rewardType, $allowedTypes, true)) {
            throw new RuntimeException('Please select a valid reward type.');
        }

        if (strlen($description) > 5000) {
            throw new RuntimeException('Description is too long.');
        }

        // Optional replacement image.
        $newImagePath = reward_upload_image();
        $imagePathToSave = $newImagePath ?: $oldImagePath;

        $pdo->beginTransaction();

        $updateStmt = $pdo->prepare("
            UPDATE reward_assets
            SET
                reward_name = :name,
                reward_type = :type,
                image_path = :image,
                description = :description
            WHERE id = :id
        ");

        $updateStmt->execute([
            'name' => $rewardName,
            'type' => $rewardType,
            'image' => $imagePathToSave,
            'description' => $description !== '' ? $description : null,
            'id' => $assetId
        ]);

        $pdo->commit();

        if ($newImagePath && $oldImagePath !== $newImagePath) {
            reward_remove_file($oldImagePath);
        }

        reward_redirect('success', 'Reward asset updated successfully.');
    }

    // ACTIVATE / DEACTIVATE
    if ($action === 'toggle') {

        $newStatus = $asset['status'] === 'active'
            ? 'inactive'
            : 'active';

        $toggleStmt = $pdo->prepare("
            UPDATE reward_assets
            SET status = ?
            WHERE id = ?
        ");

        $toggleStmt->execute([$newStatus, $assetId]);

        reward_redirect(
            'success',
            'Reward asset is now ' . $newStatus . '.'
        );
    }

    // DELETE REWARD
    if ($action === 'delete') {

        $usageStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM reward_events
            WHERE reward_asset_id = ?
        ");
        $usageStmt->execute([$assetId]);

        $usageCount = (int)$usageStmt->fetchColumn();

        if ($usageCount > 0) {
            throw new RuntimeException(
                'This reward cannot be deleted because it is already used in student reward history. Deactivate it instead.'
            );
        }

        $deleteStmt = $pdo->prepare("
            DELETE FROM reward_assets
            WHERE id = ?
        ");
        $deleteStmt->execute([$assetId]);

        reward_remove_file($oldImagePath);

        reward_redirect('success', 'Reward asset deleted successfully.');
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Remove a newly uploaded image if the database operation failed.
    if ($newImagePath) {
        reward_remove_file($newImagePath);
    }

    error_log('Reward asset process error: ' . $e->getMessage());

    reward_redirect(
        'danger',
        $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to process reward asset. Please check the server error log.'
    );
}