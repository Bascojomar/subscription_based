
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

$baseDirectory = dirname(__DIR__) . '/uploads';

$materialDirectory = $baseDirectory . '/materials';

$coverDirectory = $baseDirectory . '/covers';

$allowedMaterialExtensions = [
    'pdf', 'ppt', 'pptx', 'doc', 'docx', 'xls', 'xlsx'
];

$allowedCoverExtensions = [
    'jpg', 'jpeg', 'png', 'webp'
];

$allowedMaterialTypes = [
    'book', 'pdf', 'worksheet', 'presentation', 'other'
];

$allowedAccessTypes = [
    'free', 'subscription'
];

$allowedStatuses = [
    'published', 'draft', 'archived'
];

$newMaterialFile = null;
$newCoverFile = null;


// =====================================================
// REDIRECT FUNCTION
// =====================================================

function materialRedirect($type, $message) {

    $_SESSION[$type] = $message;

    header('Location: ../frontend/materials.php');
    exit;

}


// =====================================================
// FILE CLEANUP
// =====================================================

function removeMaterialFile($relativePath) {

    if (empty($relativePath)) {
        return;
    }

    $base = realpath(dirname(__DIR__) . '/uploads');

    if ($base === false) {
        return;
    }

    $fullPath = dirname(__DIR__) . '/' . ltrim($relativePath, '/');

    $realPath = realpath($fullPath);

    if (
        $realPath !== false &&
        strpos(
            $realPath,
            $base . DIRECTORY_SEPARATOR
        ) === 0 &&
        is_file($realPath)
    ) {
        unlink($realPath);
    }

}


// =====================================================
// CREATE UPLOAD DIRECTORIES
// =====================================================

foreach ([$materialDirectory, $coverDirectory] as $directory) {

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
// FILE UPLOAD FUNCTION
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
        throw new RuntimeException(
            'File upload failed. Please try again.'
        );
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
        throw new RuntimeException(
            'Invalid uploaded file.'
        );
    }

    $originalName = basename($file['name']);

    $extension = strtolower(
        pathinfo($originalName, PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowedExtensions, true)) {
        throw new RuntimeException(
            'Unsupported file extension.'
        );
    }

    // CHECK ACTUAL MIME TYPE

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mime = $finfo->file($file['tmp_name']);

    if (
        !isset($mimeMap[$extension]) ||
        !in_array($mime, $mimeMap[$extension], true)
    ) {
        throw new RuntimeException(
            'The uploaded file does not match its file extension.'
        );
    }

    // GENERATE RANDOM FILE NAME

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;

    $destination = $directory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException(
            'Unable to save uploaded file.'
        );
    }

    // BUILD RELATIVE PATH

    $folder = basename($directory);

    return [
        'path' => 'uploads/' . $folder . '/' . $filename,
        'original_name' => $originalName,
        'size' => (int)$file['size']
    ];

}


// =====================================================
// PDF PAGE COUNTER
// =====================================================

function getPdfPageCount($filePath) {

    $extension = strtolower(
        pathinfo($filePath, PATHINFO_EXTENSION)
    );

    if ($extension !== 'pdf') {
        return 0;
    }

    try {

        $autoload = dirname(__DIR__) . '/vendor/autoload.php';

        if (!file_exists($autoload)) {
            throw new RuntimeException(
                'Composer autoload file not found.'
            );
        }

        require_once $autoload;

        $parser = new \Smalot\PdfParser\Parser();

        $pdf = $parser->parseFile($filePath);

        return count($pdf->getPages());

    } catch (Throwable $e) {

        error_log(
            'PDF Page Counter Error: ' . $e->getMessage()
        );

        return 0;

    }

}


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
    materialRedirect(
        'error',
        'Invalid security token. Please refresh the page.'
    );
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
// MIME TYPES
// =====================================================

$materialMimeMap = [

    'pdf' => [
        'application/pdf'
    ],

    'ppt' => [
        'application/vnd.ms-powerpoint'
    ],

    'pptx' => [
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/zip'
    ],

    'doc' => [
        'application/msword'
    ],

    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip'
    ],

    'xls' => [
        'application/vnd.ms-excel'
    ],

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
// MAIN PROCESS
// =====================================================

