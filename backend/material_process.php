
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

// =====================================================
// CONFIGURATION
// =====================================================

$rootDirectory = dirname(__DIR__);
$uploadDirectory = $rootDirectory . '/uploads';

$materialDirectory = $uploadDirectory . '/materials';
$coverDirectory = $uploadDirectory . '/covers';
$pageDirectory = $uploadDirectory . '/material_pages';

$popplerPath = 'C:\\poppler\\Library\\bin\\pdftoppm.exe';

$allowedMaterialExtensions = [
    'pdf', 'ppt', 'pptx', 'doc', 'docx', 'xls', 'xlsx'
];

$allowedCoverExtensions = [
    'jpg', 'jpeg', 'png', 'webp'
];

$allowedMaterialTypes = [
    'book', 'pdf', 'worksheet', 'presentation', 'other'
];

$allowedAccessTypes = ['free', 'subscription'];

$allowedStatuses = ['published', 'draft', 'archived'];

// Initialize BEFORE try/catch

$newMaterialFile = null;
$newCoverFile = null;
$generatedPageFiles = [];

$oldFile = null;
$oldCover = null;


// =====================================================
// REDIRECT
// =====================================================

function materialRedirect($type, $message)
{
    $_SESSION[$type] = $message;

    header('Location: ../frontend/materials.php');
    exit;
}


// =====================================================
// FILE CLEANUP
// =====================================================

function removeMaterialFile($relativePath)
{
    if (empty($relativePath)) {
        return;
    }

    $root = realpath(dirname(__DIR__));

    if (!$root) {
        return;
    }

    $fullPath = realpath(
        $root . DIRECTORY_SEPARATOR .
        ltrim($relativePath, '/\\')
    );

    if (
        $fullPath !== false &&
        strpos(
            $fullPath,
            $root . DIRECTORY_SEPARATOR
        ) === 0 &&
        is_file($fullPath)
    ) {
        unlink($fullPath);
    }
}

function cleanupGeneratedFiles($files)
{
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    // Remove empty generated directories

    $directories = [];

    foreach ($files as $file) {
        $directories[] = dirname($file);
    }

    foreach (array_unique($directories) as $directory) {
        if (is_dir($directory)) {
            $remaining = glob($directory . '/*');

            if (empty($remaining)) {
                rmdir($directory);
            }
        }
    }
}


// =====================================================
// CREATE DIRECTORIES
// =====================================================

foreach ([
    $materialDirectory,
    $coverDirectory,
    $pageDirectory
] as $directory) {

    if (
        !is_dir($directory) &&
        !mkdir($directory, 0755, true) &&
        !is_dir($directory)
    ) {
        materialRedirect(
            'error',
            'Unable to create upload directory.'
        );
    }
}


// =====================================================
// UPLOAD FUNCTION
// =====================================================

function uploadMaterialFile(
    $file,
    $directory,
    $allowedExtensions,
    $maxSize,
    $mimeMap
) {

    if (!$file || !isset($file['error'])) {
        return null;
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed.');
    }

    if (
        $file['size'] <= 0 ||
        $file['size'] > $maxSize
    ) {
        throw new RuntimeException(
            'File size exceeds the allowed limit.'
        );
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid uploaded file.');
    }

    $originalName = basename($file['name']);

    $extension = strtolower(
        pathinfo($originalName, PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowedExtensions, true)) {
        throw new RuntimeException('Unsupported file extension.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    if (
        !isset($mimeMap[$extension]) ||
        !in_array($mime, $mimeMap[$extension], true)
    ) {
        throw new RuntimeException(
            'Uploaded file does not match its extension.'
        );
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;

    $destination = $directory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Unable to save uploaded file.');
    }

    return [
        'path' => 'uploads/' . basename($directory) . '/' . $filename,
        'full_path' => $destination,
        'original_name' => $originalName,
        'size' => (int)$file['size']
    ];
}


// =====================================================
// PDF PAGE COUNT
// =====================================================

function getPdfPageCount($filePath)
{
    if (
        strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) !== 'pdf'
    ) {
        return 0;
    }

    $autoload = dirname(__DIR__) . '/vendor/autoload.php';

    if (!file_exists($autoload)) {
        throw new RuntimeException(
            'PDF parser is not installed.'
        );
    }

    require_once $autoload;

    $parser = new \Smalot\PdfParser\Parser();

    $pdf = $parser->parseFile($filePath);

    return count($pdf->getPages());
}


