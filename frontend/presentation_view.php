
<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireRole('teacher');

$user = currentUser();

$isAdmin = isAdmin();
$isTeacher = isTeacher();

$pageTitle = 'Presentation Viewer';
$currentPage = 'library';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

function presentationEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ==========================================
// VALIDATE MATERIAL ID
// ==========================================

$materialId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$materialId || $materialId <= 0) {
    http_response_code(400);
    exit('Invalid material ID.');
}

// ==========================================
// FETCH MATERIAL
// ==========================================

$stmt = $pdo->prepare("
    SELECT
        tm.*,
        lc.level_id,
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
    http_response_code(404);
    exit('Teaching material not found.');
}

// ==========================================
// TEACHER ACCESS VALIDATION
// ==========================================

if ($material['status'] !== 'published') {
    http_response_code(403);
    exit('This material is not available.');
}

$hasAccess = false;

if ($material['access_type'] === 'free') {

    $hasAccess = true;

} else {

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
    exit('You do not have access to this material.');
}

// ==========================================
// VALIDATE FILE
// ==========================================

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

if ($fileExtension !== 'pdf') {
    http_response_code(415);
    exit('Only PDF presentations are supported.');
}

$fileUrl = '../' . $fileRelativePath;

// ==========================================
// FILE INFORMATION
// ==========================================

$fileSize = (int)($material['file_size'] ?? 0);

if ($fileSize >= 1048576) {
    $formattedSize = number_format($fileSize / 1048576, 2) . ' MB';
} else {
    $formattedSize = number_format($fileSize / 1024, 2) . ' KB';
}

include __DIR__ . '/partials/header.php';
include __DIR__ . '/partials/sidebar.php';

?>

<style>

/* ==========================================
   PRESENTATION VIEWER THEME
========================================== */

.presentation-container {
    padding: 24px;
    background: #f5f8ff;
    min-height: 100vh;
}

.presentation-header {
    background: white;
    border: 1px solid #e5edff;
    border-radius: 13px;
    padding: 20px;
    margin-bottom: 20px;
    box-shadow: 0 3px 12px rgba(30,58,138,.05);
}

.presentation-header h4 {
    color: #1e3a8a;
    font-weight: 700;
}

.presentation-meta {
    color: #64748b;
    font-size: 13px;
}

.presentation-back {
    border-radius: 8px;
}

/* VIEWER */

.pdf-viewer-card {
    border: 1px solid #e5edff;
    border-radius: 13px;
    overflow: hidden;
    background: white;
    box-shadow: 0 4px 15px rgba(30,58,138,.06);
}

.pdf-toolbar {
    background: #1e3a8a;
    color: white;
    padding: 14px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.pdf-toolbar button {
    min-width: 38px;
}

.pdf-page-status {
    font-size: 13px;
    font-weight: 500;
}

.pdf-page-area {
    background: #e2e8f0;
    min-height: 650px;
    padding: 25px;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    overflow: auto;
}

#canvasWrapper {
    position: relative;
    display: none;
    margin: auto;
    line-height: 0;
    max-width: 100%;
    flex-shrink: 0;
}

#pdfCanvas {
    display: block;
    background: white;
    box-shadow: 0 3px 15px rgba(0,0,0,.2);
}

#annotationCanvas {
    position: absolute;
    top: 0;
    left: 0;
    z-index: 2;
    cursor: crosshair;
    touch-action: none;
}

/* ANNOTATION */

.annotation-toolbar {
    padding: 14px 18px;
    background: white;
    border-bottom: 1px solid #e5edff;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.annotation-toolbar strong {
    color: #1e3a8a;
}

.annotation-toolbar input[type="range"] {
    width: 90px;
}

.annotation-toolbar input[type="color"] {
    width: 35px;
    height: 30px;
    border: none;
    cursor: pointer;
}

.annotation-status {
    font-size: 12px;
    color: #64748b;
}

