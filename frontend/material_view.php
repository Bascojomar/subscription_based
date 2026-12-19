
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireLogin();

$user = currentUser();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

$isAdmin = isAdmin();
$isTeacher = isTeacher();

if (!$isAdmin && !$isTeacher) {
    http_response_code(403);
    exit('Unauthorized access.');
}

$pageTitle = 'View Material';
$currentPage = 'materials';

function materialViewEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$materialId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$materialId || $materialId <= 0) {
    $_SESSION['error'] = 'Invalid material ID.';
    header('Location: materials.php');
    exit;
}


// =====================================================
// FETCH MATERIAL
// =====================================================

$stmt = $pdo->prepare("
    SELECT
        tm.*,
        lc.level_id,
        l.level_code,
        l.level_name,
        c.category_name,
        u.full_name AS uploaded_by_name

    FROM teaching_materials tm

    INNER JOIN level_categories lc
        ON lc.id = tm.level_category_id

    INNER JOIN levels l
        ON l.id = lc.level_id

    INNER JOIN categories c
        ON c.id = lc.category_id

    LEFT JOIN users u
        ON u.id = tm.uploaded_by

    WHERE tm.id = ?

    LIMIT 1
");

$stmt->execute([$materialId]);

$material = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$material) {
    $_SESSION['error'] = 'Teaching material not found.';
    header('Location: materials.php');
    exit;
}


// =====================================================
// ACCESS VALIDATION
// =====================================================

if ($isTeacher) {

    if ($material['status'] !== 'published') {
        http_response_code(403);
        exit('This material is not available.');
    }

    $hasAccess = false;

    // FREE MATERIAL

    if ($material['access_type'] === 'free') {
        $hasAccess = true;
    }

    // SUBSCRIPTION MATERIAL

    if (!$hasAccess) {

        $stmt = $pdo->prepare("
            SELECT ts.id

            FROM teacher_subscriptions ts

            INNER JOIN teacher_level_access tla
                ON tla.teacher_id = ts.teacher_id

            WHERE ts.teacher_id = ?
            AND tla.level_id = ?
            AND ts.status = 'active'
            AND ts.payment_status = 'paid'

            AND (
                ts.end_date IS NULL
                OR ts.end_date >= CURDATE()
            )

            AND (
                tla.expires_at IS NULL
                OR tla.expires_at >= NOW()
            )

            LIMIT 1
        ");

        $stmt->execute([
            $user['id'],
            $material['level_id']
        ]);

        $hasAccess = (bool)$stmt->fetch();
    }

    if (!$hasAccess) {
        http_response_code(403);
        exit(
            'You do not have access to this material. Please check your subscription.'
        );
    }

}


// =====================================================
// FILE VALIDATION
// =====================================================

$fileRelativePath = ltrim(
    str_replace('\\', '/', $material['file_path']),
    '/'
);

if (
    strpos($fileRelativePath, 'uploads/materials/') !== 0 ||
    strpos($fileRelativePath, '..') !== false
) {
    http_response_code(404);
    exit('Invalid material file path.');
}

$fileAbsolutePath = dirname(__DIR__) . '/' . $fileRelativePath;

if (!is_file($fileAbsolutePath)) {
    http_response_code(404);
    exit('Material file does not exist.');
}

$fileExtension = strtolower(
    pathinfo($fileAbsolutePath, PATHINFO_EXTENSION)
);

$isPdf = ($fileExtension === 'pdf');

$fileUrl = '../' . $fileRelativePath;


// =====================================================
// FILE SIZE
// =====================================================

$fileSize = (int)($material['file_size'] ?? 0);

if ($fileSize >= 1048576) {
    $formattedSize = number_format($fileSize / 1048576, 2) . ' MB';
} else {
    $formattedSize = number_format($fileSize / 1024, 2) . ' KB';
}


// =====================================================
// COVER IMAGE
// =====================================================

$coverUrl = null;

if (!empty($material['cover_image'])) {

    $coverRelativePath = ltrim(
        str_replace('\\', '/', $material['cover_image']),
        '/'
    );

    if (
        strpos($coverRelativePath, 'uploads/covers/') === 0 &&
        strpos($coverRelativePath, '..') === false
    ) {
        $coverAbsolutePath = dirname(__DIR__) . '/' . $coverRelativePath;

        if (is_file($coverAbsolutePath)) {
            $coverUrl = '../' . $coverRelativePath;
        }
    }

}

require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/partials/sidebar.php';

?>

<style>

.material-view-container {
    padding: 24px;
}

.material-info-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,.06);
}

