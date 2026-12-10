<?php
// lib/wiki.php — Canonical FredWiki corpus loader, search, and link renderer. Source of truth.

if (!function_exists('e')) {
    function e($s) {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

function wiki_load_articles(string $articlesDir): array {
    static $cache = [];
    if (isset($cache[$articlesDir])) {
        return $cache[$articlesDir];
    }
    $out = [];
    if (!is_dir($articlesDir)) {
        return $out;
    }
    $files = glob(rtrim($articlesDir, '/\\') . '/*.json');
    if (!is_array($files)) {
        return $out;
    }
    sort($files);
    foreach ($files as $file) {
        $raw = @file_get_contents($file);
        if (!is_string($raw) || trim($raw) === '') {
            continue;
        }
        $data = json_decode($raw, true);
        if (is_array($data) && isset($data['article_id'], $data['title'])) {
            $out[$data['article_id']] = $data;
        }
    }
    $cache[$articlesDir] = $out;
    return $out;
}

function wiki_find_article(string $articlesDir, ?string $id = null, ?string $titleOrSlug = null): ?array {
    $articles = wiki_load_articles($articlesDir);
    if (empty($articles)) {
        return null;
    }
    if ($id !== null && trim($id) !== '') {
        $needle = strtolower(trim($id));
        if (isset($articles[$needle])) {
            return $articles[$needle];
        }
        foreach ($articles as $a) {
            if (strtolower($a['article_id']) === $needle) {
                return $a;
            }
        }
    }
    if ($titleOrSlug !== null && trim($titleOrSlug) !== '') {
        $raw = trim($titleOrSlug);
        $needle = strtolower($raw);
        $normSlug = strtolower(str_replace(' ', '_', $raw));
        foreach ($articles as $a) {
            if (
                strtolower($a['title']) === $needle ||
                strtolower($a['slug'] ?? '') === $needle ||
                strtolower($a['slug'] ?? '') === $normSlug ||
                strtolower($a['article_id']) === $needle
            ) {
                return $a;
            }
            foreach ($a['aliases'] ?? [] as $alias) {
                if (strtolower($alias) === $needle) {
                    return $a;
                }
            }
        }
    }
    return null;
}

function wiki_random_article(string $articlesDir): ?array {
    $articles = array_values(wiki_load_articles($articlesDir));
    if (empty($articles)) {
        return null;
    }
    return $articles[random_int(0, count($articles) - 1)];
}

function wiki_search_articles(string $articlesDir, string $query = '', ?string $category = null): array {
    $articles = array_values(wiki_load_articles($articlesDir));
    $q = strtolower(trim($query));
    $cat = $category !== null ? strtolower(trim($category)) : '';

    $scored = [];
    foreach ($articles as $a) {
        if ($cat !== '' && strtolower((string)($a['category'] ?? '')) !== $cat) {
            continue;
        }
        if ($q === '') {
            $scored[] = ['score' => 1.0, 'article' => $a];
            continue;
        }

        $score = 0.0;
        $titleLower = strtolower($a['title']);
        $summaryLower = strtolower($a['summary'] ?? '');

        if ($titleLower === $q) {
            $score += 100.0;
        } elseif (strpos($titleLower, $q) !== false) {
            $score += 50.0;
        }
        foreach ($a['aliases'] ?? [] as $alias) {
            $al = strtolower($alias);
            if ($al === $q) {
                $score += 90.0;
            } elseif (strpos($q, $al) !== false || strpos($al, $q) !== false) {
                $score += 35.0;
            }
        }
        if (strpos($summaryLower, $q) !== false) {
            $score += 20.0;
        }
        foreach ($a['body'] ?? [] as $sec) {
            foreach ($sec['paragraphs'] ?? [] as $p) {
                if (stripos($p, $q) !== false) {
                    $score += 10.0;
                }
            }
        }
        if ($score > 0) {
            $scored[] = ['score' => $score, 'article' => $a];
        }
    }

    usort($scored, fn($x, $y) => $y['score'] <=> $x['score']);
    return array_map(fn($x) => $x['article'], $scored);
}

function wiki_strip_markup(string $text): string {
    return preg_replace_callback('/\[\[([^\]|]+)(?:\|([^\]]+))?\]\]/u', function ($m) {
        return $m[2] ?? $m[1];
    }, $text);
}

function wiki_render_links_html(string $text, array $articles): string {
    $byTitle = [];
    foreach ($articles as $a) {
        $byTitle[strtolower($a['title'])] = $a;
        $byTitle[strtolower($a['article_id'])] = $a;
        if (!empty($a['slug'])) {
            $byTitle[strtolower($a['slug'])] = $a;
        }
    }

    $parts = preg_split('/(\[\[[^\]]+\]\])/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $html = '';
    foreach ($parts as $part) {
        if (preg_match('/^\[\[([^\]|]+)(?:\|([^\]]+))?\]\]$/u', $part, $m)) {
            $targetKey = strtolower(trim($m[1]));
            $label = $m[2] ?? $m[1];
            if (isset($byTitle[$targetKey])) {
                $slug = $byTitle[$targetKey]['slug'] ?? $byTitle[$targetKey]['article_id'];
                $html .= '<a href="/' . e($slug) . '">' . e($label) . '</a>';
            } else {
                $html .= e($label);
            }
        } else {
            $escaped = e($part);
            $escaped = preg_replace(
                '/\[(Citation disputed|Superseded by [^\]]+|Retraction notice|Interpretation contested|Archived pending review)\]/u',
                '<sup class="ed-note">[$1]</sup>',
                $escaped
            );
            $html .= $escaped;
        }
    }
    return $html;
}

function wiki_featured_article(string $articlesDir): ?array {
    $articles = wiki_load_articles($articlesDir);
    foreach ($articles as $a) {
        if (!empty($a['featured'])) {
            return $a;
        }
    }
    return !empty($articles) ? reset($articles) : null;
}

function wiki_recent_articles(string $articlesDir, int $limit = 6): array {
    $articles = array_values(wiki_load_articles($articlesDir));
    usort($articles, fn($a, $b) => strcmp($b['canon_date'] ?? '', $a['canon_date'] ?? ''));
    return array_slice($articles, 0, $limit);
}

function wiki_category_counts(array $articles): array {
    $counts = [];
    foreach ($articles as $a) {
        $cat = strtolower((string)($a['category'] ?? 'uncategorized'));
        $counts[$cat] = ($counts[$cat] ?? 0) + 1;
    }
    ksort($counts);
    return $counts;
}

function wiki_disputed_or_amended(array $articles): array {
    $out = [];
    foreach ($articles as $a) {
        if (!empty($a['disputed_notice']) || !empty($a['amendments'])) {
            $out[] = $a;
        }
    }
    usort($out, fn($a, $b) => strcmp($b['canon_date'] ?? '', $a['canon_date'] ?? ''));
    return $out;
}
