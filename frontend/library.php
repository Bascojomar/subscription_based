
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('teacher');

$user = currentUser();

$isAdmin = isAdmin();
$isTeacher = isTeacher();

$pageTitle = 'Teaching Library';
$currentPage = 'library';

function libraryEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// ==========================================
// SUBSCRIPTION STATUS
// GLOBAL ACCESS - ALL LEVELS
// ==========================================

$stmt = $pdo->prepare("
    SELECT EXISTS (
        SELECT 1
        FROM teacher_subscriptions ts
        WHERE ts.teacher_id = ?
          AND ts.status = 'active'
          AND ts.payment_status = 'paid'
          AND (
              ts.end_date IS NULL
              OR ts.end_date >= CURDATE()
          )
    )
");

$stmt->execute([(int)$user['id']]);

$hasSubscription = (bool)$stmt->fetchColumn();


// ==========================================
// FETCH LEVELS
// ==========================================

$stmt = $pdo->query("
    SELECT id, level_name
    FROM levels
    ORDER BY level_name ASC
");

$levels = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// FETCH CATEGORIES
// ==========================================

$stmt = $pdo->query("
    SELECT DISTINCT c.id, c.category_name
    FROM categories c
    INNER JOIN level_categories lc
        ON lc.category_id = c.id
    ORDER BY c.category_name ASC
");

$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// SEARCH AND FILTER
// ==========================================

$search = trim($_GET['search'] ?? '');

$levelId = filter_input(
    INPUT_GET,
    'level',
    FILTER_VALIDATE_INT
);

$categoryId = filter_input(
    INPUT_GET,
    'category',
    FILTER_VALIDATE_INT
);

if (!$levelId || $levelId < 1) {
    $levelId = null;
}

if (!$categoryId || $categoryId < 1) {
    $categoryId = null;
}


// ==========================================
// PAGINATION
// ==========================================

$perPage = 8;

$currentPageNumber = filter_input(
    INPUT_GET,
    'page',
    FILTER_VALIDATE_INT
);

$currentPageNumber = max(1, (int)$currentPageNumber);

$offset = ($currentPageNumber - 1) * $perPage;


// ==========================================
// BASE QUERY
// SHOW FREE + SUBSCRIPTION MATERIALS
// ==========================================

$baseSql = "
    FROM teaching_materials tm

    INNER JOIN level_categories lc
        ON lc.id = tm.level_category_id

    INNER JOIN levels l
        ON l.id = lc.level_id

    INNER JOIN categories c
        ON c.id = lc.category_id

    WHERE tm.status = 'published'
";

$params = [];

if ($search !== '') {

    $baseSql .= "
        AND (
            tm.title LIKE ?
            OR tm.description LIKE ?
        )
    ";

    $keyword = '%' . $search . '%';

    $params[] = $keyword;
    $params[] = $keyword;
}

if ($levelId) {
    $baseSql .= " AND lc.level_id = ?";
    $params[] = $levelId;
}

if ($categoryId) {
    $baseSql .= " AND lc.category_id = ?";
    $params[] = $categoryId;
}


// ==========================================
// TOTAL MATERIALS
// ==========================================

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    $baseSql
");

$stmt->execute($params);

$totalMaterials = (int)$stmt->fetchColumn();

$totalPages = (int)ceil($totalMaterials / $perPage);

if ($totalPages > 0 && $currentPageNumber > $totalPages) {

    $currentPageNumber = $totalPages;

    $offset = ($currentPageNumber - 1) * $perPage;

}


// ==========================================
// FETCH MATERIALS
// ==========================================

$sql = "
    SELECT
        tm.*,
        lc.level_id,
        l.level_name,
        c.category_name

    $baseSql

    ORDER BY tm.created_at DESC, tm.id DESC

    LIMIT $perPage OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// PAGINATION URL
// PRESERVE SEARCH AND FILTERS
// ==========================================

function libraryPageUrl($page)
{
    $query = $_GET;

    $query['page'] = $page;

    return 'library.php?' . http_build_query($query);
}


// ==========================================
// HEADER AND SIDEBAR
// ==========================================

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<style>

/* ==========================================
   LIBRARY THEME
========================================== */

.library-container {
    padding: 28px;
    background: #f5f8ff;
    min-height: 100vh;
}

.library-header {
    margin-bottom: 25px;
}

.library-header h3 {
    color: #1e3a8a;
    font-weight: 750;
}

.library-header p {
    color: #64748b;
}

.library-count {
    background: #2563eb;
    color: #fff;
    padding: 10px 18px;
    border-radius: 10px;
    font-weight: 600;
}

/* SUBSCRIPTION NOTICE */

.subscription-notice {
    background: #fff;
    border: 1px solid #dbeafe;
    border-left: 5px solid #2563eb;
    border-radius: 12px;
    padding: 17px 20px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 15px;
}

.subscription-notice .notice-icon {
    width: 45px;
    height: 45px;
    border-radius: 10px;
    background: #dbeafe;
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    flex-shrink: 0;
}

.subscription-notice h6 {
    color: #1e3a8a;
    font-weight: 700;
    margin-bottom: 3px;
}

.subscription-notice p {
    font-size: 13px;
    color: #64748b;
    margin: 0;
}

/* SEARCH */

.library-filter-card {
    border: 1px solid #e5edff;
    border-radius: 14px;
    background: white;
    box-shadow: 0 3px 12px rgba(30,58,138,.05);
}

.library-search,
.library-filter {
    border-radius: 9px;
    border: 1px solid #dbeafe;
    padding: 11px 13px;
}

.library-search:focus,
.library-filter:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}

/* BOOK GRID */

.library-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 25px;
}

/* BOOK */

.library-book {
    position: relative;
    min-width: 0;
    height: 100%;
    background: white;
    border: 1px solid #e5edff;
    border-radius: 13px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(30,58,138,.06);
    transition: .25s ease;
}

.library-book:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 25px rgba(37,99,235,.13);
    border-color: #93c5fd;
}