.material-cover {
    width: 100%;
    max-height: 280px;
    object-fit: contain;
    background: #f8f9fa;
    border-radius: 10px;
}

.pdf-viewer-card {
    border: none;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0,0,0,.08);
}

.pdf-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px;
    background: #212529;
    color: white;
}

.pdf-toolbar button {
    min-width: 38px;
}

#canvasWrapper {
    position: relative;
    line-height: 0;
}

#pdfCanvas {
    display: block;
    max-width: 100%;
    height: auto;
}

#annotationCanvas {
    position: absolute;
    top: 0;
    left: 0;
    z-index: 2;
}

.pdf-page-area {
    background: #525659;
    min-height: 650px;
    padding: 25px;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    overflow: auto;
}

#pdfCanvas {
    background: white;
    box-shadow: 0 2px 12px rgba(0,0,0,.3);
    max-width: 100%;
}

.pdf-page-status {
    font-size: 13px;
    color: #adb5bd;
}

.material-meta {
    font-size: 14px;
    color: #6c757d;
}

@media(max-width:768px) {

    .material-view-container {
        padding: 12px;
    }

    .pdf-page-area {
        padding: 10px;
        min-height: 450px;
    }

}

</style>


<div class="main-wrapper">

    <div class="page-content material-view-container">

        <!-- PAGE HEADER -->

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

            <div>

                <h3 class="fw-bold mb-1">
                    Material Details
                </h3>

                <p class="text-muted mb-0">
                    View teaching material and document information.
                </p>

            </div>

            <a href="materials.php" class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left"></i>
                Back to Materials

            </a>

        </div>


        <!-- MATERIAL INFORMATION -->

        <div class="card material-info-card mb-4">

            <div class="card-body">

                <div class="row g-4">

                    <div class="col-md-3">

                        <?php if ($coverUrl): ?>

                            <img
                                src="<?= materialViewEscape($coverUrl) ?>"
                                class="material-cover"
                                alt="Material Cover"
                            >

                        <?php else: ?>

                            <div class="bg-light rounded d-flex justify-content-center align-items-center"
                                 style="height:220px;">

                                <i class="bi bi-file-earmark-text display-1 text-secondary"></i>

                            </div>

                        <?php endif; ?>

                    </div>


                    <div class="col-md-9">

                        <h4 class="fw-bold mb-2">

                            <?= materialViewEscape($material['title']) ?>

                        </h4>

                        <p class="text-muted">

                            <?= nl2br(materialViewEscape($material['description'] ?? 'No description available.')) ?>

                        </p>

                        <div class="row g-3 mt-2">

                            <div class="col-md-4">

                                <div class="material-meta">Level</div>

                                <strong>
                                    <?= materialViewEscape($material['level_name']) ?>
                                </strong>

                            </div>

                            <div class="col-md-4">

                                <div class="material-meta">Category</div>

                                <strong>
                                    <?= materialViewEscape($material['category_name']) ?>
                                </strong>

                            </div>

                            <div class="col-md-4">

                                <div class="material-meta">Material Type</div>

                                <strong>
                                    <?= ucfirst(materialViewEscape($material['material_type'])) ?>
                                </strong>

                            </div>

                            <div class="col-md-4">

                                <div class="material-meta">File Size</div>

                                <strong>
                                    <?= materialViewEscape($formattedSize) ?>
                                </strong>

                            </div>

                            <div class="col-md-4">

                                <div class="material-meta">Pages</div>

                                <strong>
                                    <?= (int)$material['total_pages'] ?>
                                </strong>

                            </div>

                            <div class="col-md-4">

                                <div class="material-meta">Access</div>

                                <strong>
                                    <?= ucfirst(materialViewEscape($material['access_type'])) ?>
                                </strong>

                            </div>

                        </div>

                        <div class="mt-4">

                            <a
                                href="<?= materialViewEscape($fileUrl) ?>"
                                class="btn btn-primary"
                                download
                            >

                                <i class="bi bi-download"></i>
                                Download Material

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- PDF VIEWER -->

        <?php if ($isPdf): ?>

            <div class="card pdf-viewer-card">

                <div class="pdf-toolbar">

                            <div class="d-flex align-items-center gap-2 flex-wrap">

                                <button type="button" class="btn btn-sm btn-outline-light" id="previousPage">
                                    <i class="bi bi-chevron-left"></i>
                                </button>

                                <span class="pdf-page-status">
                                    Page <span id="pageNumber">1</span> /
                                    <span id="pageCount"><?= (int)$material['total_pages'] ?></span>
                                </span>

                                <button type="button" class="btn btn-sm btn-outline-light" id="nextPage">
                                    <i class="bi bi-chevron-right"></i>
                                </button>

                            </div>

                            <div class="d-flex align-items-center gap-2 flex-wrap">

                                <button type="button" class="btn btn-sm btn-outline-light" id="zoomOut">
                                    <i class="bi bi-zoom-out"></i>
                                </button>

                                <span id="zoomLevel">100%</span>

                                <button type="button" class="btn btn-sm btn-outline-light" id="zoomIn">
                                    <i class="bi bi-zoom-in"></i>
                                </button>

                                <button type="button" class="btn btn-sm btn-outline-light" id="fullscreenButton">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </button>

                            </div>

                        </div>

                        <!-- ANNOTATION TOOLBAR -->

                        <div class="d-flex align-items-center flex-wrap gap-2 p-3 bg-light border-bottom">

                            <strong class="me-2">Annotation:</strong>

                            <button type="button" class="btn btn-sm btn-primary annotation-tool" data-tool="pen">
                                <i class="bi bi-pencil"></i> Pen
                            </button>

                            <button type="button" class="btn btn-sm btn-outline-warning annotation-tool" data-tool="highlighter">
                                <i class="bi bi-highlighter"></i> Highlighter
                            </button>

                            <button type="button" class="btn btn-sm btn-outline-secondary annotation-tool" data-tool="eraser">
                                <i class="bi bi-eraser"></i> Eraser
                            </button>

                            <label class="d-flex align-items-center gap-2 mb-0">
                                Color
                                <input type="color" id="annotationColor" value="#ff0000">
                            </label>

                            <label class="d-flex align-items-center gap-2 mb-0">
                                Thickness
                                <input type="range" id="annotationWidth" min="2" max="30" value="4">
                            </label>

                            <button type="button" class="btn btn-sm btn-success" id="saveAnnotations">
                                <i class="bi bi-save"></i> Save
                            </button>

                            <button type="button" class="btn btn-sm btn-danger" id="clearAnnotations">
                                <i class="bi bi-trash"></i> Clear Page
                            </button>

                            <span id="annotationStatus" class="small text-muted"></span>

                        </div>


                <div class="pdf-page-area" id="pdfViewerArea">

                    <div class="text-center text-white py-5" id="pdfLoading">

                        <div class="spinner-border text-light mb-3"></div>

                        <p>Loading PDF document...</p>

                    </div>

                    <<div id="canvasWrapper" style="position:relative; display:none; margin:auto;">

                        <canvas id="pdfCanvas"
                            style="display:block; background:white;">
                        </canvas>

                        <canvas id="annotationCanvas"
                            style="
                                position:absolute;
                                top:0;
                                left:0;
                                cursor:crosshair;
                                touch-action:none;
                            ">
                        </canvas>

                    </div>

                </div>

            </div>

        <?php else: ?>

            <div class="card material-info-card">

                <div class="card-body text-center py-5">

                    <i class="bi bi-file-earmark display-1 text-secondary"></i>

                    <h5 class="mt-3">
                        Preview is not available
                    </h5>

                    <p class="text-muted">
                        This file format cannot be previewed in the browser.
                        Please download the file to view it.
                    </p>

                    <a
                        href="<?= materialViewEscape($fileUrl) ?>"
                        class="btn btn-primary"
                        download
                    >

                        <i class="bi bi-download"></i>
                        Download File

                    </a>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>