.loading-area {
    color: #1e3a8a;
    padding: 100px 20px;
    text-align: center;
    width: 100%;
}

@media(max-width:768px) {

    .presentation-container {
        padding: 12px;
    }

    .pdf-page-area {
        min-height: 450px;
        padding: 10px;
        justify-content: flex-start;
    }

    .annotation-toolbar {
        gap: 8px;
    }

}

</style>


<div class="main-wrapper">

<main class="page-content presentation-container">

    <!-- HEADER -->

    <div class="presentation-header">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>

                <h4 class="mb-2">
                    <i class="bi bi-easel2 me-2"></i>
                    <?= presentationEscape($material['title']) ?>
                </h4>

                <div class="presentation-meta">

                    <span class="me-3">
                        <i class="bi bi-book me-1"></i>
                        <?= presentationEscape($material['level_name']) ?>
                    </span>

                    <span class="me-3">
                        <i class="bi bi-folder me-1"></i>
                        <?= presentationEscape($material['category_name']) ?>
                    </span>

                    <span>
                        <i class="bi bi-file-pdf me-1"></i>
                        <?= presentationEscape($formattedSize) ?>
                    </span>

                </div>

            </div>

            <a href="library.php" class="btn btn-outline-primary presentation-back">

                <i class="bi bi-arrow-left me-1"></i>
                Back to Library

            </a>

        </div>

    </div>


    <!-- PDF VIEWER -->

    <div class="pdf-viewer-card">

        <!-- PDF NAVIGATION -->

        <div class="pdf-toolbar">

            <div class="d-flex align-items-center gap-2 flex-wrap">

                <button
                    type="button"
                    class="btn btn-sm btn-outline-light"
                    id="previousPage"
                    title="Previous Page"
                >
                    <i class="bi bi-chevron-left"></i>
                </button>

                <span class="pdf-page-status">
                    Page
                    <span id="pageNumber">1</span>
                    /
                    <span id="pageCount">...</span>
                </span>

                <button
                    type="button"
                    class="btn btn-sm btn-outline-light"
                    id="nextPage"
                    title="Next Page"
                >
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

                <a
                    href="<?= presentationEscape($fileUrl) ?>"
                    download
                    class="btn btn-sm btn-light text-primary"
                >
                    <i class="bi bi-download"></i>
                </a>

            </div>

        </div>


        <!-- ANNOTATION TOOLBAR -->

        <div class="annotation-toolbar">

            <strong>
                <i class="bi bi-pencil-square me-1"></i>
                Annotation:
            </strong>

            <button
                type="button"
                class="btn btn-sm btn-primary annotation-tool"
                data-tool="pen"
            >
                <i class="bi bi-pencil"></i>
                Pen
            </button>

            <button
                type="button"
                class="btn btn-sm btn-outline-warning annotation-tool"
                data-tool="highlighter"
            >
                <i class="bi bi-highlighter"></i>
                Highlighter
            </button>

            <button
                type="button"
                class="btn btn-sm btn-outline-secondary annotation-tool"
                data-tool="eraser"
            >
                <i class="bi bi-eraser"></i>
                Eraser
            </button>

            <label class="d-flex align-items-center gap-2 mb-0 small">
                Color
                <input type="color" id="annotationColor" value="#ff0000">
            </label>

            <label class="d-flex align-items-center gap-2 mb-0 small">
                Thickness
                <input
                    type="range"
                    id="annotationWidth"
                    min="2"
                    max="30"
                    value="4"
                >
            </label>

            <button
                type="button"
                class="btn btn-sm btn-success"
                id="saveAnnotations"
            >
                <i class="bi bi-save me-1"></i>
                Save
            </button>

            <button
                type="button"
                class="btn btn-sm btn-danger"
                id="clearAnnotations"
            >
                <i class="bi bi-trash me-1"></i>
                Clear Page
            </button>

            <span id="annotationStatus" class="annotation-status"></span>

        </div>


        <!-- PDF CANVAS -->

        <div class="pdf-page-area" id="pdfViewerArea">

            <div class="loading-area" id="pdfLoading">

                <div class="spinner-border text-primary mb-3"></div>

                <h6>Loading presentation...</h6>

                <p class="text-muted small">
                    Please wait while the document is loading.
                </p>

            </div>


            <div id="canvasWrapper">

                <canvas id="pdfCanvas"></canvas>

                <canvas id="annotationCanvas"></canvas>

            </div>

        </div>

    </div>

