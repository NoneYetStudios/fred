<?php
// jaf/lib/jaf.php — Core corpus loader, search, DOI resolver, and citation formatters.

declare(strict_types=1);

if (!function_exists('e')) {
    function e($s): string {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

function jaf_data_dir(): string {
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
}

function jaf_load_json(string $path): array {
    if (!is_file($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function jaf_journal(): array {
    static $journal = null;
    if ($journal === null) {
        $journal = jaf_load_json(jaf_data_dir() . '/journal.json');
    }
    return $journal;
}

function jaf_editorial_board(): array {
    static $board = null;
    if ($board === null) {
        $board = jaf_load_json(jaf_data_dir() . '/editorial_board.json');
    }
    return $board;
}

function jaf_corrections(): array {
    static $corr = null;
    if ($corr === null) {
        $corr = jaf_load_json(jaf_data_dir() . '/corrections.json');
    }
    return $corr;
}

function jaf_editorial_history(): array {
    static $hist = null;
    if ($hist === null) {
        $hist = jaf_load_json(jaf_data_dir() . '/editorial_history.json');
    }
    return $hist;
}

function jaf_debates(): array {
    static $debates = null;
    if ($debates === null) {
        $debates = jaf_load_json(jaf_data_dir() . '/debates.json');
    }
    return $debates;
}

function jaf_conferences(): array {
    static $confs = null;
    if ($confs === null) {
        $confs = jaf_load_json(jaf_data_dir() . '/conferences.json');
    }
    return $confs;
}

function jaf_issue_sort_weight(string $issue): int {
    return $issue === 'S' ? 5 : (int)$issue;
}

function jaf_tier_label(int $tier): string {
    return match ($tier) {
        1 => 'Full Paper',
        2 => 'Extended Abstract',
        default => 'Archival Record',
    };
}

function jaf_tier_badge_class(int $tier): string {
    return match ($tier) {
        1 => 'badge-tier-1',
        2 => 'badge-tier-2',
        default => 'badge-tier-3',
    };
}

function jaf_resolve_tier(array $item): int {
    $t = (int)($item['publication_tier'] ?? 0);
    if ($t >= 1 && $t <= 3) {
        return $t;
    }
    if (!empty($item['sections']) || !empty($item['is_full'])) {
        return 1;
    }
    if (!empty($item['extended_abstract']) || !empty($item['has_extended_abstract'])) {
        return 2;
    }
    return 3;
}

function jaf_load_extended_abstracts(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = jaf_load_json(jaf_data_dir() . '/extended_abstracts.json');
    }
    return $cache;
}

function jaf_load_full_article(string $slug, ?string $fileHint = null): ?array {
    $baseDir = jaf_data_dir() . '/articles';
    if ($fileHint !== null && $fileHint !== '') {
        $candidate = $baseDir . '/' . basename($fileHint);
        if (is_file($candidate)) {
            $data = jaf_load_json($candidate);
            if (!empty($data)) {
                return $data;
            }
        }
    }
    $direct = $baseDir . '/' . basename($slug) . '.json';
    if (is_file($direct)) {
        $data = jaf_load_json($direct);
        if (!empty($data)) {
            return $data;
        }
    }
    $files = glob($baseDir . '/*.json');
    if (is_array($files)) {
        foreach ($files as $f) {
            $data = jaf_load_json($f);
            if (!empty($data['slug']) && strcasecmp((string)$data['slug'], $slug) === 0) {
                return $data;
            }
        }
    }
    return null;
}

function jaf_hydrate_article(array $item): array {
    $tier = jaf_resolve_tier($item);
    $item['publication_tier'] = $tier;
    $item['tier_label'] = jaf_tier_label($tier);
    $item['is_full'] = ($tier === 1);

    if ($tier === 1 && empty($item['sections'])) {
        $full = jaf_load_full_article((string)($item['slug'] ?? ''), isset($item['article_file']) ? (string)$item['article_file'] : null);
        if ($full) {
            $citedBy = $item['cited_by'] ?? null;
            $item = array_merge($item, $full);
            $item['publication_tier'] = 1;
            $item['tier_label'] = 'Full Paper';
            $item['is_full'] = true;
            if ($citedBy !== null && empty($item['cited_by'])) {
                $item['cited_by'] = $citedBy;
            }
        }
    } elseif ($tier === 2 && empty($item['extended_abstract'])) {
        $extMap = jaf_load_extended_abstracts();
        $doi = (string)($item['doi'] ?? '');
        if ($doi !== '' && isset($extMap[$doi]) && is_array($extMap[$doi])) {
            $ext = $extMap[$doi];
            $item['extended_abstract'] = $ext;
            if (empty($item['references']) && !empty($ext['references'])) {
                $item['references'] = $ext['references'];
            }
        }
    }
    return $item;
}

function jaf_load_corpus(): array {
    static $corpus = null;
    if ($corpus !== null) {
        return $corpus;
    }

    $indexFile = jaf_data_dir() . '/corpus_index.json';
    if (is_file($indexFile)) {
        $indexed = jaf_load_json($indexFile);
        if (!empty($indexed)) {
            foreach ($indexed as &$entry) {
                $tier = jaf_resolve_tier($entry);
                $entry['publication_tier'] = $tier;
                $entry['tier_label'] = jaf_tier_label($tier);
                $entry['is_full'] = ($tier === 1);
            }
            unset($entry);
            $corpus = $indexed;
            return $corpus;
        }
    }

    $items = [];
    $seenSlugs = [];

    $articleFiles = glob(jaf_data_dir() . '/articles/*.json');
    if (is_array($articleFiles)) {
        sort($articleFiles);
        foreach ($articleFiles as $file) {
            $item = jaf_load_json($file);
            if (!empty($item['slug'])) {
                $item['is_full'] = true;
                $item['publication_tier'] = 1;
                $item['tier_label'] = 'Full Paper';
                $item['article_file'] = basename($file);
                $items[] = $item;
                $seenSlugs[$item['slug']] = true;
            }
        }
    }

    $archive = jaf_load_json(jaf_data_dir() . '/archive_index.json');
    foreach ($archive as $item) {
        if (!empty($item['slug']) && !isset($seenSlugs[$item['slug']])) {
            $tier = jaf_resolve_tier($item);
            $item['publication_tier'] = $tier;
            $item['tier_label'] = jaf_tier_label($tier);
            $item['is_full'] = ($tier === 1);
            $items[] = $item;
            $seenSlugs[$item['slug']] = true;
        }
    }

    usort($items, static function (array $a, array $b): int {
        $cmp = ((int)($b['year'] ?? 0)) <=> ((int)($a['year'] ?? 0));
        if ($cmp !== 0) return $cmp;
        $cmp = jaf_issue_sort_weight((string)($b['issue'] ?? '0')) <=> jaf_issue_sort_weight((string)($a['issue'] ?? '0'));
        if ($cmp !== 0) return $cmp;
        return ((int)($a['start_page'] ?? 0)) <=> ((int)($b['start_page'] ?? 0));
    });

    $corpus = $items;
    return $corpus;
}

function jaf_find_by_slug(string $slug): ?array {
    $needle = trim($slug);
    if ($needle === '') {
        return null;
    }
    foreach (jaf_load_corpus() as $item) {
        if (strcasecmp((string)($item['slug'] ?? ''), $needle) === 0) {
            return jaf_hydrate_article($item);
        }
    }
    return null;
}

function jaf_find_by_doi(string $doi): ?array {
    $needle = strtolower(trim($doi));
    $needle = preg_replace('#^https?://(dx\.)?doi\.org/#i', '', $needle);
    if ($needle === '') {
        return null;
    }
    foreach (jaf_load_corpus() as $item) {
        if (strtolower((string)($item['doi'] ?? '')) === $needle) {
            return jaf_hydrate_article($item);
        }
    }
    return null;
}

function jaf_get_issue(int $volume, string $issue): array {
    $out = [];
    $normIssue = strtoupper(trim($issue));
    foreach (jaf_load_corpus() as $item) {
        if ((int)($item['volume'] ?? 0) === $volume && strtoupper((string)($item['issue'] ?? '')) === $normIssue) {
            $out[] = $item;
        }
    }
    usort($out, static fn($a, $b) => ((int)($a['start_page'] ?? 0)) <=> ((int)($b['start_page'] ?? 0)));
    return $out;
}

function jaf_list_volumes(): array {
    $volIndexFile = jaf_data_dir() . '/volumes_index.json';
    if (is_file($volIndexFile)) {
        $cached = jaf_load_json($volIndexFile);
        if (!empty($cached)) {
            $out = [];
            foreach ($cached as $v) {
                $out[(int)$v['volume']] = $v;
            }
            krsort($out);
            return $out;
        }
    }

    $vols = [];
    foreach (jaf_load_corpus() as $item) {
        $vol = (int)($item['volume'] ?? 0);
        $yr = (int)($item['year'] ?? 0);
        $iss = (string)($item['issue'] ?? '');
        $tier = jaf_resolve_tier($item);
        if (!isset($vols[$vol])) {
            $vols[$vol] = [
                'volume' => $vol,
                'year' => $yr,
                'decade' => (int)(floor($yr / 10) * 10),
                'issues' => [],
                'article_count' => 0,
                'full_count' => 0,
                'tier_counts' => ['1' => 0, '2' => 0, '3' => 0],
            ];
        }
        $vols[$vol]['article_count']++;
        $vols[$vol]['tier_counts'][(string)$tier] = ($vols[$vol]['tier_counts'][(string)$tier] ?? 0) + 1;
        if ($tier === 1) {
            $vols[$vol]['full_count']++;
        }
        if (!isset($vols[$vol]['issues'][$iss])) {
            $vols[$vol]['issues'][$iss] = [
                'issue' => $iss,
                'month' => (string)($item['month'] ?? ''),
                'count' => 0,
            ];
        }
        $vols[$vol]['issues'][$iss]['count']++;
    }
    krsort($vols);
    foreach ($vols as &$v) {
        uksort($v['issues'], static fn($a, $b) => jaf_issue_sort_weight((string)$a) <=> jaf_issue_sort_weight((string)$b));
    }
    return $vols;
}

function jaf_search(string $query = '', array $filters = []): array {
    $q = strtolower(trim($query));
    $volFilter = isset($filters['volume']) && $filters['volume'] !== '' ? (int)$filters['volume'] : null;
    $yearFilter = isset($filters['year']) && $filters['year'] !== '' ? (int)$filters['year'] : null;
    $authorFilter = isset($filters['author']) ? strtolower(trim((string)$filters['author'])) : '';
    $decadeFilter = isset($filters['decade']) && $filters['decade'] !== '' ? (int)$filters['decade'] : null;
    $typeFilter = isset($filters['type']) && $filters['type'] !== '' ? strtolower(trim((string)$filters['type'])) : '';
    $tierFilter = isset($filters['tier']) && $filters['tier'] !== '' ? (int)$filters['tier'] : null;
    $fullOnly = !empty($filters['full_only']);

    // Tokenize multi-word query, stripping punctuation and question stopwords
    $stopwords = ['what' => true, 'who' => true, 'where' => true, 'when' => true, 'why' => true, 'how' => true, 'is' => true, 'are' => true, 'was' => true, 'were' => true, 'the' => true, 'and' => true, 'for' => true, 'of' => true, 'in' => true, 'on' => true, 'to' => true, 'about' => true, 'does' => true, 'did' => true, 'do' => true, 'an' => true, 'or' => true, 'by' => true, 'at' => true, 'from' => true, 'with' => true, 'tell' => true, 'me' => true, 'explain' => true, 'define' => true];
    $rawTokens = [];
    foreach (preg_split('/[\s,;]+/', $q) ?: [] as $part) {
        $cleaned = trim($part, " \t\n\r\0\x0B?!.,\"'():;[]");
        if (strlen($cleaned) >= 2) {
            $rawTokens[] = $cleaned;
        }
    }
    $filteredTokens = array_values(array_filter($rawTokens, static fn($t) => !isset($stopwords[$t])));
    $tokens = !empty($filteredTokens) ? $filteredTokens : $rawTokens;
    $qClean = implode(' ', $tokens);

    $scored = [];
    foreach (jaf_load_corpus() as $item) {
        $itemTier = jaf_resolve_tier($item);
        if ($tierFilter !== null && $itemTier !== $tierFilter) {
            continue;
        }
        if ($fullOnly && $itemTier !== 1) {
            continue;
        }
        if ($volFilter !== null && (int)($item['volume'] ?? 0) !== $volFilter) {
            continue;
        }
        if ($yearFilter !== null && (int)($item['year'] ?? 0) !== $yearFilter) {
            continue;
        }
        if ($decadeFilter !== null) {
            $itemDecade = (int)(floor((int)($item['year'] ?? 0) / 10) * 10);
            if ($itemDecade !== $decadeFilter) {
                continue;
            }
        }
        if ($typeFilter !== '' && strtolower((string)($item['type'] ?? '')) !== $typeFilter) {
            continue;
        }
        if ($authorFilter !== '') {
            $authMatch = false;
            foreach ($item['authors'] ?? [] as $au) {
                if (strpos(strtolower((string)($au['name'] ?? '')), $authorFilter) !== false) {
                    $authMatch = true;
                    break;
                }
            }
            if (!$authMatch) {
                continue;
            }
        }
        if ($q === '') {
            $scored[] = ['score' => 1.0, 'item' => $item];
            continue;
        }

        $score = 0.0;
        $title = strtolower((string)($item['title'] ?? ''));
        $doi = strtolower((string)($item['doi'] ?? ''));
        $abstract = strtolower((string)($item['abstract'] ?? ''));
        $volStr = 'vol. ' . ($item['volume'] ?? '') . ' ' . ($item['year'] ?? '');

        if ($doi === $q || strpos($doi, $q) !== false) {
            $score += 180.0;
        }
        if ($title === $q) {
            $score += 130.0;
        } elseif (strpos($title, $q) !== false) {
            $score += 75.0;
        } elseif ($qClean !== '' && $qClean !== $q && strpos($title, $qClean) !== false) {
            $score += 40.0;
        }

        $authText = '';
        foreach ($item['authors'] ?? [] as $au) {
            $an = strtolower((string)($au['name'] ?? ''));
            $af = strtolower((string)($au['affiliation'] ?? ''));
            $authText .= ' ' . $an . ' ' . $af;
            if (strpos($an, $q) !== false) {
                $score += 60.0;
            }
            if (strpos($af, $q) !== false) {
                $score += 35.0;
            }
        }

        $kwText = '';
        foreach ($item['keywords'] ?? [] as $kw) {
            $kwl = strtolower((string)$kw);
            $kwText .= ' ' . $kwl;
            if ($kwl === $q || ($qClean !== '' && $qClean !== $q && $kwl === $qClean)) {
                $score += 55.0;
            } elseif (strpos($kwl, $q) !== false) {
                $score += 35.0;
            }
        }

        if (strpos($abstract, $q) !== false) {
            $score += 25.0;
        }
        if (strpos($volStr, $q) !== false) {
            $score += 20.0;
        }

        $secText = '';
        foreach ($item['sections'] ?? [] as $sec) {
            $secText .= ' ' . strtolower((string)($sec['heading'] ?? '') . ' ' . implode(' ', $sec['paragraphs'] ?? []));
        }
        if ($secText !== '' && strpos($secText, $q) !== false) {
            $score += 15.0;
        }

        if (!empty($tokens)) {
            $haystack = $doi . ' ' . $title . ' ' . $authText . ' ' . $kwText . ' ' . $abstract . ' ' . $secText . ' ' . $volStr;
            $hits = 0;
            foreach ($tokens as $tok) {
                if (strpos($haystack, $tok) !== false) {
                    $hits++;
                    if (strpos($title, $tok) !== false) $score += 14.0;
                    if (strpos($kwText, $tok) !== false) $score += 10.0;
                    if (strpos($authText, $tok) !== false) $score += 12.0;
                    if (strpos($abstract, $tok) !== false) $score += 5.0;
                }
            }
            if ($hits === count($tokens) && count($tokens) > 1) {
                $score += 30.0;
            }
        }

        if ($score > 0.0) {
            if (!empty($item['is_full'])) {
                $score += 8.0;
            }
            $scored[] = ['score' => $score, 'item' => $item];
        }
    }

    if ($q !== '') {
        usort($scored, static function ($a, $b) {
            $cmp = $b['score'] <=> $a['score'];
            return $cmp !== 0 ? $cmp : ((int)$b['item']['year'] <=> (int)$a['item']['year']);
        });
    }

    return array_map(static fn($r) => $r['item'], $scored);
}

function jaf_issue_label(int $vol, string $issue, ?int $year = null, ?string $month = null): string {
    $issText = $issue === 'S' ? 'Biennial Errata Supplement' : "No. {$issue}";
    $datePart = '';
    if ($year !== null) {
        $datePart = $month ? " ({$month} {$year})" : " ({$year})";
    }
    return "Vol. {$vol}, {$issText}{$datePart}";
}

function jaf_format_authors(array $authors): string {
    $names = array_map(static fn($a) => (string)($a['name'] ?? ''), $authors);
    return implode('; ', array_filter($names));
}

function jaf_format_apa(array $a): string {
    $names = array_map(static fn($au) => (string)($au['name'] ?? ''), $a['authors'] ?? []);
    $authStr = count($names) > 1
        ? implode(', ', array_slice($names, 0, -1)) . ', & ' . end($names)
        : ($names[0] ?? 'Editorial Board');
    $issueParen = $a['issue'] === 'S' ? '(Suppl.)' : '(' . $a['issue'] . ')';
    return "{$authStr} ({$a['year']}). {$a['title']}. Journal of Applied Fredology, {$a['volume']}{$issueParen}, {$a['pages']}. https://doi.org/{$a['doi']}";
}

function jaf_format_chicago(array $a): string {
    $names = array_map(static fn($au) => (string)($au['name'] ?? ''), $a['authors'] ?? []);
    $authStr = implode(', and ', $names);
    $issuePart = $a['issue'] === 'S' ? 'Suppl.' : "no. {$a['issue']}";
    return "{$authStr}. \"{$a['title']}.\" Journal of Applied Fredology {$a['volume']}, {$issuePart} ({$a['month']} {$a['year']}): {$a['pages']}. doi:{$a['doi']}.";
}

function jaf_format_bibtex(array $a): string {
    $firstAuthor = $a['authors'][0]['name'] ?? 'jaf';
    $keyToken = preg_replace('/[^a-z0-9]/', '', strtolower($firstAuthor));
    $key = substr($keyToken, 0, 12) . $a['year'] . 'v' . $a['volume'];
    $authStr = implode(' and ', array_map(static fn($au) => (string)($au['name'] ?? ''), $a['authors'] ?? []));
    return "@article{{$key},\n"
        . "  author  = {{$authStr}},\n"
        . "  title   = {{$a['title']}},\n"
        . "  journal = {Journal of Applied Fredology},\n"
        . "  year    = {{$a['year']}},\n"
        . "  volume  = {{$a['volume']}},\n"
        . "  number  = {{$a['issue']}},\n"
        . "  pages   = {{$a['pages']}},\n"
        . "  doi     = {{$a['doi']}}\n"
        . "}";
}

function jaf_format_fredwiki(array $a): string {
    $names = array_map(static fn($au) => (string)($au['name'] ?? ''), $a['authors'] ?? []);
    $authStr = implode(', ', $names);
    return "{$authStr} ({$a['year']}). {$a['title']}. Journal of Applied Fredology, {$a['volume']}({$a['issue']}), {$a['pages']}. [DOI: {$a['doi']}]";
}

function jaf_has_facsimile(array $a): bool {
    return (int)($a['year'] ?? 9999) <= 2004 && !empty($a['archival_facsimile']);
}

function jaf_author_fredwiki_slug(string $name): ?string {
    $map = [
        'prof. fred alvarez' => 'Professor_Fred_Alvarez',
        'fred alvarez' => 'Professor_Fred_Alvarez',
        'prof. fred alvarez (alvarez-fred, m.)' => 'Professor_Fred_Alvarez',
        'dr. frederick fredrickson' => 'Dr._Frederick_Fredrickson',
        'frederick fredrickson' => 'Dr._Frederick_Fredrickson',
        'dr. freda fredericksen' => 'Dr._Freda_Fredericksen',
        'freda fredericksen' => 'Dr._Freda_Fredericksen',
        'archivist fred keller' => 'Archivist_Fred_Keller',
        'fred keller' => 'Archivist_Fred_Keller',
        'fred halloway' => 'Director_Fred_Halloway',
        'director fred halloway' => 'Director_Fred_Halloway',
        'frederick vance-fred' => 'Frederick_Vance-Fred',
        'prof. gary fredson' => 'Professor_Gary_Fredson',
        'gary fredson' => 'Professor_Gary_Fredson',
        'center for computational fred research' => 'Center_for_Computational_Fred_Research',
    ];
    $key = strtolower(trim($name));
    return $map[$key] ?? null;
}

function jaf_article_landmark(string $doi): ?array {
    $hist = jaf_editorial_history();
    foreach ($hist['landmark_papers'] ?? [] as $lp) {
        if (strcasecmp((string)($lp['doi'] ?? ''), $doi) === 0) {
            return $lp;
        }
    }
    return null;
}

function jaf_article_debates(string $doi): array {
    $matches = [];
    foreach (jaf_debates() as $d) {
        foreach ($d['positions'] ?? [] as $pos) {
            foreach ($pos['dois'] ?? [] as $pdoi) {
                if (strcasecmp((string)$pdoi, $doi) === 0) {
                    $matches[] = ['debate' => $d, 'school' => (string)($pos['school'] ?? '')];
                    break 2;
                }
            }
        }
    }
    return $matches;
}

function jaf_article_conferences(string $doi): array {
    $matches = [];
    foreach (jaf_conferences() as $c) {
        foreach ($c['proceedings_dois'] ?? [] as $cdoi) {
            if (strcasecmp((string)$cdoi, $doi) === 0) {
                $matches[] = $c;
                break;
            }
        }
    }
    return $matches;
}

function jaf_related_articles(array $article, int $limit = 4): array {
    $doi = (string)($article['doi'] ?? '');
    $targetKw = array_map('strtolower', array_map('strval', $article['keywords'] ?? []));
    $targetWiki = [];
    foreach ($article['fredwiki_links'] ?? [] as $fw) {
        if (is_array($fw) && !empty($fw['slug'])) {
            $targetWiki[] = strtolower((string)$fw['slug']);
        }
    }
    $scored = [];
    foreach (jaf_load_corpus() as $cand) {
        if (strcasecmp((string)($cand['doi'] ?? ''), $doi) === 0) {
            continue;
        }
        $score = 0.0;
        foreach ($cand['keywords'] ?? [] as $kw) {
            if (in_array(strtolower((string)$kw), $targetKw, true)) {
                $score += 3.0;
            }
        }
        foreach ($cand['fredwiki_links'] ?? [] as $cfw) {
            if (is_array($cfw) && !empty($cfw['slug']) && in_array(strtolower((string)$cfw['slug']), $targetWiki, true)) {
                $score += 4.0;
            }
        }
        if ($score > 0.0) {
            if (!empty($cand['is_full'])) {
                $score += 2.0;
            }
            $scored[] = ['score' => $score, 'item' => $cand];
        }
    }
    usort($scored, static function (array $a, array $b): int {
        $cmp = $b['score'] <=> $a['score'];
        return $cmp !== 0 ? $cmp : ((int)($b['item']['year'] ?? 0) <=> (int)($a['item']['year'] ?? 0));
    });
    return array_map(static fn($x) => $x['item'], array_slice($scored, 0, $limit));
}

function jaf_format_ref_html(string $ref): string {
    $html = e($ref);
    $linked = preg_replace_callback(
        '/(10\.1978\/JAF\.[0-9]+(?:\.[0-9S]+)?(?:\.[0-9]+)?)/i',
        static fn(array $m): string => '<a class="mono" href="/doi/' . e($m[1]) . '">' . e($m[1]) . '</a>',
        $html
    );
    return is_string($linked) ? $linked : $html;
}

function jaf_publication_timezone(): DateTimeZone {
    return new DateTimeZone('UTC');
}

function jaf_effective_status(array $article, ?DateTimeImmutable $now = null): string {
    $raw = strtolower(trim((string)($article['status'] ?? 'published')));
    if ($raw === 'retracted') {
        return 'retracted';
    }
    $pubDate = trim((string)($article['publication_date'] ?? ''));
    if ($pubDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $pubDate)) {
        $tz = jaf_publication_timezone();
        $ref = ($now ?? new DateTimeImmutable('now', $tz))->setTimezone($tz);
        if ($pubDate > $ref->format('Y-m-d')) {
            return 'forthcoming';
        }
    }
    return 'published';
}

function jaf_is_forthcoming(array $article, ?DateTimeImmutable $now = null): bool {
    return jaf_effective_status($article, $now) === 'forthcoming';
}

function jaf_status_label(array $article, ?DateTimeImmutable $now = null): string {
    $st = jaf_effective_status($article, $now);
    if ($st === 'retracted') return 'Retracted';
    if ($st === 'forthcoming') return 'Forthcoming';
    return 'Published';
}

function jaf_enrich_record(array $r): array {
    $tier = jaf_resolve_tier($r);
    $status = jaf_effective_status($r);
    $r['publication_tier'] = $tier;
    $r['tier_label'] = jaf_tier_label($tier);
    $r['is_full'] = ($tier === 1);
    $r['status'] = $status;
    $r['is_forthcoming'] = ($status === 'forthcoming');
    $slug = (string)($r['slug'] ?? '');
    $doi = (string)($r['doi'] ?? '');
    $r['url'] = 'https://jaf.everythingisnamedfred.com/article/' . rawurlencode($slug);
    $r['doi_url'] = 'https://jaf.everythingisnamedfred.com/doi/' . $doi;
    $r['pdf_url'] = 'https://jaf.everythingisnamedfred.com/pdf/' . rawurlencode($slug);
    if (jaf_has_facsimile($r)) {
        $r['facsimile_url'] = 'https://jaf.everythingisnamedfred.com/facsimile/' . rawurlencode($slug);
    }
    $r['citation_apa'] = jaf_format_apa($r);
    return $r;
}

function jaf_summary_record(array $r): array {
    $r = jaf_enrich_record($r);
    return [
        'slug'             => $r['slug'],
        'doi'              => $r['doi'],
        'title'            => $r['title'],
        'authors'          => $r['authors'] ?? [],
        'year'             => (int)$r['year'],
        'month'            => $r['month'] ?? '',
        'publication_date' => $r['publication_date'] ?? '',
        'volume'           => (int)$r['volume'],
        'issue'            => (string)$r['issue'],
        'pages'            => (string)$r['pages'],
        'type'             => (string)($r['type'] ?? ''),
        'status'           => (string)($r['status'] ?? 'published'),
        'is_forthcoming'   => !empty($r['is_forthcoming']),
        'publication_tier' => (int)$r['publication_tier'],
        'tier_label'       => (string)$r['tier_label'],
        'is_full_text'     => !empty($r['is_full']),
        'abstract'         => (string)($r['abstract'] ?? ''),
        'keywords'         => $r['keywords'] ?? [],
        'fredwiki_links'   => $r['fredwiki_links'] ?? [],
        'url'              => $r['url'],
        'doi_url'          => $r['doi_url'],
        'pdf_url'          => $r['pdf_url'],
        'facsimile_url'    => $r['facsimile_url'] ?? null,
        'citation_apa'     => $r['citation_apa'],
    ];
}

function jaf_get_volume(int $volume): ?array {
    if ($volume < 1) {
        return null;
    }
    $items = [];
    $issues = [];
    foreach (jaf_load_corpus() as $r) {
        if ((int)($r['volume'] ?? 0) === $volume) {
            $items[] = jaf_summary_record($r);
            $iss = (string)($r['issue'] ?? '');
            $issues[$iss] = ($issues[$iss] ?? 0) + 1;
        }
    }
    if (empty($items)) {
        return null;
    }
    usort($items, static function (array $a, array $b): int {
        $wa = jaf_issue_sort_weight((string)$a['issue']);
        $wb = jaf_issue_sort_weight((string)$b['issue']);
        if ($wa !== $wb) return $wa <=> $wb;
        return ((int)($a['pages'] ?? 0)) <=> ((int)($b['pages'] ?? 0));
    });
    return [
        'volume'        => $volume,
        'year'          => $volume + 1977,
        'article_count' => count($items),
        'issue_counts'  => $issues,
        'articles'      => $items,
    ];
}

function jaf_get_author(string $authorQuery): ?array {
    $needle = strtolower(trim($authorQuery));
    if ($needle === '') {
        return null;
    }
    $articles = [];
    $affiliations = [];
    $matchedNames = [];
    foreach (jaf_load_corpus() as $r) {
        foreach ($r['authors'] ?? [] as $au) {
            $nm = (string)($au['name'] ?? '');
            if (strpos(strtolower($nm), $needle) !== false) {
                $matchedNames[$nm] = true;
                if (!empty($au['affiliation'])) {
                    $affiliations[$au['affiliation']] = true;
                }
                $articles[] = jaf_summary_record($r);
                break;
            }
        }
    }
    if (empty($articles)) {
        return null;
    }
    return [
        'query'           => $authorQuery,
        'matched_authors' => array_keys($matchedNames),
        'affiliations'    => array_keys($affiliations),
        'article_count'   => count($articles),
        'articles'        => $articles,
    ];
}

function jaf_latest(): array {
    $j = jaf_journal();
    $curVol = (int)($j['current_volume'] ?? 49);
    $curIss = (string)($j['current_issue'] ?? '4');
    $items = [];
    foreach (jaf_load_corpus() as $r) {
        if ((int)$r['volume'] === $curVol && (string)$r['issue'] === $curIss) {
            $items[] = jaf_summary_record($r);
        }
    }
    return [
        'volume'      => $curVol,
        'issue'       => $curIss,
        'issue_label' => $j['current_issue_label'] ?? 'Vol. 49, No. 4 (December 2026)',
        'count'       => count($items),
        'articles'    => $items,
    ];
}

function jaf_random(bool $fullOnly = false): ?array {
    $pool = jaf_load_corpus();
    if ($fullOnly) {
        $pool = array_values(array_filter($pool, static fn($r) => jaf_resolve_tier($r) === 1));
    }
    if (empty($pool)) {
        return null;
    }
    return jaf_enrich_record(jaf_hydrate_article($pool[random_int(0, count($pool) - 1)]));
}

function jaf_stats(): array {
    $corpus = jaf_load_corpus();
    $tier1 = 0;
    $tier2 = 0;
    $tier3 = 0;
    $suppl = 0;
    $retracted = 0;
    $forthcoming = 0;
    $eras = [
        '1978-1985_formative'       => 0,
        '1986-1999_standardization' => 0,
        '2000-2014_computational'   => 0,
        '2015-2026_modern'          => 0,
    ];
    $authorCounts = [];
    $volumes = [];

    foreach ($corpus as $r) {
        $yr = (int)($r['year'] ?? 0);
        $volumes[(int)($r['volume'] ?? 0)] = true;
        $t = jaf_resolve_tier($r);
        if ($t === 1) $tier1++;
        elseif ($t === 2) $tier2++;
        else $tier3++;
        if ((string)($r['issue'] ?? '') === 'S') $suppl++;
        $effStatus = jaf_effective_status($r);
        if ($effStatus === 'retracted') $retracted++;
        elseif ($effStatus === 'forthcoming') $forthcoming++;
        if ($yr <= 1985) $eras['1978-1985_formative']++;
        elseif ($yr <= 1999) $eras['1986-1999_standardization']++;
        elseif ($yr <= 2014) $eras['2000-2014_computational']++;
        else $eras['2015-2026_modern']++;

        foreach ($r['authors'] ?? [] as $au) {
            $nm = (string)($au['name'] ?? '');
            if ($nm !== '') $authorCounts[$nm] = ($authorCounts[$nm] ?? 0) + 1;
        }
    }
    arsort($authorCounts);
    return [
        'journal_title'              => 'Journal of Applied Fredology',
        'founded'                    => 1978,
        'current_volume'             => 49,
        'volumes_published'          => count($volumes),
        'biennial_errata_supplements'=> $suppl,
        'total_articles'             => count($corpus),
        'full_text_flagship'         => $tier1,
        'extended_abstracts'         => $tier2,
        'archive_metadata_records'   => $tier3,
        'tier_distribution'          => [
            'tier_1_full_papers'        => $tier1,
            'tier_2_extended_abstracts' => $tier2,
            'tier_3_archival_records'   => $tier3,
        ],
        'retracted_articles'         => $retracted,
        'forthcoming_articles'       => $forthcoming,
        'publication_timezone'       => jaf_publication_timezone()->getName(),
        'era_distribution'           => $eras,
        'top_contributing_authors'   => array_slice($authorCounts, 0, 12, true),
    ];
}

function jaf_overview(): array {
    $jHist = jaf_editorial_history();
    $jDebates = jaf_debates();
    $jConfs = jaf_conferences();
    return [
        'journal'           => jaf_journal(),
        'stats'             => jaf_stats(),
        'current_issue'     => jaf_latest(),
        'editorial_history' => [
            'editors_in_chief'       => count($jHist['editorial_succession'] ?? []),
            'editorial_reforms'      => count($jHist['editorial_reforms'] ?? []),
            'institutional_partners' => count($jHist['institutional_relationships'] ?? []),
            'landmark_papers'        => count($jHist['landmark_papers'] ?? []),
            'url'                    => 'https://jaf.everythingisnamedfred.com/history',
        ],
        'debates'           => [
            'count' => count($jDebates),
            'url'   => 'https://jaf.everythingisnamedfred.com/debates',
            'items' => array_map(static fn($d) => ['id' => $d['id'], 'title' => $d['title'], 'era' => $d['era'], 'status' => $d['status']], $jDebates),
        ],
        'conferences'       => [
            'count' => count($jConfs),
            'url'   => 'https://jaf.everythingisnamedfred.com/conferences',
            'items' => array_map(static fn($c) => ['id' => $c['id'], 'year' => $c['year'], 'title' => $c['title'], 'location' => $c['location']], $jConfs),
        ],
    ];
}

function jaf_scholars(): array {
    static $scholars = null;
    if ($scholars === null) {
        $scholars = jaf_load_json(jaf_data_dir() . '/scholars.json');
    }
    return $scholars;
}

function jaf_find_scholar(string $slug): ?array {
    $target = strtolower(trim($slug));
    if ($target === '') return null;
    foreach (jaf_scholars() as $s) {
        if (strtolower((string)($s['slug'] ?? '')) === $target) {
            return $s;
        }
    }
    return null;
}

function jaf_scholar_for_author(string $name): ?array {
    $needle = strtolower(trim($name));
    if ($needle === '') return null;
    foreach (jaf_scholars() as $s) {
        if (strtolower((string)($s['name'] ?? '')) === $needle) {
            return $s;
        }
        foreach ($s['aliases'] ?? [] as $al) {
            if (strtolower(trim((string)$al)) === $needle) {
                return $s;
            }
        }
    }
    return null;
}

function jaf_author_link_html(string $name, bool $bold = false): string {
    $s = jaf_scholar_for_author($name);
    $label = $bold ? '<strong>' . e($name) . '</strong>' : e($name);
    if ($s) {
        return '<a href="/scholar/' . e($s['slug']) . '">' . $label . '</a>';
    }
    return '<a href="/search?q=' . e(urlencode($name)) . '">' . $label . '</a>';
}

function jaf_scholar_metrics(array $scholar): array {
    $matchNames = array_map(
        static fn($x) => strtolower(trim((string)$x)),
        array_merge([(string)($scholar['name'] ?? '')], (array)($scholar['aliases'] ?? []))
    );
    $matchSet = array_fill_keys(array_filter($matchNames), true);

    $pubs = [];
    $tierCounts = [1 => 0, 2 => 0, 3 => 0];
    $totalCites = 0;
    $byDecade = ['1970s' => 0, '1980s' => 0, '1990s' => 0, '2000s' => 0, '2010s' => 0, '2020s' => 0];
    $minYear = null;
    $maxYear = null;

    foreach (jaf_load_corpus() as $r) {
        $matched = false;
        foreach ($r['authors'] ?? [] as $au) {
            $nm = strtolower(trim((string)($au['name'] ?? '')));
            if ($nm !== '' && isset($matchSet[$nm])) {
                $matched = true;
                break;
            }
        }
        if (!$matched) continue;
        $pubs[] = $r;
        $t = jaf_resolve_tier($r);
        $tierCounts[$t] = ($tierCounts[$t] ?? 0) + 1;
        $totalCites += count((array)($r['cited_by'] ?? []));
        $yr = (int)($r['year'] ?? 0);
        if ($yr > 0) {
            $minYear = $minYear === null ? $yr : min($minYear, $yr);
            $maxYear = $maxYear === null ? $yr : max($maxYear, $yr);
            $dec = (int)(floor($yr / 10) * 10) . 's';
            if (isset($byDecade[$dec])) {
                $byDecade[$dec]++;
            }
        }
    }

    return [
        'total_papers'    => count($pubs),
        'tier_counts'     => $tierCounts,
        'total_citations' => $totalCites,
        'min_year'        => $minYear,
        'max_year'        => $maxYear,
        'by_decade'       => $byDecade,
        'publications'    => $pubs,
    ];
}

function jaf_discipline_history(): array {
    static $dh = null;
    if ($dh === null) {
        $dh = jaf_load_json(jaf_data_dir() . '/discipline_history.json');
    }
    return $dh;
}

function jaf_most_cited(int $limit = 25): array {
    $pool = array_values(array_filter(
        jaf_load_corpus(),
        static fn($r) => !empty($r['cited_by']) && is_array($r['cited_by'])
    ));
    usort($pool, static function (array $a, array $b): int {
        $ca = count($a['cited_by'] ?? []);
        $cb = count($b['cited_by'] ?? []);
        if ($ca !== $cb) return $cb <=> $ca;
        $ta = jaf_resolve_tier($a);
        $tb = jaf_resolve_tier($b);
        if ($ta !== $tb) return $ta <=> $tb;
        return ((int)($a['year'] ?? 0)) <=> ((int)($b['year'] ?? 0));
    });
    return array_slice($pool, 0, $limit);
}

function jaf_records_by_standing(string $standing, int $limit = 50): array {
    $target = strtolower(trim($standing));
    $matches = [];
    foreach (jaf_load_corpus() as $r) {
        $st = strtolower(trim((string)($r['scholarly_standing'] ?? '')));
        if ($st === $target) {
            $matches[] = $r;
        }
    }
    usort($matches, static function (array $a, array $b): int {
        $ca = count($a['cited_by'] ?? []);
        $cb = count($b['cited_by'] ?? []);
        if ($ca !== $cb) return $cb <=> $ca;
        return ((int)($a['year'] ?? 0)) <=> ((int)($b['year'] ?? 0));
    });
    return array_slice($matches, 0, $limit);
}

function jaf_genealogy(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = jaf_load_json(jaf_data_dir() . '/genealogy.json');
    }
    return $cache;
}

function jaf_scholar_lineages(string $slug): array {
    $matches = [];
    foreach (jaf_genealogy() as $lin) {
        $all = array_merge(
            (array)($lin['intellectual_founders'] ?? []),
            (array)($lin['second_generation'] ?? []),
            (array)($lin['contemporary_successors'] ?? [])
        );
        if (in_array($slug, $all, true)) {
            $matches[] = $lin;
        }
    }
    return $matches;
}

function jaf_institutions(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = jaf_load_json(jaf_data_dir() . '/institutions.json');
    }
    return $cache;
}

function jaf_find_institution(string $slug): ?array {
    $target = strtolower(trim($slug));
    if ($target === '') return null;
    foreach (jaf_institutions() as $inst) {
        if (strtolower((string)($inst['slug'] ?? '')) === $target) {
            return $inst;
        }
    }
    return null;
}

function jaf_honors(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = jaf_load_json(jaf_data_dir() . '/honors.json');
    }
    return $cache;
}

