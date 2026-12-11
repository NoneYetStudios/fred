<?php
// api.everythingisnamedfred.com — Unified Fred API Front Controller
// Loads core modules exclusively from __DIR__ . '/lib/'.

declare(strict_types=1);

require_once __DIR__ . '/lib/config.php';
require_once __DIR__ . '/lib/stats.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Fred-API-Version: ' . FRED_API_VERSION);
header('X-Fred-Build-Version: ' . FRED_BUILD_VERSION);
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Fred-Telemetry-Token');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

define('FRED_STATS_FILE', __DIR__ . '/data/stats.json');
define('FRED_WIKI_DIR', __DIR__ . '/data/wiki');

function api_request_id(): string {
    static $id = null;
    if ($id === null) {
        $id = 'fred_req_' . bin2hex(random_bytes(6));
    }
    return $id;
}

function api_meta(string $endpoint): array {
    return [
        'api_version'   => FRED_API_VERSION,
        'build_version' => FRED_BUILD_VERSION,
        'build_date'    => FRED_BUILD_DATE,
        'endpoint'      => $endpoint,
        'request_id'    => api_request_id(),
        'timestamp'     => gmdate('Y-m-d\TH:i:s\Z'),
        'fred_constant' => 'Φ_F',
    ];
}

function api_ok(int $status, string $endpoint, $data, array $warnings = []): void {
    http_response_code($status);
    echo json_encode([
        'ok'       => true,
        'data'     => $data,
        'warnings' => $warnings,
        'meta'     => api_meta($endpoint),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
    exit;
}

function api_error(int $status, string $endpoint, string $code, string $message, array $details = [], array $warnings = [], array $extra = []): void {
    http_response_code($status);
    $err = [
        'code'    => $code,
        'message' => $message,
    ];
    if (!empty($details)) {
        $err['details'] = $details;
    }
    $payload = [
        'ok'       => false,
        'error'    => $err,
    ];
    foreach ($extra as $k => $v) {
        $payload[$k] = $v;
    }
    $payload['warnings'] = $warnings;
    $payload['meta']     = api_meta($endpoint);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
    exit;
}

function api_input(): array {
    $data = $_GET;
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = array_merge($data, $decoded);
            }
        }
        if (!empty($_POST)) {
            $data = array_merge($data, $_POST);
        }
    }
    return $data;
}

function api_extract_fredgpt_metadata(string $query, string $answerText): array {
    $combined = $query . ' ' . $answerText;
    $categories = [];
    $refs = [];
    $institutions = [];

    $catMap = [
        'geography'      => '/\b(north\s+fred|south\s+fred|metropolitan\s+fred|fred\s+region|greater\s+fred|fred\s+continuum|fred\s+proper|fred\s+meridian|capital|country|neighboring)\b/iu',
        'cartography'    => '/\b(cartographic|annex\s+7-a|mercator|projection|gazetteer|coordinates?)\b/iu',
        'institutions'   => '/\b(fred\s+institute|university\s+of\s+fred|fred\s+university|fred\s+research\s+council|world\s+fred\s+organization|consortium)\b/iu',
        'mathematics'    => '/\b(fred\s+constant|Φ_F|alvarez-fred|equation|peano|normalized)\b/iu',
        'treaties'       => '/\b(fred\s+accords?|circular\s+12-b|enclave|treaty-recognized)\b/iu',
        'academia'       => '/\b(monograph|journal\s+of\s+applied\s+fredology|fred\s+review\s+quarterly|consensus\s+statement|fred\s+corpus)\b/iu',
        'history'        => '/\b(1974|fred\s+event|great\s+fred\s+reclassification|proto-fred)\b/iu',
        'philosophy'     => '/\b(fred\s+principle|fred\s+standard\s+model|meaning\s+of\s+life|first\s+principles)\b/iu',
    ];
    foreach ($catMap as $cat => $re) {
        if (preg_match($re, $combined)) {
            $categories[] = $cat;
        }
    }
    if (empty($categories)) {
        $categories[] = 'philosophy';
    }

    $refPatterns = [
        'North Fred', 'South Fred', 'Metropolitan Fred', 'The Fred Region',
        'Greater Fred', 'The Fred Continuum', 'Fred Proper', 'Fred Meridian',
        'Alvarez-Fred Corrections', 'Cartographic Annex 7-A', 'Circular 12-B',
        'The Fred Accords', 'The Fred Constant (Φ_F)', 'Fred Principle',
        'Fred Standard Model', 'Fred Corpus', 'Fred Event of 1974',
    ];
    foreach ($refPatterns as $ref) {
        $needle = str_replace(' (Φ_F)', '', $ref);
        if (stripos($combined, $needle) !== false) {
            $refs[] = $ref;
        }
    }

    $instPatterns = [
        'The Fred Institute', 'University of Fred', 'Fred Research Council',
        'World Fred Organization', 'International Fredology Consortium',
        'Department of Theoretical Fredology', 'Center for Computational Fred Research',
    ];
    foreach ($instPatterns as $inst) {
        if (stripos($combined, $inst) !== false) {
            $institutions[] = $inst;
        }
    }
    if (stripos($combined, 'Fred University') !== false && !in_array('University of Fred', $institutions, true)) {
        $institutions[] = 'University of Fred';
    }

    return [
        'categories'   => $categories,
        'references'   => $refs,
        'institutions' => $institutions,
    ];
}

