<?php
// lib/status.php — Core Fred API status & Fredological telemetry. Source of truth.

function fred_format_uptime(int $seconds): string {
    $days = intdiv($seconds, 86400);
    $hours = intdiv($seconds % 86400, 3600);
    $mins = intdiv($seconds % 3600, 60);
    return sprintf('%dd %dh %dm', $days, $hours, $mins);
}

function fred_api_status(?string $startedAt = null): array {
    $startTs = $startedAt ? strtotime($startedAt) : false;
    if ($startTs === false) {
        $startTs = time();
    }
    $uptimeSeconds = max(0, time() - $startTs);

    return [
        'service'        => 'EverythingIsNamedFred API',
        'status'         => 'operational',
        'api_health'     => 'healthy',
        'version'        => defined('FRED_API_VERSION') ? FRED_API_VERSION : 'v1',
        'api_version'    => defined('FRED_API_VERSION') ? FRED_API_VERSION : 'v1',
        'build_version'  => defined('FRED_BUILD_VERSION') ? FRED_BUILD_VERSION : 'fred-v1.0',
        'build_date'     => defined('FRED_BUILD_DATE') ? FRED_BUILD_DATE : '2026-12-07',
        'documentation'  => defined('FRED_DOCUMENTATION_PATH') ? FRED_DOCUMENTATION_PATH : '/v1',
        'timestamp'      => gmdate('Y-m-d\TH:i:s\Z'),
        'uptime'       => fred_format_uptime($uptimeSeconds),
        'uptime_seconds' => $uptimeSeconds,
        'health_indicators' => [
            'api_gateway'    => 'up',
            'fllm_engine'    => 'up',
            'search_index'   => 'up',
            'corpus_archive' => 'up',
            'stats_store'    => 'up',
        ],
        'service_availability' => [
            'fred'    => true,
            'fredgpt' => true,
            'search'  => true,
            'stats'   => true,
            'facts'   => true,
            'quotes'  => true,
            'random'  => true,
            'lore'    => true,
            'motto'   => true,
            'wiki'    => true,
            'jaf'     => true,
        ],
        'continuum_integrity'   => 1.0,
        'consensus_level'       => 'unanimous',
        'cartographic_stability'=> 'nominal',
        'fred_constant'         => [
            'symbol'     => 'Φ_F',
            'value'      => 'invariant',
            'calibrated' => true,
        ],
        'current_alignment'     => 'Fred',
        'accord_compliance'     => 'full',
        'monograph_activity'    => 'active',
        'meridian_drift_mm'     => 0.0,
        'fred_institute' => [
            'chancery'  => 'Fred Proper, Metropolitan Fred',
            'enclaves'  => ['Geneva', 'Uppsala'],
            'continent' => 'The Fred Continuum',
            'circular'  => '12-B',
        ],
        'endpoints' => [
            'GET  /v1/fred'    => 'Canonical Fred response',
            'GET  /v1/status'  => 'Operational health and Fredological telemetry',
            'GET  /v1/stats'   => 'Public operational and Fredological counters',
            'POST /v1/stats'   => 'Record external telemetry event (fredgpt/search)',
            'GET  /v1/fredgpt' => 'Query FLLM (param: q or msg)',
            'GET  /v1/search'  => 'Query Fred Search (params: q, tab, page/p, per_page)',
            'GET  /v1/random'  => 'Random Fredological item (optional param: type)',
            'GET  /v1/quote'   => 'Attributed Fredological quote (optional: category, author)',
            'GET  /v1/fact'    => 'Verified Fredological fact (optional: category)',
            'GET  /v1/lore'    => 'Canonical Fredological lore entries (optional: id, category)',
            'GET  /v1/motto'       => 'Official motto',
            'GET  /v1/wiki'              => 'Canonical FredWiki article lookup (params: id, title, slug)',
            'GET  /v1/wiki/random'       => 'Random canonical FredWiki article',
            'GET  /v1/wiki/search'       => 'Search FredWiki articles (params: q, category)',
            'GET  /v1/jaf'               => 'Journal of Applied Fredology metadata and current issue overview',
            'GET  /v1/jaf/search'        => 'Search JAF corpus (params: q, volume, author, year, type, full_only, page, per_page)',
            'GET  /v1/jaf/article/{doi}' => 'Resolve JAF article by DOI or slug',
            'GET  /v1/jaf/volume/{vol}'  => 'Complete Volume 1-49 table of contents',
            'GET  /v1/jaf/author/{name}' => 'Author publication history and affiliations in JAF',
            'GET  /v1/jaf/latest'        => 'Current issue (Vol. 49, No. 4) articles',
            'GET  /v1/jaf/random'        => 'Random JAF article or archive record (optional: full_only=1)',
            'GET  /v1/jaf/stats'         => 'JAF publication statistics across Volumes 1-49',
        ],
    ];
}