function jaf_scholar_honors(string $slug): array {
    $out = [];
    foreach (jaf_honors() as $h) {
        foreach ($h['recipients'] ?? [] as $r) {
            if (($r['scholar_slug'] ?? '') === $slug) {
                $out[] = [
                    'honor_id'   => $h['id'],
                    'honor_name' => $h['name'],
                    'year'       => (int)($r['year'] ?? 0),
                    'doi'        => (string)($r['doi'] ?? ''),
                    'citation'   => (string)($r['citation_text'] ?? ''),
                ];
            }
        }
    }
    return $out;
}

function jaf_paper_honors(string $doi): array {
    $out = [];
    foreach (jaf_honors() as $h) {
        foreach ($h['recipients'] ?? [] as $r) {
            if (strcasecmp((string)($r['doi'] ?? ''), $doi) === 0) {
                $out[] = [
                    'honor_id'   => $h['id'],
                    'honor_name' => $h['name'],
                    'year'       => (int)($r['year'] ?? 0),
                    'scholar_slug' => (string)($r['scholar_slug'] ?? ''),
                    'citation'   => (string)($r['citation_text'] ?? ''),
                ];
            }
        }
    }
    return $out;
}

function jaf_find_debate(string $id): ?array {
    $target = strtolower(trim($id));
    if ($target === '') return null;
    foreach (jaf_debates() as $deb) {
        if (strtolower((string)($deb['id'] ?? '')) === $target) {
            return $deb;
        }
    }
    return null;
}

