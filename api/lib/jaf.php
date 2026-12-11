<?php
// api/lib/jaf.php — Thin HTTP client proxying JAF queries to jaf.everythingisnamedfred.com.

declare(strict_types=1);

function fred_jaf_api_base(): string {
    $env = getenv('FRED_JAF_API_URL');
    if (is_string($env) && trim($env) !== '') {
        return rtrim(trim($env), '/');
    }
    return 'https://jaf.everythingisnamedfred.com/api';
}

function fred_jaf_last_error(?array $set = null): ?array {
    static $last = null;
    if ($set !== null) {
        $last = $set === [] ? null : $set;
    }
    return $last;
}

function fred_jaf_remote_call(string $action, array $params = []): array {
    $qs = http_build_query(array_merge(['action' => $action], $params));
    $url = fred_jaf_api_base() . (strpos(fred_jaf_api_base(), '?') !== false ? '&' : '?') . $qs;

    $raw = false;
    $status = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => 'FredAPI/1.0 (+https://api.everythingisnamedfred.com)',
        ]);
        $res = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (is_string($res)) {
            $raw = $res;
        }
    } else {
        $ctx = stream_context_create([
            'http' => [
                'timeout'       => 4,
                'ignore_errors' => true,
                'header'        => "User-Agent: FredAPI/1.0\r\n",
            ],
        ]);
        $res = @file_get_contents($url, false, $ctx);
        if (is_string($res)) {
            $raw = $res;
        }
        foreach ($http_response_header ?? [] as $hdr) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $hdr, $m)) {
                $status = (int)$m[1];
            }
        }
    }

    if (!is_string($raw) || trim($raw) === '') {
        $err = ['status' => $status, 'error' => 'UPSTREAM_UNREACHABLE'];
        fred_jaf_last_error($err);
        return ['ok' => false, 'status' => $status, 'data' => null, 'warnings' => [], 'error' => 'UPSTREAM_UNREACHABLE'];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $err = ['status' => $status >= 200 ? $status : 502, 'error' => 'INVALID_UPSTREAM_JSON'];
        fred_jaf_last_error($err);
        return ['ok' => false, 'status' => $err['status'], 'data' => null, 'warnings' => [], 'error' => 'INVALID_UPSTREAM_JSON'];
    }

    if (!empty($decoded['ok'])) {
        fred_jaf_last_error([]);
        return [
            'ok'       => true,
            'status'   => $status ?: 200,
            'data'     => $decoded['data'] ?? null,
            'warnings' => $decoded['warnings'] ?? [],
            'error'    => null,
        ];
    }

    $errCode = (string)($decoded['error'] ?? 'UPSTREAM_ERROR');
    fred_jaf_last_error(['status' => $status ?: 404, 'error' => $errCode]);
    return [
        'ok'       => false,
        'status'   => $status ?: 404,
        'data'     => null,
        'warnings' => $decoded['warnings'] ?? [],
        'error'    => $errCode,
    ];
}

function fred_jaf_upstream_failed(): bool {
    $err = fred_jaf_last_error();
    return $err !== null && (($err['status'] ?? 0) === 0 || ($err['status'] ?? 0) >= 500);
}

function fred_jaf_enrich(array $r): array {
    return $r;
}

function fred_jaf_overview(): ?array {
    $res = fred_jaf_remote_call('overview');
    return $res['ok'] && is_array($res['data']) ? $res['data'] : null;
}

function fred_jaf_search_paginated(string $query = '', array $filters = [], int $page = 1, int $perPage = 10): ?array {
    $params = [
        'q'        => $query,
        'page'     => max(1, $page),
        'per_page' => max(1, min(25, $perPage)),
    ];
    foreach (['volume', 'year', 'author', 'type', 'tier'] as $k) {
        if (isset($filters[$k]) && trim((string)$filters[$k]) !== '') {
            $params[$k] = trim((string)$filters[$k]);
        }
    }
    if (!empty($filters['full_only'])) {
        $params['full_only'] = '1';
    }
    $res = fred_jaf_remote_call('search', $params);
    if (!$res['ok'] || !is_array($res['data'])) {
        return null;
    }
    return ['data' => $res['data'], 'warnings' => $res['warnings']];
}

function fred_jaf_search(string $query = '', array $filters = []): array {
    $res = fred_jaf_search_paginated($query, $filters, 1, 5);
    return is_array($res['data']['results'] ?? null) ? $res['data']['results'] : [];
}

function fred_jaf_find_by_doi(string $doi): ?array {
    $res = fred_jaf_remote_call('article', ['doi' => $doi]);
    return $res['ok'] && is_array($res['data']) ? $res['data'] : null;
}

function fred_jaf_find_by_slug(string $slug): ?array {
    $res = fred_jaf_remote_call('article', ['slug' => $slug]);
    return $res['ok'] && is_array($res['data']) ? $res['data'] : null;
}

function fred_jaf_get_volume(int $volume): ?array {
    $res = fred_jaf_remote_call('volume', ['volume' => $volume]);
    return $res['ok'] && is_array($res['data']) ? $res['data'] : null;
}

function fred_jaf_get_author(string $authorQuery): ?array {
    $res = fred_jaf_remote_call('author', ['author' => $authorQuery]);
    return $res['ok'] && is_array($res['data']) ? $res['data'] : null;
}

function fred_jaf_latest(): ?array {
    $res = fred_jaf_remote_call('latest');
    return $res['ok'] && is_array($res['data']) ? $res['data'] : null;
}

function fred_jaf_random(bool $fullOnly = false): ?array {
    $params = $fullOnly ? ['full_only' => '1'] : [];
    $res = fred_jaf_remote_call('random', $params);
    return $res['ok'] && is_array($res['data']) ? $res['data'] : null;
}

function fred_jaf_stats(): ?array {
    $res = fred_jaf_remote_call('stats');
    return $res['ok'] && is_array($res['data']) ? $res['data'] : null;
}
