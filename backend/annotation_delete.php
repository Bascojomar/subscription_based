<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid method.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

$csrfToken = $data['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$materialId = filter_var($data['material_id'] ?? null, FILTER_VALIDATE_INT);
$pageNumber = filter_var($data['page_number'] ?? null, FILTER_VALIDATE_INT);

if (!$materialId || !$pageNumber || $materialId <= 0 || $pageNumber <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$stmt = $pdo->prepare("
    DELETE FROM annotations
    WHERE teacher_id = ?
      AND material_id = ?
      AND page_number = ?
");

$stmt->execute([$user['id'], $materialId, $pageNumber]);

echo json_encode([
    'success' => true,
    'deleted' => $stmt->rowCount()
]);