</main>

</div>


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

const colorInput = document.getElementById('annotationColor');
const widthInput = document.getElementById('annotationWidth');
const statusElement = document.getElementById('annotationStatus');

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

let renderTask = null;


// ==========================================
// LOAD PDF
// ==========================================

pdfjsLib.getDocument(pdfUrl).promise.then(function(pdf) {

    pdfDocument = pdf;

    document.getElementById('pageCount').textContent = pdf.numPages;

    loadingElement.style.display = 'none';
    canvasWrapper.style.display = 'block';

    renderPage(1);

}).catch(function(error) {

    console.error(error);

    loadingElement.innerHTML =
        '<h5 class="text-danger">Unable to load PDF.</h5>' +
        '<p>Please check the uploaded document.</p>';

});


// ==========================================
// RENDER PAGE
// ==========================================

async function renderPage(pageNumber) {

    if (!pdfDocument) return;

    pageNumber = Math.max(1, Math.min(pageNumber, pdfDocument.numPages));

    if (rendering) {
        pendingPage = pageNumber;

        if (renderTask) {
            try {
                renderTask.cancel();
            } catch (error) {}
        }

        return;
    }

    rendering = true;

    try {

        const page = await pdfDocument.getPage(pageNumber);

        const baseViewport = page.getViewport({ scale: 1 });

        const availableWidth = Math.max(
            250,
            document.getElementById('pdfViewerArea').clientWidth - 50
        );

        const scale = Math.min(
            zoom,
            availableWidth / baseViewport.width
        );

        const viewport = page.getViewport({ scale: scale });

        canvas.width = Math.floor(viewport.width);
        canvas.height = Math.floor(viewport.height);

        annotationCanvas.width = canvas.width;
        annotationCanvas.height = canvas.height;

        canvas.style.width = canvas.width + 'px';
        canvas.style.height = canvas.height + 'px';

        annotationCanvas.style.width = canvas.width + 'px';
        annotationCanvas.style.height = canvas.height + 'px';

        canvasWrapper.style.width = canvas.width + 'px';
        canvasWrapper.style.height = canvas.height + 'px';

        renderTask = page.render({
            canvasContext: context,
            viewport: viewport
        });

        await renderTask.promise;

        currentPage = pageNumber;

        document.getElementById('pageNumber').textContent = currentPage;

        document.getElementById('zoomLevel').textContent =
            Math.round(zoom * 100) + '%';

        await loadAnnotations();

    } catch (error) {

        if (error.name !== 'RenderingCancelledException') {
            console.error(error);
        }

    } finally {

        rendering = false;
        renderTask = null;

        if (pendingPage !== null) {

            const nextPage = pendingPage;
            pendingPage = null;

            renderPage(nextPage);

        }

    }

}


// ==========================================
// PAGE NAVIGATION
// ==========================================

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


// ==========================================
// ZOOM
// ==========================================

document.getElementById('zoomIn').addEventListener('click', function() {

    zoom = Math.min(zoom + 0.2, 3);

    renderPage(currentPage);

});

document.getElementById('zoomOut').addEventListener('click', function() {

    zoom = Math.max(zoom - 0.2, 0.5);

    renderPage(currentPage);

});


// ==========================================
// FULLSCREEN
// ==========================================

document.getElementById('fullscreenButton').addEventListener('click', function() {

    const viewer = document.getElementById('pdfViewerArea');

    if (!document.fullscreenElement) {

        viewer.requestFullscreen().catch(console.error);

    } else {

        document.exitFullscreen();

    }

});