try {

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


        // VALIDATE INPUT

        if (
            $title === '' ||
            strlen($title) > 255 ||
            !$levelCategoryId ||
            !in_array($materialType, $allowedMaterialTypes, true) ||
            !in_array($accessType, $allowedAccessTypes, true) ||
            !in_array($status, $allowedStatuses, true)
        ) {
            throw new RuntimeException(
                'Please complete all required fields correctly.'
            );
        }


        // CHECK LEVEL AND CATEGORY

        $stmt = $pdo->prepare("
            SELECT lc.id
            FROM level_categories lc
            INNER JOIN levels l
                ON l.id = lc.level_id
            INNER JOIN categories c
                ON c.id = lc.category_id
            WHERE lc.id = ?
            AND l.status = 'active'
            AND c.status = 'active'
            LIMIT 1
        ");

        $stmt->execute([$levelCategoryId]);

        if (!$stmt->fetch()) {
            throw new RuntimeException(
                'Selected level or category is unavailable.'
            );
        }


        // UPLOAD MATERIAL FILE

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


        // UPLOAD COVER IMAGE

        $newCoverFile = uploadMaterialFile(
            $_FILES['cover_image'] ?? null,
            $coverDirectory,
            $allowedCoverExtensions,
            5 * 1024 * 1024,
            $coverMimeMap
        );


        // AUTOMATIC PDF PAGE COUNT

        $totalPages = getPdfPageCount(
            dirname(__DIR__) . '/' . $newMaterialFile['path']
        );


        // INSERT DATABASE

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

            $description !== '' ? $description : null,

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


        materialRedirect(
            'success',
            'Teaching material uploaded successfully.'
        );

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


        // VALIDATE INPUT

        if (
            $title === '' ||
            strlen($title) > 255 ||
            !$levelCategoryId ||
            !in_array($materialType, $allowedMaterialTypes, true) ||
            !in_array($accessType, $allowedAccessTypes, true) ||
            !in_array($status, $allowedStatuses, true)
        ) {
            throw new RuntimeException(
                'Please check the material information.'
            );
        }


        // GET EXISTING MATERIAL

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


        // CHECK LEVEL AND CATEGORY

        $stmt = $pdo->prepare("
            SELECT lc.id
            FROM level_categories lc
            INNER JOIN levels l
                ON l.id = lc.level_id
            INNER JOIN categories c
                ON c.id = lc.category_id
            WHERE lc.id = ?
            AND l.status = 'active'
            AND c.status = 'active'
            LIMIT 1
        ");

        $stmt->execute([$levelCategoryId]);

        if (!$stmt->fetch()) {
            throw new RuntimeException(
                'Selected level or category is unavailable.'
            );
        }


        // OPTIONAL MATERIAL FILE REPLACEMENT

        $newMaterialFile = uploadMaterialFile(
            $_FILES['material_file'] ?? null,
            $materialDirectory,
            $allowedMaterialExtensions,
            50 * 1024 * 1024,
            $materialMimeMap
        );


        // OPTIONAL COVER REPLACEMENT

        $newCoverFile = uploadMaterialFile(
            $_FILES['cover_image'] ?? null,
            $coverDirectory,
            $allowedCoverExtensions,
            5 * 1024 * 1024,
            $coverMimeMap
        );


        // PRESERVE EXISTING FILES IF NOT REPLACED

        $filePath = $newMaterialFile['path']
            ?? $existing['file_path'];

        $originalFilename = $newMaterialFile['original_name']
            ?? $existing['original_filename'];

        $fileSize = $newMaterialFile['size']
            ?? $existing['file_size'];

        $coverPath = $newCoverFile['path']
            ?? $existing['cover_image'];


        // UPDATE PAGE COUNT IF FILE IS REPLACED

        $totalPages = $newMaterialFile
            ? getPdfPageCount(
                dirname(__DIR__) . '/' . $newMaterialFile['path']
            )
            : (int)$existing['total_pages'];


        // UPDATE DATABASE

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

            $description !== '' ? $description : null,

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


        // DELETE OLD FILES AFTER SUCCESSFUL UPDATE

        if ($newMaterialFile) {
            removeMaterialFile($existing['file_path']);
        }

        if ($newCoverFile) {
            removeMaterialFile($existing['cover_image']);
        }


        materialRedirect(
            'success',
            'Teaching material updated successfully.'
        );

    }


    // =================================================
    // DELETE MATERIAL
    // =================================================

    elseif ($action === 'delete') {

        if (!$materialId || $materialId <= 0) {
            throw new RuntimeException('Invalid material ID.');
        }


        // GET FILE PATHS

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


        // DELETE DATABASE RECORD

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


        // DELETE PHYSICAL FILES

        removeMaterialFile($material['file_path']);

        removeMaterialFile($material['cover_image']);


        materialRedirect(
            'success',
            'Teaching material deleted successfully.'
        );

    }


} catch (Exception $e) {

    if ($newMaterialFile !== null) {
        removeMaterialFile($newMaterialFile['path']);
    }

    if ($newCoverFile !== null) {
        removeMaterialFile($newCoverFile['path']);
    }

    error_log('Material Process Error: ' . $e->getMessage());

    materialRedirect(
        'error',
        'Something went wrong while processing the material.'
    );

}