function jaf_reference_works(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = jaf_load_json(jaf_data_dir() . '/reference_works.json');
    }
    return $cache;
}

function jaf_special_editions(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = jaf_load_json(jaf_data_dir() . '/special_editions.json');
    }
    return $cache;
}

function jaf_find_special_edition(string $slug): ?array {
    $target = strtolower(trim($slug));
    if ($target === '') return null;
    foreach (jaf_special_editions() as $se) {
        if (strtolower((string)($se['slug'] ?? '')) === $target) {
            return $se;
        }
    }
    return null;
}

function jaf_curated_canons(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = jaf_load_json(jaf_data_dir() . '/curated_canons.json');
    }
    return $cache;
}

function jaf_article_special_editions(string $doi): array {
    $matches = [];
    foreach (jaf_special_editions() as $se) {
        foreach ($se['collected_papers'] ?? [] as $cp) {
            if (strcasecmp((string)($cp['doi'] ?? ''), $doi) === 0) {
                $matches[] = $se;
                break;
            }
        }
    }
    return $matches;
}

function jaf_article_canons(string $doi): array {
    $canons = jaf_curated_canons();
    $matches = [];
    foreach ($canons['scholarly_canons'] ?? [] as $sc) {
        foreach ($sc['dois'] ?? [] as $d) {
            if (strcasecmp((string)$d, $doi) === 0) {
                $matches[] = ['section' => 'Scholarly Canon', 'id' => (string)$sc['id'], 'title' => (string)$sc['title']];
                break;
            }
        }
    }
    foreach ($canons['bureaucratic_canon']['collections'] ?? [] as $bc) {
        foreach ($bc['dois'] ?? [] as $d) {
            if (strcasecmp((string)$d, $doi) === 0) {
                $matches[] = ['section' => 'Great Bureaucratic Canon', 'id' => (string)$bc['id'], 'title' => (string)$bc['title']];
                break;
            }
        }
    }
    return $matches;
}

