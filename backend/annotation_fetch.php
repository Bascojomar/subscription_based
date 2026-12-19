<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

requireLogin();

$user = currentUser();

$materialId = filter_input(INPUT_GET, 'material_id', FILTER_VALIDATE_INT);
$pageNumber = filter_input(INPUT_GET, 'page_number', FILTER_VALIDATE_INT);

if (!$materialId || !$pageNumber || $materialId <= 0 || $pageNumber <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, tool_type, color, stroke_width, content
    FROM annotations
    WHERE teacher_id = ?
      AND material_id = ?
      AND page_number = ?
    ORDER BY id ASC
");

$stmt->execute([$user['id'], $materialId, $pageNumber]);

echo json_encode([
    'success' => true,
    'annotations' => $stmt->fetchAll(PDO::FETCH_ASSOC)
]);