<?php if ($isPdf): ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>

<script>
pdfjsLib.GlobalWorkerOptions.workerSrc =
    'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

const pdfUrl = <?= json_encode($fileUrl) ?>;
const materialId = <?= (int)$material['id'] ?>;
const csrfToken = <?= json_encode($csrfToken) ?>;

const canvas = document.getElementById('pdfCanvas');
const context = canvas.getContext('2d');

const annotationCanvas = document.getElementById('annotationCanvas');
const annotationContext = annotationCanvas.getContext('2d');

const canvasWrapper = document.getElementById('canvasWrapper');
const loadingElement = document.getElementById('pdfLoading');

let pdfDocument = null;
let currentPage = 1;
let zoom = 1;
let rendering = false;
let pendingPage = null;

let selectedTool = 'pen';
let drawing = false;
let currentStroke = null;

let savedStrokes = [];
let pendingStrokes = [];

const colorInput = document.getElementById('annotationColor');
const widthInput = document.getElementById('annotationWidth');
const statusElement = document.getElementById('annotationStatus');


// =====================================================
// LOAD PDF
// =====================================================

pdfjsLib.getDocument(pdfUrl).promise.then(function(pdf) {

    pdfDocument = pdf;

    document.getElementById('pageCount').textContent = pdf.numPages;

    loadingElement.style.display = 'none';
    canvasWrapper.style.display = 'block';

    renderPage(1);

}).catch(function(error) {

    console.error(error);

    loadingElement.innerHTML =
        '<p class="text-danger">Unable to load PDF document.</p>';

});


