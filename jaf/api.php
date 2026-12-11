<?php
// jaf/api.php — Lightweight JSON Corpus Endpoint on jaf.everythingisnamedfred.com.

declare(strict_types=1);

require_once __DIR__ . '/lib/jaf.php';

header('Content-Type: application/json; charset=utf-8');

$action = strtolower(trim((string)($_GET['action'] ?? 'overview')));
$cacheHdr = $action === 'random' ? 'no-store' : 'public, max-age=300';
header('Cache-Control: ' . $cacheHdr);

$emit = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    exit;
};

switch ($action) {
    case 'overview':
        $emit(200, ['ok' => true, 'data' => jaf_overview()]);

    case 'search':
        $q = trim((string)($_GET['q'] ?? ''));
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(1, min(25, (int)($_GET['per_page'] ?? 10)));
        $matches = jaf_search($q, [
            'volume'    => $_GET['volume'] ?? '',
            'year'      => $_GET['year'] ?? '',
            'author'    => $_GET['author'] ?? '',
            'type'      => $_GET['type'] ?? '',
            'tier'      => $_GET['tier'] ?? '',
            'full_only' => !empty($_GET['full_only']),
        ]);
        $totalItems = count($matches);
        $totalPages = max(1, (int)ceil($totalItems / $perPage));
        $warnings = [];
        if ($page > $totalPages) {
            $page = $totalPages;
            $warnings[] = 'Requested page exceeded total pages and was clamped.';
        }
        $slice = array_slice($matches, ($page - 1) * $perPage, $perPage);
        $results = array_map('jaf_summary_record', $slice);
        $emit(200, [
            'ok'       => true,
            'warnings' => $warnings,
            'data'     => [
                'query'      => $q,
                'pagination' => [
                    'page'        => $page,
                    'per_page'    => $perPage,
                    'total_items' => $totalItems,
                    'total_pages' => $totalPages,
                    'has_next'    => $page < $totalPages,
                    'has_prev'    => $page > 1,
                ],
                'results'    => $results,
            ],
        ]);

    case 'article':
        $doi = trim((string)($_GET['doi'] ?? ''));
        $slug = trim((string)($_GET['slug'] ?? ''));
        $id = trim((string)($_GET['id'] ?? ''));
        $art = null;
        if ($doi !== '') {
            $art = jaf_find_by_doi($doi);
        } elseif ($slug !== '') {
            $art = jaf_find_by_slug($slug);
        } elseif ($id !== '') {
            $art = jaf_find_by_doi($id) ?? jaf_find_by_slug($id);
        } else {
            $emit(400, ['ok' => false, 'error' => 'MISSING_PARAMETER']);
        }
        if (!$art) {
            $emit(404, ['ok' => false, 'error' => 'ARTICLE_NOT_FOUND']);
        }
        $emit(200, ['ok' => true, 'data' => jaf_enrich_record($art)]);

    case 'volume':
        $vol = (int)($_GET['volume'] ?? 0);
        $volData = jaf_get_volume($vol);
        if (!$volData) {
            $emit(404, ['ok' => false, 'error' => 'VOLUME_NOT_FOUND']);
        }
        $emit(200, ['ok' => true, 'data' => $volData]);

    case 'author':
        $author = trim((string)($_GET['author'] ?? ''));
        if ($author === '') {
            $emit(400, ['ok' => false, 'error' => 'MISSING_PARAMETER']);
        }
        $authData = jaf_get_author($author);
        if (!$authData) {
            $emit(404, ['ok' => false, 'error' => 'AUTHOR_NOT_FOUND']);
        }
        $emit(200, ['ok' => true, 'data' => $authData]);

    case 'latest':
        $emit(200, ['ok' => true, 'data' => jaf_latest()]);

    case 'random':
        $fullOnly = !empty($_GET['full_only']);
        $art = jaf_random($fullOnly);
        if (!$art) {
            $emit(404, ['ok' => false, 'error' => 'ARTICLE_NOT_FOUND']);
        }
        $emit(200, ['ok' => true, 'data' => $art]);

    case 'stats':
        $emit(200, ['ok' => true, 'data' => jaf_stats()]);

    default:
        $emit(400, ['ok' => false, 'error' => 'UNKNOWN_ACTION']);
}