/* COVER */

.book-cover {
    height: 230px;
    width: 100%;
    position: relative;
    background: #eff6ff;
    overflow: hidden;
}

.book-cover img {
    height: 100%;
    width: 100%;
    object-fit: cover;
    transition: .3s ease;
}

.library-book:hover .book-cover img {
    transform: scale(1.04);
}

.book-placeholder {
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #2563eb;
    background: linear-gradient(135deg, #dbeafe, #eff6ff);
}

.book-placeholder i {
    font-size: 75px;
}

/* TYPE */

.book-type {
    position: absolute;
    top: 12px;
    right: 12px;
    background: #2563eb;
    color: white;
    font-size: 11px;
    padding: 6px 11px;
    border-radius: 20px;
    font-weight: 600;
}

/* ACCESS LABEL */

.book-access {
    position: absolute;
    top: 12px;
    left: 12px;
    font-size: 10px;
    font-weight: 700;
    padding: 7px 10px;
    border-radius: 20px;
    z-index: 2;
}

.book-access.free {
    background: #dcfce7;
    color: #166534;
}

.book-access.locked {
    background: #fff7ed;
    color: #c2410c;
}

.book-access.subscribed {
    background: #dbeafe;
    color: #1d4ed8;
}

/* LOCK OVERLAY */

.lock-overlay {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, .48);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    color: white;
    opacity: 0;
    transition: .25s ease;
}

.library-book.is-locked:hover .lock-overlay {
    opacity: 1;
}

.lock-overlay i {
    font-size: 42px;
    margin-bottom: 8px;
}

.lock-overlay span {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
}

/* CONTENT */

.book-content {
    padding: 19px;
    display: flex;
    flex-direction: column;
    min-height: 260px;
}

.book-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 13px;
}

.book-level {
    background: #dbeafe;
    color: #1d4ed8;
    font-size: 11px;
    padding: 5px 9px;
    border-radius: 5px;
    font-weight: 600;
}

.book-category {
    background: #f1f5f9;
    color: #475569;
    font-size: 11px;
    padding: 5px 9px;
    border-radius: 5px;
    font-weight: 600;
}

.book-title {
    color: #1e3a8a;
    font-weight: 700;
    font-size: 17px;
    line-height: 1.4;
    margin-bottom: 9px;
}