// =====================================================
// RENDER PDF PAGE
// =====================================================

function renderPage(pageNumber) {

    if (!pdfDocument) return;

    if (rendering) {
        pendingPage = pageNumber;
        return;
    }

    rendering = true;

    pdfDocument.getPage(pageNumber).then(function(page) {

        const viewport = page.getViewport({ scale: zoom });

        canvas.width = viewport.width;
        canvas.height = viewport.height;

        annotationCanvas.width = viewport.width;
        annotationCanvas.height = viewport.height;

        canvasWrapper.style.width = viewport.width + 'px';
        canvasWrapper.style.maxWidth = '100%';

        annotationCanvas.style.width = '100%';
        annotationCanvas.style.height = '100%';

        return page.render({
            canvasContext: context,
            viewport: viewport
        }).promise;

    }).then(function() {

        currentPage = pageNumber;

        document.getElementById('pageNumber').textContent = currentPage;
        document.getElementById('zoomLevel').textContent =
            Math.round(zoom * 100) + '%';

        rendering = false;

        loadAnnotations();

        if (pendingPage !== null) {
            const next = pendingPage;
            pendingPage = null;
            renderPage(next);
        }

    }).catch(function(error) {

        rendering = false;
        console.error(error);

    });

}


// =====================================================
// PAGE NAVIGATION
// =====================================================

document.getElementById('previousPage').addEventListener('click', function() {

    if (currentPage > 1) {
        renderPage(currentPage - 1);
    }

});

document.getElementById('nextPage').addEventListener('click', function() {

    if (pdfDocument && currentPage < pdfDocument.numPages) {
        renderPage(currentPage + 1);
    }

});


