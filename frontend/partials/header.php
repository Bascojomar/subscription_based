<?php
$pageTitle = $pageTitle ?? 'Dashboard';

// Load system branding from Settings. This partial is included by pages in frontend/.
require_once __DIR__ . '/../../config/database.php';

$headerSettings = [];
try {
    $stmt = $pdo->prepare("
        SELECT setting_key, setting_value
        FROM system_settings
        WHERE setting_key IN ('system_name', 'system_logo', 'system_favicon')
    ");
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $headerSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (Throwable $e) {
    error_log('Unable to load header branding: ' . $e->getMessage());
}

$systemName = trim($headerSettings['system_name'] ?? '') ?: 'Subscription Based';
$systemLogo = trim($headerSettings['system_logo'] ?? '');
$systemFavicon = trim($headerSettings['system_favicon'] ?? '');

// Settings stores paths relative to the project root; frontend pages are one folder below it.
$brandingLogoUrl = $systemLogo !== '' ? '../' . ltrim($systemLogo, '/') : '';
$brandingFaviconUrl = $systemFavicon !== '' ? '../' . ltrim($systemFavicon, '/') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | <?= htmlspecialchars($systemName, ENT_QUOTES, 'UTF-8') ?></title>

    <?php if ($brandingFaviconUrl !== ''): ?>
        <link rel="icon" href="<?= htmlspecialchars($brandingFaviconUrl, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
