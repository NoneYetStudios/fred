<?php
// lib/jaf.php — Shared JAF corpus loader, search, DOI resolver, and knowledge-graph helpers.

declare(strict_types=1);

function fred_jaf_data_dir(): ?string {
    $candidates = [
        dirname(__DIR__) . '/data/jaf',
        dirname(__DIR__) . '/jaf/data',
        dirname(__DIR__, 2) . '/jaf/data',
        __DIR__ . '/../data/jaf',
    ];
    foreach ($candidates as $dir) {
        $real = @realpath($dir);
        if ($real !== false && is_dir($real) && is_file($real . '/journal.json')) {
            return $real;
        }
    }
    return null;
}

function fred_jaf_read_json(string $path): array {
    if (!is_file($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function fred_jaf_journal(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $dir = fred_jaf_data_dir();
    $cache = $dir ? fred_jaf_read_json($dir . '/journal.json') : [];
    return $cache;
}

function fred_jaf_corrections(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $dir = fred_jaf_data_dir();
    $cache = $dir ? fred_jaf_read_json($dir . '/corrections.json') : [];
    return $cache;
}

function fred_jaf_editorial_board(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $dir = fred_jaf_data_dir();
    $cache = $dir ? fred_jaf_read_json($dir . '/editorial_board.json') : [];
    return $cache;
}

function fred_jaf_editorial_history(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $dir = fred_jaf_data_dir();
    $cache = $dir ? fred_jaf_read_json($dir . '/editorial_history.json') : [];
    return $cache;
}

function fred_jaf_debates(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $dir = fred_jaf_data_dir();
    $cache = $dir ? fred_jaf_read_json($dir . '/debates.json') : [];
    return $cache;
}

function fred_jaf_conferences(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $dir = fred_jaf_data_dir();
    $cache = $dir ? fred_jaf_read_json($dir . '/conferences.json') : [];
    return $cache;
}

function fred_jaf_tier_label(int $tier): string {
    return match ($tier) {
        1 => 'Full Paper',
        2 => 'Extended Abstract',
        default => 'Archival Record',
    };
}

function fred_jaf_resolve_tier(array $r): int {
    $t = (int)($r['publication_tier'] ?? 0);
    if ($t >= 1 && $t <= 3) {
        return $t;
    }
    if (!empty($r['sections']) || !empty($r['is_full'])) {
        return 1;
    }
    if (!empty($r['extended_abstract']) || !empty($r['has_extended_abstract'])) {
        return 2;
    }
    return 3;
}

function fred_jaf_enrich(array $r): array {
    $tier = fred_jaf_resolve_tier($r);
    $r['publication_tier'] = $tier;
    $r['tier_label'] = fred_jaf_tier_label($tier);
    $r['is_full'] = ($tier === 1);
    $slug = (string)($r['slug'] ?? '');
    $doi = (string)($r['doi'] ?? '');
    $yr = (int)($r['year'] ?? 0);
    $r['url'] = 'https://jaf.everythingisnamedfred.com/article/' . rawurlencode($slug);
    $r['doi_url'] = 'https://jaf.everythingisnamedfred.com/doi/' . $doi;
    $r['pdf_url'] = 'https://jaf.everythingisnamedfred.com/pdf/' . rawurlencode($slug);
    if ($yr > 0 && $yr <= 2004 && !empty($r['archival_facsimile'])) {
        $r['facsimile_url'] = 'https://jaf.everythingisnamedfred.com/facsimile/' . rawurlencode($slug);
    }
    $names = array_map(static fn($a) => (string)($a['name'] ?? ''), $r['authors'] ?? []);
    $auth = count($names) > 1
        ? implode(', ', array_slice($names, 0, -1)) . ', & ' . end($names)
        : ($names[0] ?? 'Editorial Board');
    $issP = ($r['issue'] ?? '') === 'S' ? '(Suppl.)' : '(' . ($r['issue'] ?? '') . ')';
    $r['citation_apa'] = "{$auth} ({$yr}). {$r['title']}. Journal of Applied Fredology, {$r['volume']}{$issP}, {$r['pages']}. https://doi.org/{$doi}";
    return $r;
}

function fred_jaf_summary_record(array $r): array {
    $r = fred_jaf_enrich($r);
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

function fred_jaf_load_corpus(): array {
    static $corpus = null;
    if ($corpus !== null) {
        return $corpus;
    }
    $dir = fred_jaf_data_dir();
    if ($dir === null) {
        $corpus = [];
        return $corpus;
    }

    $indexFile = $dir . '/corpus_index.json';
    if (is_file($indexFile)) {
        $indexed = fred_jaf_read_json($indexFile);
        if (!empty($indexed)) {
            foreach ($indexed as &$entry) {
                $tier = fred_jaf_resolve_tier($entry);
                $entry['publication_tier'] = $tier;
                $entry['tier_label'] = fred_jaf_tier_label($tier);
                $entry['is_full'] = ($tier === 1);
            }
            unset($entry);
            $corpus = $indexed;
            return $corpus;
        }
    }

    $items = [];
    $seen = [];
    $files = glob($dir . '/articles/*.json');
    if (is_array($files)) {
        sort($files);
        foreach ($files as $f) {
            $item = fred_jaf_read_json($f);
            if (!empty($item['slug'])) {
                $item['is_full'] = true;
                $items[] = $item;
                $seen[$item['slug']] = true;
            }
        }
    }

    $archive = fred_jaf_read_json($dir . '/archive_index.json');
    foreach ($archive as $item) {
        if (!empty($item['slug']) && !isset($seen[$item['slug']])) {
            $item['is_full'] = false;
            $items[] = $item;
            $seen[$item['slug']] = true;
        }
    }

    usort($items, static function (array $a, array $b): int {
        $cmp = ((int)($b['year'] ?? 0)) <=> ((int)($a['year'] ?? 0));
        if ($cmp !== 0) return $cmp;
        $wa = ($a['issue'] ?? '') === 'S' ? 5 : (int)($a['issue'] ?? 0);
        $wb = ($b['issue'] ?? '') === 'S' ? 5 : (int)($b['issue'] ?? 0);
        $cmp = $wb <=> $wa;
        if ($cmp !== 0) return $cmp;
        return ((int)($a['start_page'] ?? 0)) <=> ((int)($b['start_page'] ?? 0));
    });

    $corpus = $items;
    return $corpus;
}

function fred_jaf_find_by_doi(string $doi): ?array {
    $needle = strtolower(trim($doi));
    $needle = preg_replace('#^https?://(dx\.)?doi\.org/#i', '', $needle);
    $needle = trim((string)$needle, " \t\n\r\0\x0B/");
    if ($needle === '') return null;
    foreach (fred_jaf_load_corpus() as $r) {
        if (strtolower((string)($r['doi'] ?? '')) === $needle) {
            return fred_jaf_enrich($r);
        }
    }
    return null;
}

function fred_jaf_find_by_slug(string $slug): ?array {
    $needle = strtolower(trim($slug));
    if ($needle === '') return null;
    foreach (fred_jaf_load_corpus() as $r) {
        if (strtolower((string)($r['slug'] ?? '')) === $needle) {
            return fred_jaf_enrich($r);
        }
    }
    return null;
}

function fred_jaf_search(string $query = '', array $filters = []): array {
    $q = strtolower(trim($query));
    $vol = isset($filters['volume']) && $filters['volume'] !== '' ? (int)$filters['volume'] : null;
    $year = isset($filters['year']) && $filters['year'] !== '' ? (int)$filters['year'] : null;
    $authorFilter = isset($filters['author']) ? strtolower(trim((string)$filters['author'])) : '';
    $typeFilter = isset($filters['type']) ? strtolower(trim((string)$filters['type'])) : '';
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
    foreach (fred_jaf_load_corpus() as $r) {
        $rTier = fred_jaf_resolve_tier($r);
        if ($tierFilter !== null && $rTier !== $tierFilter) continue;
        if ($fullOnly && $rTier !== 1) continue;
        if ($vol !== null && (int)($r['volume'] ?? 0) !== $vol) continue;
        if ($year !== null && (int)($r['year'] ?? 0) !== $year) continue;
        if ($typeFilter !== '' && strtolower((string)($r['type'] ?? '')) !== $typeFilter) continue;

        if ($authorFilter !== '') {
            $authMatch = false;
            foreach ($r['authors'] ?? [] as $au) {
                if (strpos(strtolower((string)($au['name'] ?? '')), $authorFilter) !== false) {
                    $authMatch = true;
                    break;
                }
            }
            if (!$authMatch) continue;
        }

        if ($q === '') {
            $scored[] = ['score' => 1.0, 'item' => $r];
            continue;
        }

        $score = 0.0;
        $doi = strtolower((string)($r['doi'] ?? ''));
        $title = strtolower((string)($r['title'] ?? ''));
        $abstract = strtolower((string)($r['abstract'] ?? ''));
        $volStr = 'vol. ' . ($r['volume'] ?? '') . ' ' . ($r['year'] ?? '');

        if ($doi === $q || strpos($doi, $q) !== false) $score += 180.0;
        if ($title === $q) $score += 130.0;
        elseif (strpos($title, $q) !== false) $score += 75.0;
        elseif ($qClean !== '' && $qClean !== $q && strpos($title, $qClean) !== false) $score += 40.0;

        $authText = '';
        foreach ($r['authors'] ?? [] as $au) {
            $an = strtolower((string)($au['name'] ?? ''));
            $af = strtolower((string)($au['affiliation'] ?? ''));
            $authText .= ' ' . $an . ' ' . $af;
            if (strpos($an, $q) !== false) $score += 60.0;
            if (strpos($af, $q) !== false) $score += 35.0;
        }

        $kwText = '';
        foreach ($r['keywords'] ?? [] as $kw) {
            $kwl = strtolower((string)$kw);
            $kwText .= ' ' . $kwl;
            if ($kwl === $q || ($qClean !== '' && $qClean !== $q && $kwl === $qClean)) $score += 55.0;
            elseif (strpos($kwl, $q) !== false) $score += 35.0;
        }

        if (strpos($abstract, $q) !== false) $score += 25.0;
        if (strpos($volStr, $q) !== false) $score += 20.0;

        $secText = '';
        foreach ($r['sections'] ?? [] as $sec) {
            $secText .= ' ' . strtolower((string)($sec['heading'] ?? '') . ' ' . implode(' ', $sec['paragraphs'] ?? []));
        }
        if ($secText !== '' && strpos($secText, $q) !== false) $score += 15.0;

        // Token-level matching when full phrase didn't hit everything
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
            if (!empty($r['is_full'])) $score += 8.0; // gentle boost for full-text flagship papers
            $scored[] = ['score' => $score, 'item' => $r];
        }
    }

    if ($q !== '') {
        usort($scored, static function ($a, $b) {
            $cmp = $b['score'] <=> $a['score'];
            return $cmp !== 0 ? $cmp : ((int)$b['item']['year'] <=> (int)$a['item']['year']);
        });
    }

    return array_map(static fn($x) => $x['item'], $scored);
}

function fred_jaf_get_volume(int $volume): ?array {
    if ($volume < 1 || $volume > 49) return null;
    $year = $volume + 1977;
    $issues = [];
    $count = 0;
    foreach (fred_jaf_load_corpus() as $r) {
        if ((int)($r['volume'] ?? 0) === $volume) {
            $iss = (string)$r['issue'];
            $issues[$iss][] = fred_jaf_summary_record($r);
            $count++;
        }
    }
    if ($count === 0) return null;
    uksort($issues, static fn($a, $b) => ($a === 'S' ? 5 : (int)$a) <=> ($b === 'S' ? 5 : (int)$b));
    foreach ($issues as &$arr) {
        usort($arr, static fn($a, $b) => ((int)explode('–', str_replace('S', '', $a['pages']))[0]) <=> ((int)explode('–', str_replace('S', '', $b['pages']))[0]));
    }
    return [
        'volume'        => $volume,
        'year'          => $year,
        'article_count' => $count,
        'issues'        => $issues,
    ];
}

function fred_jaf_get_author(string $authorQuery): ?array {
    $needle = strtolower(trim($authorQuery));
    if ($needle === '') return null;
    $articles = [];
    $affiliations = [];
    $matchedNames = [];
    foreach (fred_jaf_load_corpus() as $r) {
        foreach ($r['authors'] ?? [] as $au) {
            $nm = (string)($au['name'] ?? '');
            if (strpos(strtolower($nm), $needle) !== false) {
                $matchedNames[$nm] = true;
                if (!empty($au['affiliation'])) {
                    $affiliations[$au['affiliation']] = true;
                }
                $articles[] = fred_jaf_summary_record($r);
                break;
            }
        }
    }
    if (empty($articles)) return null;
    return [
        'query'           => $authorQuery,
        'matched_authors' => array_keys($matchedNames),
        'affiliations'    => array_keys($affiliations),
        'article_count'   => count($articles),
        'articles'        => $articles,
    ];
}

function fred_jaf_latest(): array {
    $j = fred_jaf_journal();
    $curVol = (int)($j['current_volume'] ?? 49);
    $curIss = (string)($j['current_issue'] ?? '4');
    $items = [];
    foreach (fred_jaf_load_corpus() as $r) {
        if ((int)$r['volume'] === $curVol && (string)$r['issue'] === $curIss) {
            $items[] = fred_jaf_summary_record($r);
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

function fred_jaf_random(bool $fullOnly = false): ?array {
    $pool = fred_jaf_load_corpus();
    if ($fullOnly) {
        $pool = array_values(array_filter($pool, static fn($r) => !empty($r['is_full'])));
    }
    if (empty($pool)) return null;
    return fred_jaf_enrich($pool[random_int(0, count($pool) - 1)]);
}

function fred_jaf_stats(): array {
    $corpus = fred_jaf_load_corpus();
    $tier1 = 0;
    $tier2 = 0;
    $tier3 = 0;
    $suppl = 0;
    $retracted = 0;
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
        $t = fred_jaf_resolve_tier($r);
        if ($t === 1) $tier1++;
        elseif ($t === 2) $tier2++;
        else $tier3++;
        if ((string)($r['issue'] ?? '') === 'S') $suppl++;
        if (($r['status'] ?? '') === 'retracted') $retracted++;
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
        'era_distribution'           => $eras,
        'top_contributing_authors'   => array_slice($authorCounts, 0, 12, true),
    ];
}