.book-description {
    color: #64748b;
    font-size: 13px;
    line-height: 1.6;
    min-height: 42px;
    margin-bottom: 18px;
}

.book-meta {
    border-top: 1px solid #eef2ff;
    padding-top: 13px;
    margin-top: auto;
    margin-bottom: 15px;
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    color: #64748b;
    font-size: 12px;
}

.book-meta i {
    color: #2563eb;
}

/* BUTTON */

.book-button {
    display: block;
    text-align: center;
    padding: 10px;
    background: #2563eb;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    transition: .2s ease;
    border: none;
    width: 100%;
}

.book-button:hover {
    background: #1e40af;
    color: white;
}

.book-button.locked-button {
    background: #e2e8f0;
    color: #64748b;
    cursor: not-allowed;
}

.book-button.locked-button:hover {
    background: #cbd5e1;
}

/* PAGINATION */

.library-pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 7px;
    flex-wrap: wrap;
    margin-top: 35px;
}

.library-pagination a,
.library-pagination span {
    min-width: 39px;
    height: 39px;
    display: inline-flex;
    justify-content: center;
    align-items: center;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    border: 1px solid #dbeafe;
    background: white;
    color: #2563eb;
    padding: 0 12px;
}

.library-pagination a:hover {
    background: #eff6ff;
}

.library-pagination .active {
    background: #2563eb;
    color: white;
    border-color: #2563eb;
}

.library-pagination .disabled {
    color: #94a3b8;
    background: #f1f5f9;
    cursor: not-allowed;
}

/* RESULTS */

.library-results {
    color: #64748b;
    font-size: 13px;
}

/* EMPTY */

.library-empty {
    background: white;
    border: 1px solid #e5edff;
    border-radius: 14px;
    padding: 75px 20px;
    text-align: center;
}

.library-empty i {
    font-size: 75px;
    color: #93c5fd;
}

.library-empty h5 {
    color: #1e3a8a;
    font-weight: 700;
}

/* RESPONSIVE */