// =====================================================
// ZOOM
// =====================================================

document.getElementById('zoomIn').addEventListener('click', function() {

    zoom = Math.min(zoom + 0.2, 3);
    renderPage(currentPage);

});

document.getElementById('zoomOut').addEventListener('click', function() {

    zoom = Math.max(zoom - 0.2, 0.5);
    renderPage(currentPage);

});


// =====================================================
// FULLSCREEN
// =====================================================

document.getElementById('fullscreenButton').addEventListener('click', function() {

    const viewer = document.getElementById('pdfViewerArea');

    if (!document.fullscreenElement) {
        viewer.requestFullscreen().catch(console.error);
    } else {
        document.exitFullscreen();
    }

});


// =====================================================
// SELECT ANNOTATION TOOL
// =====================================================

document.querySelectorAll('.annotation-tool').forEach(function(button) {

    button.addEventListener('click', function() {

        selectedTool = this.dataset.tool;

        document.querySelectorAll('.annotation-tool').forEach(function(btn) {
            btn.classList.remove('btn-primary');
            btn.classList.add('btn-outline-secondary');
        });

        this.classList.remove('btn-outline-secondary');
        this.classList.add('btn-primary');

        annotationCanvas.style.cursor =
            selectedTool === 'eraser' ? 'cell' : 'crosshair';

    });

});


// =====================================================
// DRAWING FUNCTIONS
// =====================================================

function getPoint(event) {

    const rect = annotationCanvas.getBoundingClientRect();

    return {
        x: (event.clientX - rect.left) / rect.width,
        y: (event.clientY - rect.top) / rect.height
    };

}

function drawStroke(stroke) {

    if (!stroke || !Array.isArray(stroke.points) || stroke.points.length < 1) {
        return;
    }

    const points = stroke.points;

    const scaleX = annotationCanvas.width;
    const scaleY = annotationCanvas.height;

    annotationContext.save();

    annotationContext.lineCap = 'round';
    annotationContext.lineJoin = 'round';

    annotationContext.lineWidth =
        Number(stroke.stroke_width || 4);

    if (stroke.tool_type === 'eraser') {

        annotationContext.globalCompositeOperation = 'destination-out';

    } else {

        annotationContext.globalCompositeOperation = 'source-over';

        annotationContext.strokeStyle = stroke.color || '#ff0000';

        if (stroke.tool_type === 'highlighter') {
            annotationContext.globalAlpha = 0.30;
            annotationContext.lineWidth =
                Math.max(12, Number(stroke.stroke_width || 4) * 3);
        }

    }

    annotationContext.beginPath();

    annotationContext.moveTo(
        points[0].x * scaleX,
        points[0].y * scaleY
    );

    for (let i = 1; i < points.length; i++) {

        annotationContext.lineTo(
            points[i].x * scaleX,
            points[i].y * scaleY
        );

    }

    if (points.length === 1) {

        annotationContext.lineTo(
            points[0].x * scaleX + 0.1,
            points[0].y * scaleY + 0.1
        );

    }

    annotationContext.stroke();
    annotationContext.restore();

}

function redrawAnnotations() {

    annotationContext.clearRect(
        0,
        0,
        annotationCanvas.width,
        annotationCanvas.height
    );

    savedStrokes.forEach(drawStroke);
    pendingStrokes.forEach(drawStroke);

}


// =====================================================
// DRAW ON CANVAS
// =====================================================

annotationCanvas.addEventListener('pointerdown', function(event) {

    if (!pdfDocument) return;

    event.preventDefault();

    drawing = true;

    annotationCanvas.setPointerCapture(event.pointerId);

    currentStroke = {
        tool_type: selectedTool,
        color: colorInput.value,
        stroke_width: Number(widthInput.value),
        points: [getPoint(event)]
    };

    drawStroke(currentStroke);

});