// ==========================================
// SELECT TOOL
// ==========================================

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


// ==========================================
// GET POINTER POSITION
// ==========================================

function getPoint(event) {

    const rect = annotationCanvas.getBoundingClientRect();

    return {

        x: (event.clientX - rect.left) / rect.width,
        y: (event.clientY - rect.top) / rect.height

    };

}


// ==========================================
// DRAW STROKE
// ==========================================

function drawStroke(stroke) {

    if (!stroke || !Array.isArray(stroke.points) || !stroke.points.length) {
        return;
    }

    const points = stroke.points;

    const width = annotationCanvas.width;
    const height = annotationCanvas.height;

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
        points[0].x * width,
        points[0].y * height
    );

    for (let i = 1; i < points.length; i++) {

        annotationContext.lineTo(
            points[i].x * width,
            points[i].y * height
        );

    }

    if (points.length === 1) {

        annotationContext.lineTo(
            points[0].x * width + 0.1,
            points[0].y * height + 0.1
        );

    }

    annotationContext.stroke();

    annotationContext.restore();

}


// ==========================================
// REDRAW ANNOTATIONS
// ==========================================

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


// ==========================================
// DRAWING EVENTS
// ==========================================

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


// ==========================================
// LOAD ANNOTATIONS
// ==========================================

async function loadAnnotations() {

    savedStrokes = [];
    pendingStrokes = [];

    redrawAnnotations();

    statusElement.textContent = 'Loading annotations...';

    try {

        const response = await fetch(
            '../backend/annotation_fetch.php?material_id=' +
            materialId +
            '&page_number=' +
            currentPage
        );

        const result = await response.json();

        if (!response.ok || !result.success) {

            throw new Error(
                result.message || 'Unable to load annotations.'
            );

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


// ==========================================
// SAVE ANNOTATIONS
// ==========================================

document.getElementById('saveAnnotations').addEventListener('click', async function() {

    if (pendingStrokes.length === 0) {

        statusElement.textContent = 'No new annotations to save.';

        return;

    }

    const button = this;

    button.disabled = true;

    statusElement.textContent = 'Saving annotations...';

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

                throw new Error(
                    result.message || 'Unable to save annotation.'
                );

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


// ==========================================
// CLEAR CURRENT PAGE
// ==========================================

document.getElementById('clearAnnotations').addEventListener('click', async function() {

    if (!confirm('Clear all your annotations on this page?')) {
        return;
    }

    const button = this;

    button.disabled = true;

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

            throw new Error(
                result.message || 'Unable to clear annotations.'
            );

        }

        savedStrokes = [];
        pendingStrokes = [];

        redrawAnnotations();

        statusElement.textContent = 'Page annotations cleared.';

    } catch (error) {

        console.error(error);

        statusElement.textContent = error.message;

    } finally {

        button.disabled = false;

    }

});


// ==========================================
// KEYBOARD NAVIGATION
// ==========================================

document.addEventListener('keydown', function(event) {

    if (!pdfDocument) return;

    if (
        event.target.matches('input, textarea, select') ||
        event.target.isContentEditable
    ) {
        return;
    }

    if (
        event.key === 'ArrowRight' &&
        currentPage < pdfDocument.numPages
    ) {
        renderPage(currentPage + 1);
    }

    if (
        event.key === 'ArrowLeft' &&
        currentPage > 1
    ) {
        renderPage(currentPage - 1);
    }

});


// ==========================================
// RESIZE VIEWER
// ==========================================

let resizeTimeout;

window.addEventListener('resize', function() {

    clearTimeout(resizeTimeout);

    resizeTimeout = setTimeout(function() {

        if (pdfDocument) {
            renderPage(currentPage);
        }

    }, 250);

});

</script>

<?php include __DIR__ . '/partials/footer.php'; ?>
