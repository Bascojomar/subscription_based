
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit('Unauthorized access.');
}

/*
|--------------------------------------------------------------------------
| CONFIGURATION
|--------------------------------------------------------------------------
*/

$uploadDirectory = __DIR__ . '/../uploads/material_pages/';
$relativeDirectory = 'uploads/material_pages/';

if (!is_dir($uploadDirectory)) {
    if (!mkdir($uploadDirectory, 0755, true)) {
        exit('Unable to create upload directory.');
    }
}

/*
|--------------------------------------------------------------------------
| HELPERS
|--------------------------------------------------------------------------
*/

function redirectPages($materialId, $type, $message)
{
    $_SESSION[$type] = $message;

    header(
        'Location: ../frontend/material_pages.php?material_id=' .
        (int)$materialId
    );

    exit;
}

function removePageImage($path)
{
    if (!$path) {
        return;
    }

    $baseDirectory = realpath(__DIR__ . '/../uploads/material_pages/');
    $fullPath = realpath(__DIR__ . '/../' . ltrim($path, '/'));

    if (
        $baseDirectory &&
        $fullPath &&
        strpos($fullPath, $baseDirectory . DIRECTORY_SEPARATOR) === 0 &&
        is_file($fullPath)
    ) {
        unlink($fullPath);
    }
}

function validatePageImage($file)
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Maximum image size is 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException(
            'Only JPG, PNG, and WEBP images are allowed.'
        );
    }

    return $allowed[$mime];
}

function savePageImage($file, $uploadDirectory, $relativeDirectory)
{
    $extension = validatePageImage($file);

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;

    $destination = $uploadDirectory . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Unable to save uploaded image.');
    }

    return $relativeDirectory . $filename;
}

/*
|--------------------------------------------------------------------------
| REQUEST VALIDATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$csrfToken = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    http_response_code(403);
    exit('Invalid CSRF token.');
}

$action = $_POST['action'] ?? '';

$materialId = filter_var(
    $_POST['material_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$materialId || $materialId < 1) {
    redirectPages(0, 'error', 'Invalid teaching material.');
}

/*
|--------------------------------------------------------------------------
| CHECK MATERIAL
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT id
    FROM teaching_materials
    WHERE id = ?
");

$stmt->execute([$materialId]);

if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
    redirectPages(0, 'error', 'Teaching material not found.');
}

/*
|--------------------------------------------------------------------------
| ADD MULTIPLE PAGES
|--------------------------------------------------------------------------
*/

