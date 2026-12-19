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

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data.']);
    exit;
}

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
$toolType = $data['tool_type'] ?? '';
$color = $data['color'] ?? '#000000';
$strokeWidth = filter_var($data['stroke_width'] ?? 3, FILTER_VALIDATE_FLOAT);
$content = $data['content'] ?? null;

$allowedTools = ['pen', 'highlighter', 'text', 'eraser', 'shape'];

if (
    !$materialId || $materialId <= 0 ||
    !$pageNumber || $pageNumber <= 0 ||
    !in_array($toolType, $allowedTools, true) ||
    !is_string($color) ||
    !preg_match('/^#[0-9a-fA-F]{6}$/', $color) ||
    $strokeWidth === false ||
    $strokeWidth < 1 || $strokeWidth > 50 ||
    !is_array($content)
) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid annotation data.']);
    exit;
}

$contentJson = json_encode($content);

if ($contentJson === false || strlen($contentJson) > 2000000) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Annotation data is too large.']);
    exit;
}

// Verify that the requested page belongs to this material.
$stmt = $pdo->prepare("
    SELECT id
    FROM material_pages
    WHERE material_id = ?
      AND page_number = ?
    LIMIT 1
");

$stmt->execute([$materialId, $pageNumber]);

if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Page not found.']);
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO annotations
        (teacher_id, material_id, page_number, tool_type, color, stroke_width, content)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$stmt->execute([
    $user['id'],
    $materialId,
    $pageNumber,
    $toolType,
    $color,
    $strokeWidth,
    $contentJson
]);

echo json_encode([
    'success' => true,
    'annotation_id' => $pdo->lastInsertId()
]); 