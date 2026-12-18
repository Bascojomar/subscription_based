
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

function redirectLevel($type, $message) {
    $_SESSION[$type] = $message;
    header('Location: ../frontend/levels.php');
    exit;
}

function cleanInput($value) {
    return trim((string)$value);
}


// POST ONLY

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectLevel('error', 'Invalid request method.');
}


// CSRF VALIDATION

$token = $_POST['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    redirectLevel('error', 'Invalid security token. Please try again.');
}


// GET ACTION

$action = $_POST['action'] ?? '';

$allowedActions = ['add', 'edit', 'delete', 'toggle'];

if (!in_array($action, $allowedActions, true)) {
    redirectLevel('error', 'Invalid action.');
}


$levelId = filter_var(
    $_POST['level_id'] ?? null,
    FILTER_VALIDATE_INT
);


try {

    /*
    |--------------------------------------------------------------------------
    | ADD LEVEL
    |--------------------------------------------------------------------------
    */

    if ($action === 'add') {

        $levelName = cleanInput($_POST['level_name'] ?? '');
        $description = cleanInput($_POST['description'] ?? '');

        if ($levelName === '') {
            redirectLevel('error', 'Level name is required.');
        }

        if (mb_strlen($levelName) > 100) {
            redirectLevel('error', 'Level name must not exceed 100 characters.');
        }

        // Check duplicate name

        $stmt = $pdo->prepare("
            SELECT id
            FROM levels
            WHERE LOWER(level_name) = LOWER(?)
            LIMIT 1
        ");

        $stmt->execute([$levelName]);

        if ($stmt->fetch()) {
            redirectLevel('error', 'This level already exists.');
        }

        $stmt = $pdo->prepare("
            INSERT INTO levels (
                level_name,
                description,
                status
            )
            VALUES (?, ?, 'active')
        ");

        $stmt->execute([
            $levelName,
            $description !== '' ? $description : null
        ]);

        redirectLevel('success', 'Level added successfully.');

    }


    /*
    |--------------------------------------------------------------------------
    | EDIT LEVEL
    |--------------------------------------------------------------------------
    */

    if ($action === 'edit') {

        if (!$levelId || $levelId <= 0) {
            redirectLevel('error', 'Invalid level ID.');
        }

        $levelName = cleanInput($_POST['level_name'] ?? '');
        $description = cleanInput($_POST['description'] ?? '');

        if ($levelName === '') {
            redirectLevel('error', 'Level name is required.');
        }

        if (mb_strlen($levelName) > 100) {
            redirectLevel('error', 'Level name must not exceed 100 characters.');
        }

        $stmt = $pdo->prepare("
            SELECT id
            FROM levels
            WHERE LOWER(level_name) = LOWER(?)
            AND id != ?
            LIMIT 1
        ");

        $stmt->execute([$levelName, $levelId]);

        if ($stmt->fetch()) {
            redirectLevel('error', 'Another level already uses this name.');
        }

        $stmt = $pdo->prepare("
            UPDATE levels
            SET
                level_name = ?,
                description = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $levelName,
            $description !== '' ? $description : null,
            $levelId
        ]);

        redirectLevel('success', 'Level updated successfully.');

    }


    /*
    |--------------------------------------------------------------------------
    | TOGGLE STATUS
    |--------------------------------------------------------------------------
    */

    if ($action === 'toggle') {

        if (!$levelId || $levelId <= 0) {
            redirectLevel('error', 'Invalid level ID.');
        }

        $stmt = $pdo->prepare("
            SELECT id, status
            FROM levels
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$levelId]);

        $level = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$level) {
            redirectLevel('error', 'Level not found.');
        }

        $newStatus = $level['status'] === 'active'
            ? 'inactive'
            : 'active';

        $stmt = $pdo->prepare("
            UPDATE levels
            SET status = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $newStatus,
            $levelId
        ]);

        redirectLevel(
            'success',
            'Level ' . $newStatus . ' successfully.'
        );

    }


    /*
    |--------------------------------------------------------------------------
    | DELETE LEVEL
    |--------------------------------------------------------------------------
    */

    if ($action === 'delete') {

        if (!$levelId || $levelId <= 0) {
            redirectLevel('error', 'Invalid level ID.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            SELECT id
            FROM levels
            WHERE id = ?
            FOR UPDATE
        ");

        $stmt->execute([$levelId]);

        if (!$stmt->fetch()) {
            throw new Exception('Level not found.');
        }

        // Prevent deleting levels with categories

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM level_categories
            WHERE level_id = ?
        ");

        $stmt->execute([$levelId]);

        $categoryCount = (int)$stmt->fetchColumn();

        if ($categoryCount > 0) {
            throw new Exception(
                'Cannot delete this level because it has existing categories. Remove or reassign its categories first.'
            );
        }

        // Delete only if there are no related categories

        $stmt = $pdo->prepare("
            DELETE FROM levels
            WHERE id = ?
        ");

        $stmt->execute([$levelId]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Unable to delete level.');
        }

        $pdo->commit();

        redirectLevel('success', 'Level deleted successfully.');

    }


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Level Process Error: ' . $e->getMessage());

    redirectLevel('error', $e->getMessage());

}
