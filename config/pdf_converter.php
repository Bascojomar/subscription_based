
<?php

define('PDFTOPPM_PATH', 'C:\\poppler\\Library\\bin\\pdftoppm.exe');

function convertPdfToImages($pdfPath, $outputDirectory)
{
    if (!file_exists(PDFTOPPM_PATH)) {
        throw new RuntimeException('Poppler executable not found.');
    }

    if (!file_exists($pdfPath)) {
        throw new RuntimeException('PDF file not found.');
    }

    if (!is_dir($outputDirectory)) {
        mkdir($outputDirectory, 0775, true);
    }

    $prefix = rtrim($outputDirectory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'page';

    $command = escapeshellarg(PDFTOPPM_PATH)
             . ' -jpeg -r 120 '
             . escapeshellarg($pdfPath)
             . ' '
             . escapeshellarg($prefix)
             . ' 2>&1';

    exec($command, $output, $resultCode);

    if ($resultCode !== 0) {
        throw new RuntimeException(
            'PDF conversion failed: ' . implode("\n", $output)
        );
    }

    $images = glob($prefix . '-*.jpg');

    if (empty($images)) {
        throw new RuntimeException('No page images generated.');
    }

    return count($images);
}