// ---------------------------------------------------------------------------
// Wave 9B: scholarly relations (influence, apparatus, debate exchanges, continuity)
// ---------------------------------------------------------------------------

function jaf_relations(): array {
    static $rel = null;
    if ($rel === null) {
        $rel = jaf_load_json(jaf_data_dir() . '/scholarly_relations.json');
    }
    return $rel;
}

/** Compact record link: "Title (year)" with DOI, never hides a record that is missing from the corpus. */
function jaf_rel_link(string $doi): string {
    $rec = jaf_find_by_doi($doi);
    if (!$rec) {
        return '<span class="mono">' . e($doi) . '</span>';
    }
    $bits = (int)$rec['year'];
    $retracted = jaf_effective_status($rec) === 'retracted';
    return '<a href="/article/' . e((string)$rec['slug']) . '">' . e((string)$rec['title']) . '</a>'
        . ' <span class="mono" style="font-size:11.5px;color:var(--muted);">(' . $bits . ', '
        . '<a href="/doi/' . e((string)$rec['doi']) . '">' . e((string)$rec['doi']) . '</a>)</span>'
        . ($retracted ? ' <span class="badge">Retracted</span>' : '');
}

/** Editorial apparatus notes (format-labelled) for a record. */
function jaf_article_apparatus(string $doi): array {
    $rel = jaf_relations();
    return $rel['apparatus'][$doi] ?? [];
}