// =====================================================
// PDF TO IMAGE CONVERSION
// =====================================================

function convertPdfToImages(
    $pdfPath,
    $materialId,
    $outputDirectory,
    $popplerPath
) {

    if (!file_exists($popplerPath)) {
        throw new RuntimeException(
            'Poppler executable not found.'
        );
    }

    if (!is_file($pdfPath)) {
        throw new RuntimeException('PDF file not found.');
    }

    $folderName = 'material_' . $materialId . '_' .
        bin2hex(random_bytes(6));

    $targetDirectory = $outputDirectory . '/' . $folderName;

    if (!mkdir($targetDirectory, 0755, true)) {
        throw new RuntimeException(
            'Unable to create page directory.'
        );
    }

    $prefix = $targetDirectory . '/page';

    $command = escapeshellarg($popplerPath)
        . ' -jpeg -r 110 '
        . escapeshellarg($pdfPath)
        . ' '
        . escapeshellarg($prefix);

    $output = [];
    $returnCode = 0;

    exec($command . ' 2>&1', $output, $returnCode);

    if ($returnCode !== 0) {
        throw new RuntimeException(
            'PDF conversion failed: ' . implode(' ', $output)
        );
    }

    $images = glob($targetDirectory . '/page-*.jpg');

    if (!$images) {
        throw new RuntimeException(
            'No PDF pages were generated.'
        );
    }

    natsort($images);
    $images = array_values($images);

    $pages = [];

    foreach ($images as $index => $image) {

        $pages[] = [
            'page_number' => $index + 1,

            'page_image' => 'uploads/material_pages/' .
                $folderName . '/' . basename($image),

            'full_path' => $image
        ];
    }

    return $pages;
}


// =====================================================
// DELETE EXISTING MATERIAL PAGES
// =====================================================

function deleteMaterialPages($pdo, $materialId)
{
    $stmt = $pdo->prepare("
        SELECT page_image
        FROM material_pages
        WHERE material_id = ?
    ");

    $stmt->execute([$materialId]);

    $pages = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $pdo->prepare("
        DELETE FROM material_pages
        WHERE material_id = ?
    ");

    $stmt->execute([$materialId]);

    foreach ($pages as $page) {
        removeMaterialFile($page);
    }
}


// =====================================================
// MIME TYPES
// =====================================================

$materialMimeMap = [

    'pdf' => ['application/pdf'],

    'ppt' => ['application/vnd.ms-powerpoint'],

    'pptx' => [
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/zip'
    ],

    'doc' => ['application/msword'],

    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip'
    ],

    'xls' => ['application/vnd.ms-excel'],

    'xlsx' => [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip'
    ]

];

$coverMimeMap = [
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'webp' => ['image/webp']
];


// =====================================================
// REQUEST VALIDATION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    materialRedirect('error', 'Invalid request.');
}

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    materialRedirect('error', 'Invalid security token.');
}

$action = $_POST['action'] ?? '';

if (!in_array($action, ['add', 'edit', 'delete'], true)) {
    materialRedirect('error', 'Invalid action.');
}

$user = currentUser();
$adminId = (int)$user['id'];

$materialId = filter_var(
    $_POST['material_id'] ?? null,
    FILTER_VALIDATE_INT
);


// =====================================================
// MAIN PROCESS
// =====================================================

