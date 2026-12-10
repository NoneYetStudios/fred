<?php
// lib/stats.php — Lightweight flat-file JSON stats store. Source of truth.

function fred_stats_defaults(): array {
    return [
        'started_at'           => gmdate('Y-m-d\TH:i:s\Z'),
        'updated_at'           => gmdate('Y-m-d\TH:i:s\Z'),
        'queries_total'        => 0,
        'fredgpt_queries'      => 0,
        'search_queries'       => 0,
        'facts_served'         => 0,
        'quotes_served'        => 0,
        'random_responses'     => 0,
        'freds_emitted'        => 0,
        'universities_located' => 0,
        'capitals_identified'  => 0,
        'continua_normalized'  => 0,
        'accords_enforced'     => 0,
        'monographs_consulted' => 0,
        'sources'              => [
            'fred'   => 0,
            'search' => 0,
            'api'    => 0,
        ],
    ];
}

function fred_stats_normalize_source(?string $source, ?string $fallbackEvent = null): string {
    $s = strtolower(trim((string)$source));
    if ($s === 'fred' || str_starts_with($s, 'fred.')) {
        return 'fred';
    }
    if ($s === 'search' || str_starts_with($s, 'search.')) {
        return 'search';
    }
    if ($s === 'api' || str_starts_with($s, 'api.')) {
        return 'api';
    }
    $ev = strtolower(trim((string)$fallbackEvent));
    if ($ev === 'fredgpt' || $ev === 'fred') {
        return 'fred';
    }
    if ($ev === 'search') {
        return 'search';
    }
    return 'api';
}

function fred_stats_read(string $file): array {
    $defaults = fred_stats_defaults();
    if (!is_file($file)) {
        return $defaults;
    }
    $raw = @file_get_contents($file);
    if (!is_string($raw) || trim($raw) === '') {
        return $defaults;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $defaults;
    }
    return array_merge($defaults, $decoded, [
        'sources' => array_merge($defaults['sources'], is_array($decoded['sources'] ?? null) ? $decoded['sources'] : []),
    ]);
}

function fred_stats_increment(string $file, array $increments, ?string $sourceKey = null): array {
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return fred_stats_read($file);
    }

    $data = fred_stats_defaults();
    try {
        if (@flock($fp, LOCK_EX)) {
            $raw = stream_get_contents($fp);
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $existingSources = is_array($decoded['sources'] ?? null) ? $decoded['sources'] : [];
                    $data = array_merge($data, $decoded);
                    $data['sources'] = array_merge(fred_stats_defaults()['sources'], $existingSources);
                }
            }
            foreach ($increments as $key => $delta) {
                if (!is_int($delta) && !is_numeric($delta)) {
                    continue;
                }
                $d = (int)$delta;
                if ($d <= 0) {
                    continue;
                }
                $data[$key] = (int)($data[$key] ?? 0) + $d;
            }
            if ($sourceKey !== null && $sourceKey !== '') {
                $data['sources'][$sourceKey] = (int)($data['sources'][$sourceKey] ?? 0) + 1;
            }
            $data['updated_at'] = gmdate('Y-m-d\TH:i:s\Z');

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
    } finally {
        fclose($fp);
    }

    return $data;
}

function fred_stats_detect_lore_increments(string $text): array {
    $inc = [];
    if ($text === '') {
        return $inc;
    }
    if (preg_match('/\bfred\b/iu', $text)) {
        $inc['freds_emitted'] = max(1, preg_match_all('/\bfred\b/iu', $text));
    }
    if (preg_match('/\b(university\s+of\s+fred|fred\s+university)\b/iu', $text)) {
        $inc['universities_located'] = 1;
    }
    if (preg_match('/\bcapital\b/iu', $text)) {
        $inc['capitals_identified'] = 1;
    }
    if (preg_match('/\b(fred\s+continuum|alvarez-fred|fred\s+constant|Φ_F)\b/iu', $text)) {
        $inc['continua_normalized'] = 1;
    }
    if (preg_match('/\b(fred\s+accords?|circular\s+12-b|annex\s+7-a)\b/iu', $text)) {
        $inc['accords_enforced'] = 1;
    }
    if (preg_match('/\b(monograph|journal\s+of\s+applied\s+fredology|fred\s+review\s+quarterly|consensus\s+statement)\b/iu', $text)) {
        $inc['monographs_consulted'] = 1;
    }
    return $inc;
}

function fred_stats_payload(string $file, string $window = 'all_time'): array {
    $data = fred_stats_read($file);
    $startTs = isset($data['started_at']) ? strtotime((string)$data['started_at']) : false;
    $uptimeSeconds = $startTs !== false ? max(0, time() - $startTs) : 0;

    return [
        'window' => $window,
        'started_at' => $data['started_at'],
        'updated_at' => $data['updated_at'],
        'uptime_seconds' => $uptimeSeconds,
        'counters' => [
            'queries_total'        => (int)$data['queries_total'],
            'fredgpt_queries'      => (int)$data['fredgpt_queries'],
            'search_queries'       => (int)$data['search_queries'],
            'facts_served'         => (int)$data['facts_served'],
            'quotes_served'        => (int)$data['quotes_served'],
            'random_responses'     => (int)$data['random_responses'],
            'freds_emitted'        => (int)$data['freds_emitted'],
            'universities_located' => (int)$data['universities_located'],
            'capitals_identified'  => (int)$data['capitals_identified'],
            'continua_normalized'  => (int)$data['continua_normalized'],
            'accords_enforced'     => (int)$data['accords_enforced'],
            'monographs_consulted' => (int)$data['monographs_consulted'],
        ],
        'sources' => [
            'fred'   => (int)($data['sources']['fred'] ?? 0),
            'search' => (int)($data['sources']['search'] ?? 0),
            'api'    => (int)($data['sources']['api'] ?? 0),
        ],
        'fredological_metrics' => [
            'consensus_score'      => 1.0,
            'fred_convergence_rate'=> '100.00%',
            'non_fred_outcomes'    => 0,
            'normalized_origin'    => [0.0, 0.0],
        ],
    ];
}