if ($action === 'add') {

    $startPage = filter_var(
        $_POST['page_number'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$startPage || $startPage < 1) {
        redirectPages(
            $materialId,
            'error',
            'Invalid starting page number.'
        );
    }

    $files = $_FILES['page_images'] ?? null;

    if (
        !$files ||
        !isset($files['name']) ||
        !is_array($files['name'])
    ) {
        redirectPages(
            $materialId,
            'error',
            'Please select page images.'
        );
    }

    $fileCount = count($files['name']);

    if ($fileCount < 1 || $fileCount > 100) {
        redirectPages(
            $materialId,
            'error',
            'Please upload between 1 and 100 images at a time.'
        );
    }

    $savedImages = [];

    try {

        $pdo->beginTransaction();

        // Lock the parent material while adding pages.
        $stmt = $pdo->prepare("
            SELECT id
            FROM teaching_materials
            WHERE id = ?
            FOR UPDATE
        ");

        $stmt->execute([$materialId]);

        // Check existing page numbers.
        $stmt = $pdo->prepare("
            SELECT page_number
            FROM material_pages
            WHERE material_id = ?
        ");

        $stmt->execute([$materialId]);

        $existingNumbers = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $usedNumbers = array_map('intval', $existingNumbers);

        // Validate and prepare every image before inserting.
        $preparedFiles = [];

        for ($i = 0; $i < $fileCount; $i++) {

            $file = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i]
            ];

            validatePageImage($file);

            $pageNumber = $startPage + $i;

            if (in_array($pageNumber, $usedNumbers, true)) {
                throw new RuntimeException(
                    'Page number ' . $pageNumber . ' already exists.'
                );
            }

            $preparedFiles[] = [
                'file' => $file,
                'page_number' => $pageNumber
            ];
        }

        $stmt = $pdo->prepare("
            INSERT INTO material_pages
            (
                material_id,
                page_number,
                page_image
            )
            VALUES (?, ?, ?)
        ");

        foreach ($preparedFiles as $item) {

            $imagePath = savePageImage(
                $item['file'],
                $uploadDirectory,
                $relativeDirectory
            );

            $savedImages[] = $imagePath;

            $stmt->execute([
                $materialId,
                $item['page_number'],
                $imagePath
            ]);

        }

        $pdo->commit();

        redirectPages(
            $materialId,
            'success',
            $fileCount . ' page(s) uploaded successfully.'
        );

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        foreach ($savedImages as $image) {
            removePageImage($image);
        }

        error_log(
            'Material Pages Add Error: ' . $e->getMessage()
        );

        redirectPages(
            $materialId,
            'error',
            $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Unable to upload material pages.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| EDIT PAGE
|--------------------------------------------------------------------------
*/

if ($action === 'edit') {

    $pageId = filter_var(
        $_POST['page_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $pageNumber = filter_var(
        $_POST['page_number'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$pageId || $pageId < 1 || !$pageNumber || $pageNumber < 1) {
        redirectPages(
            $materialId,
            'error',
            'Invalid page information.'
        );
    }

    $newImagePath = null;
    $oldImagePath = null;

    try {

        $pdo->beginTransaction();

        // Lock material.
        $stmt = $pdo->prepare("
            SELECT id
            FROM teaching_materials
            WHERE id = ?
            FOR UPDATE
        ");

        $stmt->execute([$materialId]);

        // Get existing page.
        $stmt = $pdo->prepare("
            SELECT *
            FROM material_pages
            WHERE id = ?
              AND material_id = ?
            FOR UPDATE
        ");

        $stmt->execute([$pageId, $materialId]);

        $page = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$page) {
            throw new RuntimeException('Material page not found.');
        }

        // Check duplicate page number.
        $stmt = $pdo->prepare("
            SELECT id
            FROM material_pages
            WHERE material_id = ?
              AND page_number = ?
              AND id != ?
        ");

        $stmt->execute([
            $materialId,
            $pageNumber,
            $pageId
        ]);

        if ($stmt->fetch()) {
            throw new RuntimeException(
                'That page number is already being used.'
            );
        }

        $oldImagePath = $page['page_image'];

        $file = $_FILES['page_image'] ?? null;

        if (
            $file &&
            isset($file['error']) &&
            $file['error'] !== UPLOAD_ERR_NO_FILE
        ) {

            $newImagePath = savePageImage(
                $file,
                $uploadDirectory,
                $relativeDirectory
            );

        }

        if ($newImagePath) {

            $stmt = $pdo->prepare("
                UPDATE material_pages
                SET page_number = ?,
                    page_image = ?
                WHERE id = ?
                  AND material_id = ?
            ");

            $stmt->execute([
                $pageNumber,
                $newImagePath,
                $pageId,
                $materialId
            ]);

        } else {

            $stmt = $pdo->prepare("
                UPDATE material_pages
                SET page_number = ?
                WHERE id = ?
                  AND material_id = ?
            ");

            $stmt->execute([
                $pageNumber,
                $pageId,
                $materialId
            ]);

        }

        $pdo->commit();

        if ($newImagePath && $oldImagePath) {
            removePageImage($oldImagePath);
        }

        redirectPages(
            $materialId,
            'success',
            'Material page updated successfully.'
        );

  } catch (Throwable $e) {

    // Rollback database transaction
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Remove newly uploaded image if applicable
    if (!empty($newImagePath) && file_exists($newImagePath)) {
        removePageImage($newImagePath);
    }

    // Log actual error
    error_log(
        'Material Pages Edit Error: ' . $e->getMessage()
    );

    // Redirect with error message
    redirectPages(
        $materialId,
        'error',
        $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Unable to update material page. Please check the server error log.'
    );

}
}

/*
|--------------------------------------------------------------------------
| DELETE PAGE
|--------------------------------------------------------------------------
*/

if ($action === 'delete') {

    $pageId = filter_var(
        $_POST['page_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$pageId || $pageId < 1) {
        redirectPages(
            $materialId,
            'error',
            'Invalid page ID.'
        );
    }

    try {

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT id
            FROM teaching_materials
            WHERE id = ?
            FOR UPDATE
        ");

        $stmt->execute([$materialId]);

        $stmt = $pdo->prepare("
            SELECT page_image
            FROM material_pages
            WHERE id = ?
              AND material_id = ?
            FOR UPDATE
        ");

        $stmt->execute([
            $pageId,
            $materialId
        ]);

        $page = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$page) {
            throw new RuntimeException('Material page not found.');
        }

        $imagePath = $page['page_image'];

        $stmt = $pdo->prepare("
            DELETE FROM material_pages
            WHERE id = ?
              AND material_id = ?
        ");

        $stmt->execute([
            $pageId,
            $materialId
        ]);

        $pdo->commit();

        if ($imagePath) {
            removePageImage($imagePath);
        }

        redirectPages(
            $materialId,
            'success',
            'Material page deleted successfully.'
        );

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'Material Pages Delete Error: ' . $e->getMessage()
        );

        redirectPages(
            $materialId,
            'error',
            $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Unable to delete material page.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| INVALID ACTION
|--------------------------------------------------------------------------
*/

redirectPages(
    $materialId,
    'error',
    'Invalid material page action.'
);