try {

    $pdo->beginTransaction();


    // =================================================
    // ADD MATERIAL
    // =================================================

    if ($action === 'add') {

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $levelCategoryId = filter_var(
            $_POST['level_category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $materialType = $_POST['material_type'] ?? '';
        $accessType = $_POST['access_type'] ?? '';
        $status = $_POST['status'] ?? 'draft';

        if (
            $title === '' ||
            strlen($title) > 255 ||
            !$levelCategoryId ||
            !in_array($materialType, $allowedMaterialTypes, true) ||
            !in_array($accessType, $allowedAccessTypes, true) ||
            !in_array($status, $allowedStatuses, true)
        ) {
            throw new RuntimeException(
                'Please complete all required fields.'
            );
        }

        $stmt = $pdo->prepare("
            SELECT lc.id
            FROM level_categories lc
            INNER JOIN levels l ON l.id = lc.level_id
            INNER JOIN categories c ON c.id = lc.category_id
            WHERE lc.id = ?
              AND l.status = 'active'
              AND c.status = 'active'
            LIMIT 1
        ");

        $stmt->execute([$levelCategoryId]);

        if (!$stmt->fetch()) {
            throw new RuntimeException(
                'Invalid level or category.'
            );
        }

        $newMaterialFile = uploadMaterialFile(
            $_FILES['material_file'] ?? null,
            $materialDirectory,
            $allowedMaterialExtensions,
            50 * 1024 * 1024,
            $materialMimeMap
        );

        if (!$newMaterialFile) {
            throw new RuntimeException(
                'Please select a material file.'
            );
        }

        $newCoverFile = uploadMaterialFile(
            $_FILES['cover_image'] ?? null,
            $coverDirectory,
            $allowedCoverExtensions,
            5 * 1024 * 1024,
            $coverMimeMap
        );

        $totalPages = 0;

        if (
            strtolower(pathinfo(
                $newMaterialFile['path'],
                PATHINFO_EXTENSION
            )) === 'pdf'
        ) {
            $totalPages = getPdfPageCount(
                $newMaterialFile['full_path']
            );
        }

        $stmt = $pdo->prepare("
            INSERT INTO teaching_materials (
                level_category_id,
                title,
                description,
                material_type,
                file_path,
                cover_image,
                original_filename,
                file_size,
                total_pages,
                access_type,
                status,
                uploaded_by
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $levelCategoryId,
            $title,
            $description ?: null,
            $materialType,
            $newMaterialFile['path'],
            $newCoverFile['path'] ?? null,
            $newMaterialFile['original_name'],
            $newMaterialFile['size'],
            $totalPages,
            $accessType,
            $status,
            $adminId
        ]);

        $materialId = (int)$pdo->lastInsertId();

        if ($totalPages > 0) {

            $pages = convertPdfToImages(
                $newMaterialFile['full_path'],
                $materialId,
                $pageDirectory,
                $popplerPath
            );

            foreach ($pages as $page) {

                $generatedPageFiles[] = $page['full_path'];

                $stmt = $pdo->prepare("
                    INSERT INTO material_pages (
                        material_id,
                        page_number,
                        page_image
                    )
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([
                    $materialId,
                    $page['page_number'],
                    $page['page_image']
                ]);
            }
        }
    }


    // =================================================
    // EDIT MATERIAL
    // =================================================

    elseif ($action === 'edit') {

        if (!$materialId || $materialId <= 0) {
            throw new RuntimeException('Invalid material ID.');
        }

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $levelCategoryId = filter_var(
            $_POST['level_category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $materialType = $_POST['material_type'] ?? '';
        $accessType = $_POST['access_type'] ?? '';
        $status = $_POST['status'] ?? 'draft';

        if (
            $title === '' ||
            strlen($title) > 255 ||
            !$levelCategoryId ||
            !in_array($materialType, $allowedMaterialTypes, true) ||
            !in_array($accessType, $allowedAccessTypes, true) ||
            !in_array($status, $allowedStatuses, true)
        ) {
            throw new RuntimeException(
                'Please check material information.'
            );
        }

        $stmt = $pdo->prepare("
            SELECT *
            FROM teaching_materials
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$materialId]);

        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            throw new RuntimeException('Material not found.');
        }

        $stmt = $pdo->prepare("
            SELECT lc.id
            FROM level_categories lc
            INNER JOIN levels l ON l.id = lc.level_id
            INNER JOIN categories c ON c.id = lc.category_id
            WHERE lc.id = ?
              AND l.status = 'active'
              AND c.status = 'active'
            LIMIT 1
        ");

        $stmt->execute([$levelCategoryId]);

        if (!$stmt->fetch()) {
            throw new RuntimeException(
                'Invalid level or category.'
            );
        }

        $newMaterialFile = uploadMaterialFile(
            $_FILES['material_file'] ?? null,
            $materialDirectory,
            $allowedMaterialExtensions,
            50 * 1024 * 1024,
            $materialMimeMap
        );

        $newCoverFile = uploadMaterialFile(
            $_FILES['cover_image'] ?? null,
            $coverDirectory,
            $allowedCoverExtensions,
            5 * 1024 * 1024,
            $coverMimeMap
        );

        $filePath = $newMaterialFile['path']
            ?? $existing['file_path'];

        $coverPath = $newCoverFile['path']
            ?? $existing['cover_image'];

        $originalFilename = $newMaterialFile['original_name']
            ?? $existing['original_filename'];

        $fileSize = $newMaterialFile['size']
            ?? $existing['file_size'];

        $totalPages = (int)$existing['total_pages'];

        $replacePages = false;
        $newPages = [];

        if ($newMaterialFile) {

            $isPdf = strtolower(pathinfo(
                $newMaterialFile['path'],
                PATHINFO_EXTENSION
            )) === 'pdf';

            $totalPages = $isPdf
                ? getPdfPageCount($newMaterialFile['full_path'])
                : 0;

            if ($isPdf) {

                $newPages = convertPdfToImages(
                    $newMaterialFile['full_path'],
                    $materialId,
                    $pageDirectory,
                    $popplerPath
                );

                foreach ($newPages as $page) {
                    $generatedPageFiles[] = $page['full_path'];
                }
            }

            $replacePages = true;
        }

        $stmt = $pdo->prepare("
            UPDATE teaching_materials
            SET
                level_category_id = ?,
                title = ?,
                description = ?,
                material_type = ?,
                file_path = ?,
                cover_image = ?,
                original_filename = ?,
                file_size = ?,
                total_pages = ?,
                access_type = ?,
                status = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $levelCategoryId,
            $title,
            $description ?: null,
            $materialType,
            $filePath,
            $coverPath,
            $originalFilename,
            $fileSize,
            $totalPages,
            $accessType,
            $status,
            $materialId
        ]);

        if ($replacePages) {

            deleteMaterialPages($pdo, $materialId);

            foreach ($newPages as $page) {

                $stmt = $pdo->prepare("
                    INSERT INTO material_pages (
                        material_id,
                        page_number,
                        page_image
                    )
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([
                    $materialId,
                    $page['page_number'],
                    $page['page_image']
                ]);
            }
        }

        if ($newMaterialFile) {
            $oldFile = $existing['file_path'];
        }

        if ($newCoverFile) {
            $oldCover = $existing['cover_image'];
        }
    }


    // =================================================
    // DELETE MATERIAL
    // =================================================

    elseif ($action === 'delete') {

        if (!$materialId || $materialId <= 0) {
            throw new RuntimeException('Invalid material ID.');
        }

        $stmt = $pdo->prepare("
            SELECT file_path, cover_image
            FROM teaching_materials
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$materialId]);

        $material = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$material) {
            throw new RuntimeException('Material not found.');
        }

        deleteMaterialPages($pdo, $materialId);

        $stmt = $pdo->prepare("
            DELETE FROM teaching_materials
            WHERE id = ?
        ");

        $stmt->execute([$materialId]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException(
                'Unable to delete material.'
            );
        }

        $oldFile = $material['file_path'];
        $oldCover = $material['cover_image'];
    }


    // =================================================
    // COMMIT
    // =================================================

    $pdo->commit();


    // DELETE OLD FILES AFTER SUCCESSFUL COMMIT

    if ($oldFile) {
        removeMaterialFile($oldFile);
    }

    if ($oldCover) {
        removeMaterialFile($oldCover);
    }


    // =================================================
    // SUCCESS
    // =================================================

    if ($action === 'add') {
        materialRedirect(
            'success',
            'Material uploaded and PDF pages generated successfully.'
        );
    }

    if ($action === 'edit') {
        materialRedirect(
            'success',
            'Material updated successfully.'
        );
    }

    materialRedirect(
        'success',
        'Material deleted successfully.'
    );


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Remove newly uploaded files only

    if ($newMaterialFile !== null) {
        removeMaterialFile($newMaterialFile['path']);
    }

    if ($newCoverFile !== null) {
        removeMaterialFile($newCoverFile['path']);
    }

    // Remove newly generated PDF pages

    cleanupGeneratedFiles($generatedPageFiles);

    error_log(
        'Material Process Error: ' . $e->getMessage()
    );

    materialRedirect(
        'error',
        $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Something went wrong while processing the material.'
    );
}