annotationCanvas.addEventListener('pointermove', function(event) {

    if (!drawing || !currentStroke) return;

    event.preventDefault();

    currentStroke.points.push(getPoint(event));

    redrawAnnotations();

    drawStroke(currentStroke);

});

function finishStroke() {

    if (!drawing || !currentStroke) return;

    drawing = false;

    pendingStrokes.push(currentStroke);

    currentStroke = null;

    redrawAnnotations();

    statusElement.textContent = 'Unsaved changes';

}

annotationCanvas.addEventListener('pointerup', finishStroke);
annotationCanvas.addEventListener('pointercancel', finishStroke);


// =====================================================
// LOAD ANNOTATIONS FOR CURRENT PAGE
// =====================================================

async function loadAnnotations() {

    savedStrokes = [];
    pendingStrokes = [];

    redrawAnnotations();

    statusElement.textContent = 'Loading annotations...';

    try {

        const response = await fetch(
            '../backend/annotation_fetch.php?material_id=' +
            materialId + '&page_number=' + currentPage
        );

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Unable to load annotations.');
        }

        savedStrokes = result.annotations.map(function(item) {

            let content = {};

            try {
                content = JSON.parse(item.content);
            } catch (error) {
                console.error('Invalid annotation data', error);
            }

            return {
                tool_type: item.tool_type,
                color: item.color,
                stroke_width: Number(item.stroke_width),
                points: content.points || []
            };

        });

        redrawAnnotations();

        statusElement.textContent =
            savedStrokes.length + ' annotation(s) loaded';

    } catch (error) {

        console.error(error);
        statusElement.textContent = 'Unable to load annotations';

    }

}


// =====================================================
// SAVE ANNOTATIONS
// =====================================================

document.getElementById('saveAnnotations').addEventListener('click', async function() {

    if (pendingStrokes.length === 0) {

        statusElement.textContent = 'No new annotations to save.';
        return;

    }

    const button = this;

    button.disabled = true;
    statusElement.textContent = 'Saving...';

    try {

        for (const stroke of pendingStrokes) {

            const response = await fetch('../backend/annotation_save.php', {

                method: 'POST',

                headers: {
                    'Content-Type': 'application/json'
                },

                body: JSON.stringify({

                    csrf_token: csrfToken,
                    material_id: materialId,
                    page_number: currentPage,
                    tool_type: stroke.tool_type,
                    color: stroke.color,
                    stroke_width: stroke.stroke_width,
                    content: {
                        points: stroke.points
                    }

                })

            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Save failed.');
            }

        }

        pendingStrokes = [];

        await loadAnnotations();

        statusElement.textContent = 'Annotations saved successfully!';

    } catch (error) {

        console.error(error);

        statusElement.textContent = error.message;

    } finally {

        button.disabled = false;

    }

});


// =====================================================
// CLEAR CURRENT PAGE
// =====================================================

document.getElementById('clearAnnotations').addEventListener('click', async function() {

    if (!confirm('Clear all your annotations on this page?')) {
        return;
    }

    try {

        const response = await fetch('../backend/annotation_delete.php', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify({

                csrf_token: csrfToken,
                material_id: materialId,
                page_number: currentPage

            })

        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || 'Unable to clear annotations.');
        }

        savedStrokes = [];
        pendingStrokes = [];

        redrawAnnotations();

        statusElement.textContent = 'Page annotations cleared.';

    } catch (error) {

        console.error(error);
        statusElement.textContent = error.message;

    }

});


// =====================================================
// KEYBOARD NAVIGATION
// =====================================================

document.addEventListener('keydown', function(event) {

    if (!pdfDocument || event.target.matches('input')) return;

    if (event.key === 'ArrowRight' && currentPage < pdfDocument.numPages) {
        renderPage(currentPage + 1);
    }

    if (event.key === 'ArrowLeft' && currentPage > 1) {
        renderPage(currentPage - 1);
    }

});

</script>

<?php endif; ?>


<?php require_once __DIR__ . '/partials/footer.php'; ?>
