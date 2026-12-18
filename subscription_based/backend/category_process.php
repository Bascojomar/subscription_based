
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

function categoryRedirect($type, $message) {
    $_SESSION[$type] = $message;
    header('Location: ../frontend/categories.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    categoryRedirect('error', 'Invalid request method.');
}

// CSRF VALIDATION
$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    categoryRedirect('error', 'Invalid security token. Please try again.');
}

$action = $_POST['action'] ?? '';

if (!in_array($action, ['add', 'edit', 'toggle', 'delete'], true)) {
    categoryRedirect('error', 'Invalid action.');
}

$categoryId = filter_var(
    $_POST['category_id'] ?? null,
    FILTER_VALIDATE_INT
);

try {

    /*
    |--------------------------------------------------------------------------
    | ADD CATEGORY
    |--------------------------------------------------------------------------
    */

    if ($action === 'add') {

        $levelId = filter_var($_POST['level_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!$levelId || $levelId <= 0 || $name === '') {
            categoryRedirect('error', 'Please complete all required fields.');
        }

        if (mb_strlen($name) > 150) {
            categoryRedirect('error', 'Category name must not exceed 150 characters.');
        }

        // Check if level exists and is active
        $stmt = $pdo->prepare("
            SELECT id FROM levels
            WHERE id = ? AND status = 'active'
        ");
        $stmt->execute([$levelId]);

        if (!$stmt->fetch()) {
            categoryRedirect('error', 'Selected educational level is unavailable.');
        }

        // Check duplicate category within the same level
        $stmt = $pdo->prepare("
            SELECT id
            FROM level_categories
            WHERE level_id = ?
            AND LOWER(category_name) = LOWER(?)
            LIMIT 1
        ");
        $stmt->execute([$levelId, $name]);

        if ($stmt->fetch()) {
            categoryRedirect('error', 'This category already exists under the selected level.');
        }

        $stmt = $pdo->prepare("
            INSERT INTO level_categories
                (level_id, category_name, description, status)
            VALUES (?, ?, ?, 'active')
        ");

        $stmt->execute([
            $levelId,
            $name,
            $description !== '' ? $description : null
        ]);

        categoryRedirect('success', 'Category added successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | EDIT CATEGORY
    |--------------------------------------------------------------------------
    */

    if ($action === 'edit') {

        $levelId = filter_var($_POST['level_id'] ?? null, FILTER_VALIDATE_INT);
        $name = trim($_POST['category_name'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!$categoryId || $categoryId <= 0 || !$levelId || $name === '') {
            categoryRedirect('error', 'Invalid category information.');
        }

        if (mb_strlen($name) > 150) {
            categoryRedirect('error', 'Category name must not exceed 150 characters.');
        }

        $stmt = $pdo->prepare("
            SELECT id FROM levels
            WHERE id = ? AND status = 'active'
        ");
        $stmt->execute([$levelId]);

        if (!$stmt->fetch()) {
            categoryRedirect('error', 'Selected educational level is unavailable.');
        }

        $stmt = $pdo->prepare("
            SELECT id
            FROM level_categories
            WHERE level_id = ?
            AND LOWER(category_name) = LOWER(?)
            AND id != ?
            LIMIT 1
        ");
        $stmt->execute([$levelId, $name, $categoryId]);

        if ($stmt->fetch()) {
            categoryRedirect('error', 'Another category already uses this name under the selected level.');
        }

        $stmt = $pdo->prepare("
            UPDATE level_categories
            SET
                level_id = ?,
                category_name = ?,
                description = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $levelId,
            $name,
            $description !== '' ? $description : null,
            $categoryId
        ]);

        categoryRedirect('success', 'Category updated successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVATE / DEACTIVATE
    |--------------------------------------------------------------------------
    */

    if ($action === 'toggle') {

        if (!$categoryId || $categoryId <= 0) {
            categoryRedirect('error', 'Invalid category ID.');
        }

        $stmt = $pdo->prepare("
            SELECT id, status
            FROM level_categories
            WHERE id = ?
        ");
        $stmt->execute([$categoryId]);

        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$category) {
            categoryRedirect('error', 'Category not found.');
        }

        $newStatus = $category['status'] === 'active'
            ? 'inactive'
            : 'active';

        $stmt = $pdo->prepare("
            UPDATE level_categories
            SET status = ?
            WHERE id = ?
        ");

        $stmt->execute([$newStatus, $categoryId]);

        categoryRedirect(
            'success',
            'Category ' . $newStatus . ' successfully.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DELETE CATEGORY
    |--------------------------------------------------------------------------
    */

    if ($action === 'delete') {

        if (!$categoryId || $categoryId <= 0) {
            categoryRedirect('error', 'Invalid category ID.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT id
            FROM level_categories
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->execute([$categoryId]);

        if (!$stmt->fetch()) {
            throw new Exception('Category not found.');
        }

        // Prevent deleting categories with teaching materials
        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM teaching_materials
            WHERE level_category_id = ?
        ");
        $stmt->execute([$categoryId]);

        if ((int)$stmt->fetchColumn() > 0) {
            throw new Exception(
                'Cannot delete this category because it has existing teaching materials.'
            );
        }

        $stmt = $pdo->prepare("
            DELETE FROM level_categories
            WHERE id = ?
        ");
        $stmt->execute([$categoryId]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Unable to delete category.');
        }

        $pdo->commit();

        categoryRedirect('success', 'Category deleted successfully.');
    }

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Category Process Error: ' . $e->getMessage());

    categoryRedirect('error', $e->getMessage());
}