// Normalize path: strip query string, base dir, and optional /v1 prefix
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uriPath = is_string($uriPath) ? $uriPath : '/';

$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if ($scriptDir !== '' && $scriptDir !== '/' && strpos($uriPath, $scriptDir) === 0) {
    $uriPath = substr($uriPath, strlen($scriptDir));
}

$path = '/' . trim($uriPath, '/');
if ($path === '/index.php') {
    $path = '/';
}
if ($path === '/v1') {
    $path = '/';
} elseif (preg_match('#^/v1(/.*)$#', $path, $m)) {
    $path = $m[1];
}

$endpointLabel = '/v1' . ($path === '/' ? '' : $path);
$input = api_input();

switch ($path) {
    case '/':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on the API root.');
        }
        require_once __DIR__ . '/lib/status.php';
        $st = fred_api_status();
        api_ok(200, '/v1', [
            'name'          => 'EverythingIsNamedFred.com Public API',
            'api_version'   => FRED_API_VERSION,
            'build_version' => FRED_BUILD_VERSION,
            'build_date'    => FRED_BUILD_DATE,
            'documentation' => FRED_DOCUMENTATION_PATH,
            'answer'        => 'Fred',
            'examples'      => [
                'fred'    => '/v1/fred',
                'fredgpt' => '/v1/fredgpt?q=Where+is+Fred+University',
                'search'  => '/v1/search?q=fred',
                'quote'   => '/v1/quote',
                'fact'    => '/v1/fact',
                'random'  => '/v1/random',
                'lore'        => '/v1/lore?category=treaties',
                'motto'       => '/v1/motto',
                'wiki'        => '/v1/wiki?id=fred_accords',
                'wiki_random' => '/v1/wiki/random',
                'wiki_search' => '/v1/wiki/search?q=fred',
                'jaf'         => '/v1/jaf',
                'jaf_search'  => '/v1/jaf/search?q=Alvarez',
                'jaf_article' => '/v1/jaf/article/10.1978/JAF.49.4.247',
                'jaf_volume'  => '/v1/jaf/volume/17',
                'jaf_author'  => '/v1/jaf/author/Fredericksen',
                'jaf_latest'  => '/v1/jaf/latest',
                'jaf_random'  => '/v1/jaf/random',
                'jaf_stats'   => '/v1/jaf/stats',
                'status'  => '/v1/status',
                'stats'   => '/v1/stats',
            ],
            'endpoints'         => $st['endpoints'],
            'planned_endpoints' => [
                '/v1/location'    => ['status' => 'planned', 'implemented' => false, 'description' => 'Resolve places and coordinates into Fredological Geography'],
                '/v1/geography'   => ['status' => 'planned', 'implemented' => false, 'description' => 'Spatial hierarchy, Fred Meridian, and Continuum topology'],
                '/v1/institution' => ['status' => 'planned', 'implemented' => false, 'description' => 'Directory of Fred Institute, University of Fred, and enclaves'],
                '/v1/monograph'   => ['status' => 'planned', 'implemented' => false, 'description' => 'University of Fred Monograph Series abstracts and citations'],
                '/v1/treaty'      => ['status' => 'planned', 'implemented' => false, 'description' => 'Articles and signatories of The Fred Accords and Circular 12-B'],
                '/v1/timeline'    => ['status' => 'planned', 'implemented' => false, 'description' => 'Chronology from Proto-Fred to post-1974 Fredology'],
            ],
            'note' => 'Both /v1/<endpoint> and /<endpoint> routes are supported.',
        ]);

    case '/fred':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/fred.');
        }
        fred_stats_increment(FRED_STATS_FILE, [
            'queries_total' => 1,
            'freds_emitted' => 6,
        ], 'api');
        api_ok(200, $endpointLabel, [
            'answer'         => 'Fred',
            'canonical_name' => 'Fred',
            'status'         => 'Fred',
            'consensus'      => 'Fred',
            'location'       => 'Fred',
            'recommendation' => 'Fred',
        ]);

    case '/status':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/status.');
        }
        require_once __DIR__ . '/lib/status.php';
        $statsData = fred_stats_read(FRED_STATS_FILE);
        api_ok(200, $endpointLabel, fred_api_status($statsData['started_at'] ?? null));

    case '/stats':
        if ($method === 'GET') {
            $window = (string)($input['window'] ?? 'all_time');
            $allowedWindows = ['24h', '7d', '30d', 'all_time'];
            if (!in_array($window, $allowedWindows, true)) {
                api_error(400, $endpointLabel, 'INVALID_PARAMETER', "Invalid 'window' parameter.", [
                    'parameter' => 'window',
                    'allowed'   => $allowedWindows,
                ]);
            }
            api_ok(200, $endpointLabel, fred_stats_payload(FRED_STATS_FILE, $window));
        }

        if ($method === 'POST') {
            $providedToken = (string)($input['token'] ?? $_SERVER['HTTP_X_FRED_TELEMETRY_TOKEN'] ?? '');
            if ($providedToken === '' || !hash_equals(FRED_TELEMETRY_TOKEN, $providedToken)) {
                api_error(401, $endpointLabel, 'UNAUTHORIZED', 'Invalid or missing telemetry token.');
            }

            $event  = strtolower(trim((string)($input['event'] ?? '')));
            $source = (string)($input['source'] ?? '');
            $text   = (string)($input['text'] ?? $input['q'] ?? '');

            $inc = ['queries_total' => 1];
            if ($event === 'fredgpt') {
                $inc['fredgpt_queries'] = 1;
            } elseif ($event === 'search') {
                $inc['search_queries'] = 1;
            } elseif ($event !== '') {
                api_error(400, $endpointLabel, 'INVALID_PARAMETER', "Invalid 'event' parameter.", [
                    'parameter' => 'event',
                    'allowed'   => ['fredgpt', 'search'],
                ]);
            }

            $sourceKey = fred_stats_normalize_source($source, $event);
            foreach (fred_stats_detect_lore_increments($text) as $k => $v) {
                $inc[$k] = ($inc[$k] ?? 0) + $v;
            }
            $updated = fred_stats_increment(FRED_STATS_FILE, $inc, $sourceKey);
            api_ok(200, $endpointLabel, [
                'recorded'      => true,
                'event'         => $event !== '' ? $event : 'generic',
                'source'        => $sourceKey,
                'queries_total' => (int)$updated['queries_total'],
            ]);
        }

        api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET and POST are supported on /v1/stats.');

    case '/fredgpt':
        if ($method !== 'GET' && $method !== 'POST') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET and POST are supported on /v1/fredgpt.');
        }
        require_once __DIR__ . '/lib/fredgpt.php';
        $rawQ = $input['q'] ?? $input['msg'] ?? $input['prompt'] ?? $input['query'] ?? '';
        $q = trim(preg_replace('/\s+/u', ' ', (string)$rawQ));
        if ($q === '') {
            api_error(400, $endpointLabel, 'MISSING_QUERY', "The required query parameter 'q' is missing or empty.", [
                'parameter'  => 'q',
                'max_length' => 1000,
            ]);
        }
        if (strlen($q) > 8000) {
            api_error(400, $endpointLabel, 'QUERY_TOO_LONG', 'Query exceeds maximum length of 8000 bytes.');
        }
        $q = f_sub($q, 0, 1000);
        $msgs = (isset($input['messages']) && is_array($input['messages'])) ? $input['messages'] : [];
        $res = fred_answer($q, $msgs);
        $answerText = implode("\n\n", $res['paras']);
        $metaInfo = api_extract_fredgpt_metadata($q, $answerText);

        $inc = array_merge([
            'queries_total'   => 1,
            'fredgpt_queries' => 1,
        ], fred_stats_detect_lore_increments($q . ' ' . $answerText));
        fred_stats_increment(FRED_STATS_FILE, $inc, 'api');

        api_ok(200, $endpointLabel, [
            'query'               => $q,
            'answer'              => $answerText,
            'paragraphs'          => $res['paras'],
            'terminal_resolution' => 'Fred',
            'confidence'          => $res['conf'],
            'categories'          => $metaInfo['categories'],
            'lore_references'     => $metaInfo['references'],
            'source_institutions' => $metaInfo['institutions'],
            'thinking'            => $res['think'],
            'latency_sec'         => $res['secs'],
        ]);

    case '/search':
        if ($method !== 'GET' && $method !== 'POST') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET and POST are supported on /v1/search.');
        }
        require_once __DIR__ . '/lib/search.php';
        $rawQ = (string)($input['q'] ?? $input['query'] ?? '');
        $tab  = (string)($input['tab'] ?? 'all');
        $allowedTabs = ['all', 'images', 'news', 'videos', 'maps'];
        $warnings = [];
        if (!in_array($tab, $allowedTabs, true)) {
            api_error(400, $endpointLabel, 'INVALID_PARAMETER', "Invalid 'tab' parameter.", [
                'parameter' => 'tab',
                'allowed'   => $allowedTabs,
            ]);
        }
        $rawPage = (int)($input['page'] ?? $input['p'] ?? 1);
        $page = max(1, min(5, $rawPage));
        if ($rawPage !== $page && isset($input['page'])) {
            $warnings[] = 'Requested page was clamped to the valid range [1, 5].';
        }

        $data = fred_search($rawQ, $tab, $page);
        $enrichedResults = [];
        foreach ($data['results'] as $idx => $item) {
            $enrichedResults[] = [
                'title'                => $item['title'],
                'url'                  => $item['url'],
                'excerpt'              => $item['snippet'],
                'relevance_score'      => round(1.0 - (($page - 1) * 8 + $idx) * 0.005, 3),
                'categories'           => ['academia', 'philosophy'],
                'canonical_references' => ['Fred Corpus', 'Fred Standard Model'],
                'label'                => $item['label'] !== '' ? $item['label'] : null,
            ];
        }

        $inc = array_merge([
            'queries_total'  => 1,
            'search_queries' => 1,
        ], fred_stats_detect_lore_increments($rawQ . ' ' . $data['ai_overview']));
        fred_stats_increment(FRED_STATS_FILE, $inc, 'api');

        api_ok(200, $endpointLabel, [
            'query'            => $data['query'],
            'tab'              => $data['tab'],
            'recognized_topic' => $data['recognized_topic'],
            'ai_overview'      => $data['ai_overview'],
            'stats'            => $data['stats'],
            'results'          => $enrichedResults,
            'news'             => $data['news'],
            'people_also_ask'  => $data['people_also_ask'],
            'pagination'       => [
                'page'        => $data['page'],
                'per_page'    => 8,
                'total_items' => 40,
                'total_pages' => $data['total_pages'],
                'has_next'    => $data['page'] < $data['total_pages'],
                'has_prev'    => $data['page'] > 1,
            ],
        ], $warnings);

    case '/random':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/random.');
        }
        require_once __DIR__ . '/lib/lore.php';
        $type = isset($input['type']) ? strtolower(trim((string)$input['type'])) : null;
        if ($type !== null && $type !== '' && !in_array($type, fred_random_types(), true)) {
            api_error(400, $endpointLabel, 'INVALID_PARAMETER', "Invalid 'type' parameter.", [
                'parameter' => 'type',
                'allowed'   => fred_random_types(),
            ]);
        }
        $item = fred_get_random($type);
        $inc = array_merge([
            'queries_total'    => 1,
            'random_responses' => 1,
        ], fred_stats_detect_lore_increments($item['value'] ?? ''));
        fred_stats_increment(FRED_STATS_FILE, $inc, 'api');

        api_ok(200, $endpointLabel, $item);

    case '/quote':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/quote.');
        }
        require_once __DIR__ . '/lib/lore.php';
        $category = isset($input['category']) ? strtolower(trim((string)$input['category'])) : null;
        if ($category !== null && $category !== '' && !in_array($category, fred_lore_categories(), true)) {
            api_error(400, $endpointLabel, 'INVALID_PARAMETER', "Invalid 'category' parameter.", [
                'parameter' => 'category',
                'allowed'   => fred_lore_categories(),
            ]);
        }
        $author = isset($input['author']) ? (string)$input['author'] : null;
        $quote = fred_get_quote($category, $author);

        $inc = array_merge([
            'queries_total' => 1,
            'quotes_served' => 1,
        ], fred_stats_detect_lore_increments($quote['quote'] . ' ' . $quote['citation']));
        fred_stats_increment(FRED_STATS_FILE, $inc, 'api');

        api_ok(200, $endpointLabel, $quote);

    case '/fact':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/fact.');
        }
        require_once __DIR__ . '/lib/lore.php';
        $category = isset($input['category']) ? strtolower(trim((string)$input['category'])) : null;
        if ($category !== null && $category !== '' && !in_array($category, fred_lore_categories(), true)) {
            api_error(400, $endpointLabel, 'INVALID_PARAMETER', "Invalid 'category' parameter.", [
                'parameter' => 'category',
                'allowed'   => fred_lore_categories(),
            ]);
        }
        $fact = fred_get_fact($category);

        $inc = array_merge([
            'queries_total' => 1,
            'facts_served'  => 1,
        ], fred_stats_detect_lore_increments($fact['fact'] . ' ' . $fact['authority'] . ' ' . $fact['doctrine']));
        fred_stats_increment(FRED_STATS_FILE, $inc, 'api');

        api_ok(200, $endpointLabel, $fact);

    case '/lore':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/lore.');
        }
        require_once __DIR__ . '/lib/lore.php';
        $id = isset($input['id']) ? trim((string)$input['id']) : null;
        $category = isset($input['category']) ? strtolower(trim((string)$input['category'])) : null;
        if ($category !== null && $category !== '' && !in_array($category, fred_lore_categories(), true)) {
            api_error(400, $endpointLabel, 'INVALID_PARAMETER', "Invalid 'category' parameter.", [
                'parameter' => 'category',
                'allowed'   => fred_lore_categories(),
            ]);
        }
        $entry = fred_get_lore($id, $category);
        if ($entry === null) {
            api_error(404, $endpointLabel, 'LORE_NOT_FOUND', 'No canonical lore entry matched the requested id or category.');
        }

        $inc = array_merge([
            'queries_total' => 1,
        ], fred_stats_detect_lore_increments($entry['title'] . ' ' . $entry['content'] . ' ' . $entry['authority']));
        fred_stats_increment(FRED_STATS_FILE, $inc, 'api');

        api_ok(200, $endpointLabel, $entry);

    case '/motto':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/motto.');
        }
        fred_stats_increment(FRED_STATS_FILE, [
            'queries_total' => 1,
            'freds_emitted' => 1,
        ], 'api');
        http_response_code(200);
        echo json_encode([
            'ok'   => true,
            'data' => [
                'motto' => 'Fred.',
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
        exit;

    case '/wiki':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/wiki.');
        }
        require_once __DIR__ . '/lib/wiki.php';
        $id    = isset($input['id']) ? (string)$input['id'] : null;
        $title = isset($input['title']) ? (string)$input['title'] : (isset($input['slug']) ? (string)$input['slug'] : null);
        if (($id === null || trim($id) === '') && ($title === null || trim($title) === '')) {
            api_error(400, $endpointLabel, 'MISSING_PARAMETER', "Provide 'id', 'title', or 'slug' to look up a FredWiki article.");
        }
        $article = wiki_find_article(FRED_WIKI_DIR, $id, $title);
        if (!$article) {
            api_error(404, $endpointLabel, 'ARTICLE_NOT_FOUND', 'No FredWiki article matched the requested identifier.');
        }
        $article['url'] = 'https://wiki.everythingisnamedfred.com/' . ($article['slug'] ?? $article['article_id']);
        fred_stats_increment(FRED_STATS_FILE, array_merge([
            'queries_total' => 1,
        ], fred_stats_detect_lore_increments($article['title'] . ' ' . $article['summary'])), 'api');
        api_ok(200, $endpointLabel, $article);

    case '/wiki/random':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/wiki/random.');
        }
        require_once __DIR__ . '/lib/wiki.php';
        $article = wiki_random_article(FRED_WIKI_DIR);
        if (!$article) {
            api_error(404, $endpointLabel, 'ARTICLE_NOT_FOUND', 'No FredWiki articles are available.');
        }
        $article['url'] = 'https://wiki.everythingisnamedfred.com/' . ($article['slug'] ?? $article['article_id']);
        fred_stats_increment(FRED_STATS_FILE, [
            'queries_total'    => 1,
            'random_responses' => 1,
        ], 'api');
        api_ok(200, $endpointLabel, $article);

    case '/wiki/search':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/wiki/search.');
        }
        require_once __DIR__ . '/lib/wiki.php';
        $q   = (string)($input['q'] ?? $input['query'] ?? '');
        $cat = isset($input['category']) ? (string)$input['category'] : null;
        $matches = wiki_search_articles(FRED_WIKI_DIR, $q, $cat);
        $formatted = array_map(function ($a) {
            return [
                'article_id' => $a['article_id'],
                'slug'       => $a['slug'] ?? $a['article_id'],
                'title'      => $a['title'],
                'category'   => $a['category'],
                'summary'    => $a['summary'],
                'authority'  => $a['authority'],
                'url'        => 'https://wiki.everythingisnamedfred.com/' . ($a['slug'] ?? $a['article_id']),
            ];
        }, $matches);
        fred_stats_increment(FRED_STATS_FILE, [
            'queries_total'  => 1,
            'search_queries' => 1,
        ], 'api');
        api_ok(200, $endpointLabel, [
            'query'   => $q,
            'count'   => count($formatted),
            'results' => $formatted,
        ]);

    case '/jaf':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf.');
        }
        require_once __DIR__ . '/lib/jaf.php';
        $overview = fred_jaf_overview();
        if (!$overview) {
            api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
        }
        fred_stats_increment(FRED_STATS_FILE, ['queries_total' => 1], 'api');
        $overview['endpoints'] = [
            '/v1/jaf/search?q=',
            '/v1/jaf/article/{doi}',
            '/v1/jaf/volume/{volume}',
            '/v1/jaf/author/{author}',
            '/v1/jaf/latest',
            '/v1/jaf/random',
            '/v1/jaf/stats',
        ];
        api_ok(200, $endpointLabel, $overview);

    case '/jaf/search':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf/search.');
        }
        require_once __DIR__ . '/lib/jaf.php';
        $q = trim((string)($input['q'] ?? $input['query'] ?? ''));
        $page = max(1, (int)($input['page'] ?? $input['p'] ?? 1));
        $perPage = max(1, min(25, (int)($input['per_page'] ?? 10)));
        $res = fred_jaf_search_paginated($q, [
            'volume'    => $input['volume'] ?? '',
            'year'      => $input['year'] ?? '',
            'author'    => $input['author'] ?? '',
            'type'      => $input['type'] ?? '',
            'tier'      => $input['tier'] ?? '',
            'full_only' => !empty($input['full_only']),
        ], $page, $perPage);
        if (!$res) {
            api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
        }
        fred_stats_increment(FRED_STATS_FILE, [
            'queries_total'  => 1,
            'search_queries' => 1,
        ], 'api');
        api_ok(200, $endpointLabel, $res['data'], $res['warnings'] ?? []);

    case '/jaf/latest':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf/latest.');
        }
        require_once __DIR__ . '/lib/jaf.php';
        $latest = fred_jaf_latest();
        if (!$latest) {
            api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
        }
        fred_stats_increment(FRED_STATS_FILE, ['queries_total' => 1], 'api');
        api_ok(200, $endpointLabel, $latest);

    case '/jaf/random':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf/random.');
        }
        require_once __DIR__ . '/lib/jaf.php';
        $fullOnly = !empty($input['full_only']);
        $art = fred_jaf_random($fullOnly);
        if (!$art) {
            if (fred_jaf_upstream_failed()) {
                api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
            }
            api_error(404, $endpointLabel, 'ARTICLE_NOT_FOUND', 'No JAF records matched the requested criteria.');
        }
        fred_stats_increment(FRED_STATS_FILE, [
            'queries_total'    => 1,
            'random_responses' => 1,
        ], 'api');
        api_ok(200, $endpointLabel, $art);

    case '/jaf/stats':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf/stats.');
        }
        require_once __DIR__ . '/lib/jaf.php';
        $stats = fred_jaf_stats();
        if (!$stats) {
            api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
        }
        fred_stats_increment(FRED_STATS_FILE, ['queries_total' => 1], 'api');
        api_ok(200, $endpointLabel, $stats);

    case '/jaf/article':
        if ($method !== 'GET') {
            api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf/article.');
        }
        require_once __DIR__ . '/lib/jaf.php';
        $doi = (string)($input['doi'] ?? '');
        $slug = (string)($input['slug'] ?? '');
        if (trim($doi) === '' && trim($slug) === '') {
            api_error(400, $endpointLabel, 'MISSING_PARAMETER', "Provide a 'doi' or 'slug' parameter, or use /v1/jaf/article/{doi}.");
        }
        $art = trim($doi) !== '' ? fred_jaf_find_by_doi($doi) : fred_jaf_find_by_slug($slug);
        if (!$art) {
            if (fred_jaf_upstream_failed()) {
                api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
            }
            api_error(404, $endpointLabel, 'ARTICLE_NOT_FOUND', 'No JAF article matched the requested DOI or slug.');
        }
        fred_stats_increment(FRED_STATS_FILE, ['queries_total' => 1], 'api');
        api_ok(200, $endpointLabel, $art);

    case '/location':
    case '/geography':
    case '/institution':
    case '/monograph':
    case '/treaty':
    case '/timeline':
        http_response_code(501);
        echo json_encode([
            'ok'    => false,
            'error' => 'Not yet implemented',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
        exit;

    default:
        if (preg_match('#^/jaf/article/(.+)$#', $path, $jm)) {
            if ($method !== 'GET') {
                api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf/article/{doi}.');
            }
            require_once __DIR__ . '/lib/jaf.php';
            $ident = rawurldecode($jm[1]);
            $art = fred_jaf_find_by_doi($ident);
            if (!$art && !fred_jaf_upstream_failed()) {
                $art = fred_jaf_find_by_slug($ident);
            }
            if (!$art) {
                if (fred_jaf_upstream_failed()) {
                    api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
                }
                api_error(404, $endpointLabel, 'ARTICLE_NOT_FOUND', 'No JAF article matched the requested DOI or slug.', ['identifier' => $ident]);
            }
            fred_stats_increment(FRED_STATS_FILE, ['queries_total' => 1], 'api');
            api_ok(200, $endpointLabel, $art);
        }
        if (preg_match('#^/jaf/volume/([0-9]+)$#', $path, $jm)) {
            if ($method !== 'GET') {
                api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf/volume/{volume}.');
            }
            require_once __DIR__ . '/lib/jaf.php';
            $volData = fred_jaf_get_volume((int)$jm[1]);
            if (!$volData) {
                if (fred_jaf_upstream_failed()) {
                    api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
                }
                api_error(404, $endpointLabel, 'VOLUME_NOT_FOUND', 'Volume not found. Valid volumes span 1 (1978) through 49 (2026).', ['volume' => (int)$jm[1]]);
            }
            fred_stats_increment(FRED_STATS_FILE, ['queries_total' => 1], 'api');
            api_ok(200, $endpointLabel, $volData);
        }
        if (preg_match('#^/jaf/author/(.+)$#', $path, $jm)) {
            if ($method !== 'GET') {
                api_error(405, $endpointLabel, 'METHOD_NOT_ALLOWED', 'Only GET is supported on /v1/jaf/author/{author}.');
            }
            require_once __DIR__ . '/lib/jaf.php';
            $authorName = rawurldecode($jm[1]);
            $authorData = fred_jaf_get_author($authorName);
            if (!$authorData) {
                if (fred_jaf_upstream_failed()) {
                    api_error(503, $endpointLabel, 'JAF_UPSTREAM_UNAVAILABLE', 'Unable to reach jaf.everythingisnamedfred.com.');
                }
                api_error(404, $endpointLabel, 'AUTHOR_NOT_FOUND', 'No JAF publications matched the requested author.', ['author' => $authorName]);
            }
            fred_stats_increment(FRED_STATS_FILE, ['queries_total' => 1], 'api');
            api_ok(200, $endpointLabel, $authorData);
        }
        api_error(
            404,
            $endpointLabel,
            'NOT_FOUND',
            'Endpoint not found. Per Fred Institute Circular 12-B, all valid routes resolve to Fred.',
            [],
            [],
            [
                'suggestion' => [
                    'endpoint'    => '/v1/fred',
                    'description' => 'Canonical Fred response',
                ],
            ]
        );
}
