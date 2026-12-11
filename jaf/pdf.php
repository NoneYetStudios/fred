<?php
// jaf/pdf.php — Streams dynamically rendered PDF 1.4 documents for any article or facsimile.

declare(strict_types=1);

require_once __DIR__ . '/lib/pdf.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$article = jaf_find_by_slug($slug);

if (!$article) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "404 Not Found: No Journal of Applied Fredology record matches '{$slug}'.\n";
    exit;
}

$facsimile = (($_GET['mode'] ?? '') === 'facsimile') && jaf_has_facsimile($article);
$pdfBytes = jaf_render_pdf($article, $facsimile);

$filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string)$article['slug']) . ($facsimile ? '_facsimile' : '') . '.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Content-Length: ' . strlen($pdfBytes));
echo $pdfBytes;
