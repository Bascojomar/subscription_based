<?php

require_once __DIR__ . '/../config/auth.php';

requireRole('teacher');

$pageTitle = 'Teaching Library';
$currentPage = 'library';

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<div class="main-wrapper">

    <?php include __DIR__ . '/partials/navbar.php'; ?>

    <main class="page-content">

        <h2 class="page-title">Teaching Library</h2>

        <!-- Library content here -->

    </main>

</div>

<?php include __DIR__ . '/partials/footer.php'; ?>