@media(max-width:1200px) {
    .library-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

@media(max-width:900px) {
    .library-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width:576px) {
    .library-container {
        padding: 14px;
    }

    .library-grid {
        grid-template-columns: 1fr;
    }

    .book-cover {
        height: 250px;
    }

    .subscription-notice {
        align-items: flex-start;
    }
}

</style>


<div class="main-wrapper">

<main class="page-content library-container">

    <!-- HEADER -->

    <div class="library-header d-flex justify-content-between align-items-center flex-wrap gap-3">

        <div>

            <h3 class="mb-1">
                <i class="bi bi-book-half me-2"></i>
                Teaching Library
            </h3>

            <p class="mb-0">
                Discover books, learning resources, and teaching materials.
            </p>

        </div>

        <div class="library-count">

            <i class="bi bi-collection me-1"></i>

            <?= number_format($totalMaterials) ?> Materials

        </div>

    </div>


    <!-- SUBSCRIPTION NOTICE -->

    <div class="subscription-notice">

        <div class="notice-icon">

            <?php if ($hasSubscription): ?>

                <i class="bi bi-patch-check-fill"></i>

            <?php else: ?>

                <i class="bi bi-lock-fill"></i>

            <?php endif; ?>

        </div>

        <div>

            <?php if ($hasSubscription): ?>

                <h6>
                    Subscription Active
                </h6>

                <p>
                    You have full access to all subscription-based teaching materials.
                </p>

            <?php else: ?>

                <h6>
                    Subscription Required
                </h6>

                <p>
                    Free books are available to everyone. Subscribe to unlock all premium books and learning resources.
                </p>

            <?php endif; ?>

        </div>

    </div>


    <!-- SEARCH AND FILTER -->

    <div class="card library-filter-card mb-4">

        <div class="card-body p-4">

            <form method="GET">

                <div class="row g-3">

                    <div class="col-lg-5">

                        <label class="form-label fw-semibold">
                            Search Library
                        </label>

                        <input
                            type="text"
                            name="search"
                            class="form-control library-search"
                            placeholder="Search books and materials..."
                            value="<?= libraryEscape($search) ?>"
                        >

                    </div>


                    <div class="col-lg-3">

                        <label class="form-label fw-semibold">
                            Education Level
                        </label>

                        <select name="level" class="form-select library-filter">

                            <option value="">All Levels</option>

                            <?php foreach ($levels as $level): ?>

                                <option
                                    value="<?= (int)$level['id'] ?>"
                                    <?= (string)$levelId === (string)$level['id'] ? 'selected' : '' ?>
                                >

                                    <?= libraryEscape($level['level_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-lg-3">

                        <label class="form-label fw-semibold">
                            Category
                        </label>

                        <select name="category" class="form-select library-filter">

                            <option value="">All Categories</option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= (int)$category['id'] ?>"
                                    <?= (string)$categoryId === (string)$category['id'] ? 'selected' : '' ?>
                                >

                                    <?= libraryEscape($category['category_name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="col-lg-1 d-flex align-items-end">

                        <button
                            type="submit"
                            class="btn btn-primary w-100 py-2"
                            title="Search">

                            <i class="bi bi-search"></i>

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>


    <!-- BOOK COLLECTION -->

    <?php if (!empty($materials)): ?>

        <div class="library-grid">

            <?php foreach ($materials as $material): ?>

                <?php

                $coverUrl = null;

                if (!empty($material['cover_image'])) {

                    $coverPath = ltrim(
                        str_replace('\\', '/', $material['cover_image']),
                        '/'
                    );

                    if (
                        strpos($coverPath, 'uploads/covers/') === 0 &&
                        strpos($coverPath, '..') === false &&
                        is_file(dirname(__DIR__) . '/' . $coverPath)
                    ) {

                        $coverUrl = '../' . $coverPath;

                    }

                }

                $isLocked = (
                    $material['access_type'] === 'subscription'
                    && !$hasSubscription
                );

                ?>

                <div class="library-book <?= $isLocked ? 'is-locked' : '' ?>">

                    <!-- COVER -->

                    <div class="book-cover">

                        <?php if ($coverUrl): ?>

                            <img
                                src="<?= libraryEscape($coverUrl) ?>"
                                alt="<?= libraryEscape($material['title']) ?>"
                                loading="lazy"
                            >

                        <?php else: ?>

                            <div class="book-placeholder">

                                <i class="bi bi-journal-bookmark-fill"></i>

                            </div>

                        <?php endif; ?>


                        <!-- MATERIAL TYPE -->

                        <span class="book-type">

                            <?= strtoupper(libraryEscape($material['material_type'])) ?>

                        </span>


                        <!-- ACCESS BADGE -->

                        <?php if ($isLocked): ?>

                            <span class="book-access locked">

                                <i class="bi bi-lock-fill me-1"></i>
                                LOCKED

                            </span>

                        <?php elseif ($material['access_type'] === 'subscription'): ?>

                            <span class="book-access subscribed">

                                <i class="bi bi-patch-check-fill me-1"></i>
                                PREMIUM

                            </span>

                        <?php else: ?>

                            <span class="book-access free">

                                <i class="bi bi-unlock-fill me-1"></i>
                                FREE

                            </span>

                        <?php endif; ?>


                        <!-- LOCK OVERLAY -->

                        <?php if ($isLocked): ?>

                            <div class="lock-overlay">

                                <i class="bi bi-lock-fill"></i>

                                <span>SUBSCRIPTION REQUIRED</span>

                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- DETAILS -->

                    <div class="book-content">

                        <div class="book-tags">

                            <span class="book-level">

                                <?= libraryEscape($material['level_name']) ?>

                            </span>

                            <span class="book-category">

                                <?= libraryEscape($material['category_name']) ?>

                            </span>

                        </div>


                        <h5 class="book-title">

                            <?= libraryEscape($material['title']) ?>

                        </h5>


                        <p class="book-description">

                            <?= libraryEscape(
                                mb_strimwidth(
                                    strip_tags($material['description'] ?? 'No description available.'),
                                    0,
                                    100,
                                    '...'
                                )
                            ) ?>

                        </p>


                        <div class="book-meta">

                            <span>

                                <i class="bi bi-file-earmark-text me-1"></i>

                                <?= (int)$material['total_pages'] ?> Pages

                            </span>

                            <span>

                                <?php if ($isLocked): ?>

                                    <i class="bi bi-lock-fill me-1"></i>
                                    Locked

                                <?php else: ?>

                                    <i class="bi bi-unlock-fill me-1"></i>
                                    Available

                                <?php endif; ?>

                            </span>

                        </div>


                        <!-- OPEN BUTTON -->

                        <?php if ($isLocked): ?>

                            <button
                                type="button"
                                class="book-button locked-button"
                                disabled>

                                <i class="bi bi-lock-fill me-1"></i>
                                Subscribe to Unlock

                            </button>

                        <?php else: ?>

                            <a
                                href="presentation_view.php?id=<?= (int)$material['id'] ?>"
                                class="book-button">

                                <i class="bi bi-book-half me-1"></i>
                                Open Book

                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>


        <!-- RESULTS INFORMATION -->

        <div class="d-flex justify-content-between align-items-center flex-wrap mt-4">

            <div class="library-results">

                Showing

                <?= number_format($offset + 1) ?>

                -

                <?= number_format(min($offset + $perPage, $totalMaterials)) ?>

                of

                <?= number_format($totalMaterials) ?>

                materials

            </div>

            <div class="library-results mt-2 mt-md-0">

                <?= $perPage ?> books per page

            </div>

        </div>


        <!-- PAGINATION -->

        <?php if ($totalPages > 1): ?>

            <nav class="library-pagination" aria-label="Library pagination">

                <!-- PREVIOUS -->

                <?php if ($currentPageNumber > 1): ?>

                    <a href="<?= libraryEscape(libraryPageUrl($currentPageNumber - 1)) ?>"
                       aria-label="Previous page">

                        <i class="bi bi-chevron-left"></i>

                    </a>

                <?php else: ?>

                    <span class="disabled">

                        <i class="bi bi-chevron-left"></i>

                    </span>

                <?php endif; ?>


                <!-- PAGE NUMBERS -->

                <?php

                $startPage = max(1, $currentPageNumber - 2);

                $endPage = min(
                    $totalPages,
                    $currentPageNumber + 2
                );

                if ($startPage > 1):

                ?>

                    <a href="<?= libraryEscape(libraryPageUrl(1)) ?>">
                        1
                    </a>

                    <?php if ($startPage > 2): ?>

                        <span class="disabled">...</span>

                    <?php endif; ?>

                <?php endif; ?>


                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>

                    <?php if ($i === $currentPageNumber): ?>

                        <span class="active" aria-current="page">
                            <?= $i ?>
                        </span>

                    <?php else: ?>

                        <a href="<?= libraryEscape(libraryPageUrl($i)) ?>">
                            <?= $i ?>
                        </a>

                    <?php endif; ?>

                <?php endfor; ?>


                <?php if ($endPage < $totalPages): ?>

                    <?php if ($endPage < $totalPages - 1): ?>

                        <span class="disabled">...</span>

                    <?php endif; ?>

                    <a href="<?= libraryEscape(libraryPageUrl($totalPages)) ?>">
                        <?= $totalPages ?>
                    </a>

                <?php endif; ?>


                <!-- NEXT -->

                <?php if ($currentPageNumber < $totalPages): ?>

                    <a href="<?= libraryEscape(libraryPageUrl($currentPageNumber + 1)) ?>"
                       aria-label="Next page">

                        <i class="bi bi-chevron-right"></i>

                    </a>

                <?php else: ?>

                    <span class="disabled">

                        <i class="bi bi-chevron-right"></i>

                    </span>

                <?php endif; ?>

            </nav>

        <?php endif; ?>


    <?php else: ?>

        <!-- EMPTY STATE -->

        <div class="library-empty">

            <i class="bi bi-journal-x"></i>

            <h5 class="mt-3">
                No Books Found
            </h5>

            <p class="text-muted">

                No available teaching materials match your search.

            </p>

            <a
                href="library.php"
                class="btn btn-outline-primary mt-2">

                <i class="bi bi-arrow-counterclockwise me-1"></i>
                Clear Filters

            </a>

        </div>

    <?php endif; ?>


    <!-- FOOTER -->


</main>

</div>

<?php include __DIR__ . '/partials/footer.php'; ?>