/** Scholarly Influence data for an article page. Empty subsections are omitted. */
function jaf_article_influence(string $doi): array {
    $rel = jaf_relations();
    $paper = $rel['papers'][$doi] ?? [];
    $out = [
        'foundations' => array_values(array_filter((array)($paper['foundations'] ?? []), 'is_string')),
        'responses' => (array)($rel['responses'][$doi] ?? []),
        'influence' => array_values(array_filter((array)($paper['influence'] ?? []), 'is_string')),
        'consequences' => (array)($rel['consequences'][$doi] ?? []),
    ];
    $out['has_any'] = $out['foundations'] || $out['responses'] || $out['influence'] || $out['consequences'];
    return $out;
}

function jaf_debate_exchange(string $id): array {
    $rel = jaf_relations();
    return $rel['debates'][$id] ?? [];
}

function jaf_continuity_threads(): array {
    $rel = jaf_relations();
    return (array)($rel['continuity'] ?? []);
}

/** Continuity threads that include a given DOI. */
function jaf_article_continuity(string $doi): array {
    $hits = [];
    foreach (jaf_continuity_threads() as $th) {
        foreach ($th['steps'] ?? [] as $st) {
            if (($st['doi'] ?? '') === $doi) {
                $hits[] = $th;
                break;
            }
        }
    }
    return $hits;
}
