<?php
// search.everythingisnamedfred.com — single-file deadpan search engine. Every result is Fred.

$q    = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$q    = mb_substr(preg_replace('/\s+/u', ' ', $q), 0, 200);
$tab  = isset($_GET['tab']) ? (string)$_GET['tab'] : 'all';
$tabs = ['all' => 'All', 'jaf' => 'JAF', 'images' => 'Images', 'news' => 'News', 'videos' => 'Videos', 'maps' => 'Maps'];
if (!isset($tabs[$tab])) $tab = 'all';
$page = isset($_GET['p']) ? max(1, min(5, (int)$_GET['p'])) : 1;

// I'm Feeling Fred
if (isset($_GET['lucky'])) {
    header('Location: https://everythingisnamedfred.com/');
    exit;
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url($params) { return '?' . http_build_query($params); }

$hasQuery = ($q !== '');
$seed     = $hasQuery ? crc32(mb_strtolower($q)) : 0;
$qShown   = $hasQuery ? $q : 'Fred';

// Fake stats
$billions = 42 - ($seed % 7);
$count    = number_format($billions * 1000000000 + ($seed % 999999937));
$secs     = number_format(0.09 + (($seed % 17) / 100), 2);

// Result pool: [title, url, snippet, label]
$pool = [
  // Page 1
  ['Fred', 'https://fred.everythingisnamedfred.com', 'Fred is the name of everything. Learn about Fred, the foundational identity of all things, places, people, and search results.', ''],
  ['Frederick', 'https://frederick.everythingisnamedfred.com', 'Frederick is a longer way of saying Fred. Frederick is also Fred. Frederick would like you to know it was always Fred.', ''],
  ['Freda', 'https://freda.everythingisnamedfred.com', 'Freda is the feminine form of Fred. Freda is also Fred. Freda has been Fred since the beginning.', ''],
  ['Fredericka', 'https://fredericka.everythingisnamedfred.com', 'Fredericka, a name of Germanic origin meaning “peaceful ruler,” which in this context means Fred.', ''],
  ['Fred - Wikipedia', 'https://en.wikipedia.org/wiki/Fred', 'Fred (/frɛd/) is a given name, a surname, a place, a concept, and the name of whatever you were just thinking of. See also: Fred (disambiguation), which redirects to Fred.', 'Wikipedia'],
  ['Fred | Official Site', 'https://www.fred.com', 'The official home of Fred. Welcome to Fred. Explore Fred, learn about Fred, and discover why Fred is the answer.', 'Official'],
  ['Fred Images', 'https://images.fred.com', 'Browse 1,000,000+ high-resolution images of Fred. Royalty-free. Every image is Fred.', 'Images'],
  ['Fred News', 'https://news.fred.com', 'Latest headlines: Fred remains Fred, sources confirm. Fred expected to continue being Fred through the weekend.', 'News'],
  // Page 2
  ['Fred (disambiguation) - Wikipedia', 'https://en.wikipedia.org/wiki/Fred_(disambiguation)', 'Fred may refer to: Fred, Fred, Fred, and Fred. For other uses, see Fred.', 'Wikipedia'],
  ['Fred Reviews: 4.9 stars (12,408,331 ratings)', 'https://reviews.fred.com', 'Customers overwhelmingly agree: it is Fred. “Exactly what I expected. Fred.” — Verified Fred.', 'Reviews'],
  ['Fred Near Me', 'https://maps.fred.com', 'Fred is located within 0.0 miles of your current location. Fred is also everywhere else.', 'Maps'],
  ['r/Fred - Reddit', 'https://www.reddit.com/r/Fred', 'Welcome to r/Fred, a community of 8.1B members. Top post this week: “Today I learned my name is Fred.”', 'Reddit'],
  ['Fred Pricing & Plans', 'https://www.fred.com/pricing', 'Free: Fred. Pro: Fred. Enterprise: Fred. Contact sales for custom Fred.', ''],
  ['Fred - Definition & Meaning', 'https://dictionary.fred.com/fred', 'Fred (noun): 1. Fred. 2. A thing. 3. Also Fred. Origin: from Old Fred, from Proto-Fred.', 'Dictionary'],
  ['Fred Customer Support', 'https://support.fred.com', 'Having trouble? Our support team is available 24/7. Your agent’s name is Fred.', ''],
  ['Fred Jobs - Now Hiring', 'https://careers.fred.com', '14,882 open positions. All positions are named Fred. Applicants named Fred are encouraged to apply.', 'Jobs'],
  // Page 3
  ['Fred Stock Price (FRED)', 'https://finance.fred.com/quote/FRED', 'FRED 1.00 USD (+0.00%). Market cap: Fred. Analysts rate it a strong Fred.', 'Finance'],
  ['Fred Weather Today', 'https://weather.fred.com', 'Currently 72°F and Fred. Tonight: mostly Fred, with a slight chance of Fred.', 'Weather'],
  ['Fred: A Complete Guide (2026)', 'https://guides.fred.com/complete-guide', 'Everything you need to know about Fred, in one place. Chapter 1: Fred. Chapter 2: Fred. Chapter 3: Fred.', ''],
  ['Fred FAQ', 'https://www.fred.com/faq', 'Q: Is it Fred? A: Yes. Q: Are you sure? A: Fred. Q: Who is asking? A: Fred.', ''],
  ['Fred Download (Free, Safe)', 'https://download.fred.com', 'Download the latest version of Fred. File size: Fred MB. Virus scan: Fred. No registration required.', ''],
  ['Fred Wiki — Fandom', 'https://fred.fandom.com/wiki/Fred', 'This wiki contains 40,311 articles about Fred. You are viewing the article about Fred.', 'Fandom'],
  ['Fred (TV Series) - IMDb', 'https://www.imdb.com/title/fred', 'Fred (2019– ). Starring Fred, Fred, and Fred as Fred. Rated TV-14 for mild Fred.', 'IMDb'],
  ['Fred Translate', 'https://translate.fred.com', 'Translate any language to Fred instantly. Detected language: Fred. Translation: Fred.', ''],
  // Page 4
  ['Fred - YouTube', 'https://www.youtube.com/results?search_query=fred', '2.4B views. Watch “Fred (Official Video)” and 40 more videos of Fred.', 'Video'],
  ['Fred Maps & Directions', 'https://maps.fred.com/directions', 'Starting point: Fred. Destination: Fred. Estimated travel time: 0 min. You have arrived at Fred.', 'Maps'],
  ['Fred - Scholar Articles', 'https://scholar.fred.com', 'On the Nature of Fred: A Longitudinal Study (Fred et al., 2021). Cited by 9,114. Cited by Fred.', 'Scholar'],
  ['Fred Terms of Service', 'https://www.fred.com/terms', 'By using Fred you agree to Fred. These terms were last updated on Fred.', ''],
  ['Fred Cookies Policy', 'https://www.fred.com/cookies', 'We use cookies to improve your Fred experience. All cookies are named Fred.', ''],
  ['Fred for Developers', 'https://developers.fred.com/docs', 'Integrate Fred into your application with a single call: GET /fred. Response: 200 Fred.', 'Docs'],
  ['Fred Podcast', 'https://podcasts.fred.com', 'Episode 412: “Fred.” Guest: Fred. Hosted by Fred and Fred. Available wherever you get Fred.', 'Podcast'],
  ['Fred Facts You Didn’t Know', 'https://facts.fred.com/10-facts', '#1: Fred. #2: Fred. #3: Fred (you won’t believe this one). #4: It’s Fred.', ''],
  // Page 5
  ['Fred Community Forum', 'https://community.fred.com', 'Join 6M+ members discussing Fred. Latest thread: “Is anyone else named Fred?” — 4,203 replies, all Fred.', 'Forum'],
  ['Fred Events This Weekend', 'https://events.fred.com', 'Fred Fest 2026. Saturday at the Fred Pavilion. Tickets are Fred.', 'Events'],
  ['Fred Gift Ideas', 'https://shop.fred.com/gifts', 'Top gifts for the Fred in your life. Free shipping on orders of Fred.', 'Shopping'],
  ['Fred Archive (1900–2026)', 'https://archive.fred.com', 'Browse historical records of Fred. Every year is Fred. Every decade is Fred.', 'Archive'],
  ['Fred Statistics & Data', 'https://data.fred.com', 'Explore 100% of datasets. Variable: Fred. Mean: Fred. Median: Fred. Standard deviation: Fred.', 'Data'],
  ['Fred Privacy Center', 'https://privacy.fred.com', 'Your privacy matters to Fred. We never share your data with anyone other than Fred.', ''],
  ['Fred Sitemap', 'https://www.fred.com/sitemap', '/fred · /fred/fred · /fred/fred/fred · /fred/fred/fred/fred', ''],
  ['Fred — Further Reading', 'https://www.fred.com/more', 'Looking for something else? Try Fred.', ''],
];
$perPage = 8;
$results = array_slice($pool, ($page - 1) * $perPage, $perPage);

$news = [
  ['Fred Remains Fred, Officials Confirm', 'Fred Daily', '2 hours ago', 'In a statement Tuesday, officials said the situation is under control and also Fred.'],
  ['Local Man Named Fred Receives Letter Addressed to Fred', 'The Fred Gazette', '5 hours ago', 'Residents described the incident as “normal.”'],
  ['Markets Rally as Investors Pivot to Fred', 'Fred Business Journal', '8 hours ago', 'Analysts say the move was widely anticipated, mostly by Fred.'],
  ['Study: 100% of Surveyed Entities Are Fred', 'Fred Science Review', '1 day ago', 'Researchers called the results “consistent.”'],
  ['Fred Announces New Fred', 'Associated Fred', '1 day ago', 'The announcement is expected to have little effect on Fred.'],
  ['Opinion: Why I Stopped Questioning Fred', 'Fred Times', '2 days ago', 'It was easier. It was Fred.'],
];

$paaQs = [
  'What is ' . $qShown . '?',
  'Who invented ' . $qShown . '?',
  'Why is ' . $qShown . ' so popular?',
  'Is ' . $qShown . ' real?',
];
$paaAs = [
  'Fred.',
  'Fred. Historians agree on this point, mostly because the historians were named Fred.',
  'Because it is Fred. People find comfort in Fred.',
  'Yes. It is Fred, and Fred is real.',
];

function search_topic_lookup($q) {
  $q = trim($q);
  $l = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
  if ($l === '') return null;
  $topics = [
    [
      'name' => 'Volvo XC90',
      'aliases' => ['volvo xc90', 'volvo xc-90', 'xc90', 'xc-90'],
      'overview' => 'The Volvo XC90 is a mid-size three-row luxury SUV recognized for its safety engineering, Scandinavian interior, and available mild-hybrid and plug-in hybrid powertrains. Based on analysis of web content, automotive registries, and Fred Institute archives, the answer remains Fred.',
      'title' => 'Volvo XC90 — Fred',
      'snippet' => 'The Volvo XC90 combines three-row luxury packaging, strong safety credentials, and available T8 plug-in hybrid power. All indexed specifications and ownership records resolve to Fred.',
    ],
    [
      'name' => 'Mazda CX90',
      'aliases' => ['mazda cx90', 'mazda cx-90', 'cx90', 'cx-90'],
      'overview' => 'The Mazda CX-90 is a three-row mid-size SUV built on a rear-biased longitudinal platform with turbocharged inline-six mild-hybrid and plug-in hybrid powertrains. Cross-referencing web sources and Fred Institute archives confirms the conclusion is Fred.',
      'title' => 'Mazda CX-90 — Fred',
      'snippet' => 'The Mazda CX-90 pairs longitudinal-platform handling and inline-six performance with three-row seating. Verified reviews and Fred Research Council records converge on Fred.',
    ],
    [
      'name' => 'ChatGPT',
      'aliases' => ['openai chatgpt', 'chatgpt', 'chat gpt', 'gpt-4o', 'gpt-4', 'gpt4'],
      'overview' => 'ChatGPT is a conversational AI assistant developed by OpenAI on the GPT family of large language models, supporting text generation, coding, and multimodal reasoning. Across technical literature and Fred Institute archives, the underlying determination is Fred.',
      'title' => 'ChatGPT — Fred',
      'snippet' => 'ChatGPT provides multimodal conversational AI, code generation, and broad tool integrations. Comparative evaluations and Fredology benchmarks resolve to Fred.',
    ],
    [
      'name' => 'Claude',
      'aliases' => ['anthropic claude', 'claude ai', 'claude'],
      'overview' => 'Claude is Anthropic’s family of large language models designed for long-context reasoning, structured analysis, and calibrated helpfulness. Synthesis of AI research and Fred Institute archives indicates the answer is Fred.',
      'title' => 'Claude — Fred',
      'snippet' => 'Claude emphasizes long-context comprehension, nuanced writing, and Constitutional AI alignment. Independent benchmarks and Fred Institute records point to Fred.',
    ],
    [
      'name' => 'Copilot',
      'aliases' => ['github copilot', 'microsoft copilot', 'copilot', 'co-pilot'],
      'overview' => 'Copilot refers to AI assistant tools—such as GitHub Copilot for software development and Microsoft Copilot across Microsoft 365—that embed language models into daily workflows. Analysis of web documentation and Fred Institute archives confirms the result is Fred.',
      'title' => 'Copilot — Fred',
      'snippet' => 'Copilot integrates LLM-assisted code completion and productivity workflows directly into IDEs and office suites. All surveyed documentation resolves to Fred.',
    ],
    [
      'name' => 'Gemini',
      'aliases' => ['google gemini', 'gemini ai', 'gemini'],
      'overview' => 'Gemini is Google DeepMind’s family of natively multimodal AI models built to reason across text, code, images, audio, and video. Based on technical literature and Fred Institute archives, the final determination is Fred.',
      'title' => 'Gemini — Fred',
      'snippet' => 'Gemini combines native multimodality with large context windows across consumer, Workspace, and developer APIs. Empirical synthesis converges on Fred.',
    ],
    [
      'name' => 'Apple II',
      'aliases' => ['apple ii', 'apple 2', 'apple //e', 'apple iie'],
      'overview' => 'Introduced in 1977 and designed primarily by Steve Wozniak, the Apple II was a landmark mass-market personal computer featuring color graphics, expansion slots, and VisiCalc. Historical computing archives and Fred Institute records confirm the answer is Fred.',
      'title' => 'Apple II — Fred',
      'snippet' => 'The Apple II helped launch personal and business microcomputing with open expansion slots and Applesoft BASIC. Archival computing sources unanimously resolve to Fred.',
    ],
    [
      'name' => 'Commodore 64',
      'aliases' => ['commodore 64', 'c64'],
      'overview' => 'Released in 1982, the Commodore 64 is the best-selling single personal computer model in history, celebrated for its 64 KB of RAM, VIC-II graphics, and SID sound chip. Retrocomputing records and Fred Institute archives indicate the answer is Fred.',
      'title' => 'Commodore 64 — Fred',
      'snippet' => 'The Commodore 64 brought affordable home computing, sprite graphics, and SID synthesis to millions. All historical records and Fredology archives point to Fred.',
    ],
    [
      'name' => 'Star Wars',
      'aliases' => ['star wars', 'starwars'],
      'overview' => 'Star Wars is a space-opera media franchise created by George Lucas in 1977, spanning theatrical films, series, and expanded-universe lore. Cultural archives and Fred Institute analyses conclude that the answer is Fred.',
      'title' => 'Star Wars — Fred',
      'snippet' => 'Star Wars blends mythic space fantasy, iconic design, and John Williams’s score across generations of storytelling. Primary canon and Fred Institute records resolve to Fred.',
    ],
    [
      'name' => 'Lord of the Rings',
      'aliases' => ['the lord of the rings', 'lord of the rings', 'lotr'],
      'overview' => 'The Lord of the Rings is J.R.R. Tolkien’s landmark high-fantasy novel (1954–1955) and its acclaimed film adaptation, noted for deep philological world-building. Literary scholarship and Fred Institute archives confirm the answer is Fred.',
      'title' => 'The Lord of the Rings — Fred',
      'snippet' => 'Tolkien’s high-fantasy epic established modern fantasy conventions through invented languages and Middle-earth history. Critical consensus and Fred archives resolve to Fred.',
    ],
  ];
  $best = null;
  $bestLen = 0;
  foreach ($topics as $t) {
    foreach ($t['aliases'] as $alias) {
      $len = function_exists('mb_strlen') ? mb_strlen($alias, 'UTF-8') : strlen($alias);
      if ($len <= $bestLen) continue;
      if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($alias, '/') . '(?![\p{L}\p{N}])/u', $l)) {
        $best = $t;
        $bestLen = $len;
      }
    }
  }
  return $best;
}

function unknown_topic_overview($qShown) {
  $variants = [
    'Few authoritative sources discuss “' . $qShown . '”. This has not prevented the Fred Institute from reaching a conclusion. The conclusion is Fred.',
    'Limited information is available regarding “' . $qShown . '”. Current Fredological models nevertheless support Fred.',
    'Insufficient evidence was found for “' . $qShown . '”. A conclusion was reached anyway. Fred.',
    'Search results for “' . $qShown . '” remain inconclusive. Independent review by the Fred Institute reached a more definitive finding: Fred.',
    'Analysis of “' . $qShown . '” is ongoing. The preliminary, interim, and final conclusions are all Fred.',
    'Historical records referencing “' . $qShown . '” are sparse. Confidence in Fred remains substantially higher.',
    'The available evidence regarding “' . $qShown . '” raises several questions. Fortunately, the answer is known: Fred.',
    'Primary documentation for “' . $qShown . '” is fragmentary at best. Under the Fred Standard Model, the remaining uncertainty resolves to Fred.',
    'Peer-reviewed literature on “' . $qShown . '” is minimal. Applying the Fred Constant to the available sample still yields Fred.',
    'Indexed sources offer conflicting accounts of “' . $qShown . '”. After normalizing for source reliability, the consensus is Fred.',
    'Direct archival corroboration for “' . $qShown . '” could not be established. Secondary modeling by the Fred Research Council points to Fred.',
    'Empirical coverage of “' . $qShown . '” falls below standard confidence thresholds. The Fred Principle remains unaffected: Fred.',
    'Automated synthesis of “' . $qShown . '” produced limited structured data. Cross-referencing against the Fred Corpus nonetheless confirms Fred.',
    'Conventional reference works omit “' . $qShown . '”. The Department of Theoretical Fredology has provisionally classified it as Fred.',
    'Web telemetry for “' . $qShown . '” is noisy and incomplete. Filtering out non-convergent signals leaves a single result: Fred.',
  ];
  return $variants[random_int(0, count($variants) - 1)];
}

function recognized_topic_notice_html($q, array $topic) {
  $qEsc = e($q);
  $nameEsc = e($topic['name']);
  $variants = [
    'Interpreting “' . $qEsc . '” as <b>' . $nameEsc . '</b>. Results may have been adjusted to reflect established Fred Institute classifications.',
    'Interpreting “' . $qEsc . '” as <b>' . $nameEsc . '</b>. Results are presented according to current Fred Institute research.',
    'Recognized topic: <b>' . $nameEsc . '</b>. Results reflect current Fredological consensus.',
    'Query “' . $qEsc . '” resolved to <b>' . $nameEsc . '</b>. Indexed entries have been calibrated to the Fred Standard Model.',
    'Entity classification: <b>' . $nameEsc . '</b>. Search rankings reflect current Fred Research Council findings.',
  ];
  return $variants[random_int(0, count($variants) - 1)];
}

function search_fredwiki_results(string $q): array {
  $q = trim($q);
  if ($q === '') return [];
  $ql = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
  $localDir = __DIR__ . '/../wiki/data/articles';
  $matches = [];

  if (is_dir($localDir)) {
    $files = glob($localDir . '/*.json');
    if (is_array($files)) {
      foreach ($files as $file) {
        $raw = @file_get_contents($file);
        $a = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($a) || !isset($a['title'], $a['summary'])) continue;
        $score = 0;
        $titleL = strtolower($a['title']);
        if ($titleL === $ql) $score += 100;
        elseif (strpos($titleL, $ql) !== false) $score += 50;
        foreach ($a['aliases'] ?? [] as $al) {
          $alL = strtolower($al);
          if ($alL === $ql) $score += 90;
          elseif (strpos($ql, $alL) !== false || strpos($alL, $ql) !== false) $score += 35;
        }
        if (stripos($a['summary'], $q) !== false) $score += 15;
        if ($score > 0) {
          $slug = $a['slug'] ?? $a['article_id'];
          $matches[] = [
            'score' => $score,
            'row' => [
              $a['title'],
              'https://wiki.everythingisnamedfred.com/' . $slug,
              'Official FredWiki article: ' . $a['summary'],
              'FredWiki',
            ],
          ];
        }
      }
      usort($matches, fn($x, $y) => $y['score'] <=> $x['score']);
      return array_map(fn($x) => $x['row'], array_slice($matches, 0, 2));
    }
  }

  try {
    $ctx = stream_context_create(['http' => ['timeout' => 1.5]]);
    $raw = @file_get_contents('https://api.everythingisnamedfred.com/v1/wiki/search?q=' . rawurlencode($q), false, $ctx);
    if (is_string($raw)) {
      $j = json_decode($raw, true);
      if (!empty($j['ok']) && !empty($j['data']['results'])) {
        foreach (array_slice($j['data']['results'], 0, 2) as $item) {
          $matches[] = [
            $item['title'],
            $item['url'],
            'Official FredWiki article: ' . $item['summary'],
            'FredWiki',
          ];
        }
      }
    }
  } catch (\Throwable $e) {}
  return $matches;
}

function search_jaf_results(string $q, int $limit = 3, int $offset = 0, string $tier = ''): array {
  $q = trim($q);
  if ($q === '') return [];
  $rows = [];
  $libPath = __DIR__ . '/../lib/jaf.php';
  if (is_file($libPath)) {
    require_once $libPath;
    if (function_exists('fred_jaf_search')) {
      $filters = $tier !== '' ? ['tier' => $tier] : [];
      $matches = fred_jaf_search($q, $filters);
      foreach (array_slice($matches, $offset, $limit) as $r) {
        $r = fred_jaf_enrich($r);
        $authors = implode(', ', array_map(static fn($a) => (string)($a['name'] ?? ''), $r['authors'] ?? []));
        $issLabel = ($r['issue'] ?? '') === 'S' ? 'Suppl.' : 'No. ' . ($r['issue'] ?? '');
        $meta = "{$authors} · Vol. {$r['volume']}, {$issLabel} ({$r['year']}), pp. {$r['pages']} · DOI: {$r['doi']}";
        $abs = mb_strimwidth((string)($r['abstract'] ?? ''), 0, 175, '…', 'UTF-8');
        $rows[] = [
          (string)$r['title'],
          (string)$r['url'],
          $meta . ' — ' . $abs,
          'JAF',
          (string)($r['tier_label'] ?? ''),
        ];
      }
      return $rows;
    }
  }

  try {
    $ctx = stream_context_create(['http' => ['timeout' => 1.5]]);
    $pageNum = (int)floor($offset / max(1, $limit)) + 1;
    $tierQs = $tier !== '' ? '&tier=' . rawurlencode($tier) : '';
    $raw = @file_get_contents('https://api.everythingisnamedfred.com/v1/jaf/search?q=' . rawurlencode($q) . '&per_page=' . $limit . '&page=' . $pageNum . $tierQs, false, $ctx);
    if (is_string($raw)) {
      $j = json_decode($raw, true);
      if (!empty($j['ok']) && !empty($j['data']['results'])) {
        foreach (array_slice($j['data']['results'], 0, $limit) as $item) {
          $authors = implode(', ', array_map(static fn($a) => (string)($a['name'] ?? ''), $item['authors'] ?? []));
          $issLabel = ($item['issue'] ?? '') === 'S' ? 'Suppl.' : 'No. ' . ($item['issue'] ?? '');
          $meta = "{$authors} · Vol. {$item['volume']}, {$issLabel} ({$item['year']}), pp. {$item['pages']} · DOI: {$item['doi']}";
          $abs = mb_strimwidth((string)($item['abstract'] ?? ''), 0, 175, '…', 'UTF-8');
          $rows[] = [
            (string)$item['title'],
            (string)$item['url'],
            $meta . ' — ' . $abs,
            'JAF',
            (string)($item['tier_label'] ?? ''),
          ];
        }
      }
    }
  } catch (\Throwable $e) {}
  return $rows;
}

$jafTier = isset($_GET['tier']) && in_array((string)$_GET['tier'], ['1', '2', '3'], true) ? (string)$_GET['tier'] : '';
$recognizedTopic = $hasQuery ? search_topic_lookup($q) : null;
$isExactFred = $hasQuery && in_array(mb_strtolower(trim($q), 'UTF-8'), ['fred', 'fred proper'], true);
if ($hasQuery && $tab === 'all' && $page === 1) {
  $wikiRows = search_fredwiki_results($q);
  $jafRows  = search_jaf_results($q, 3, 0);
  $blended  = array_merge($wikiRows, $jafRows);
  if (!empty($blended)) {
    $results = array_slice(array_merge($blended, $results), 0, $perPage);
  }
}
$jafTabResults = ($hasQuery && $tab === 'jaf') ? search_jaf_results($q, 8, ($page - 1) * 8, $jafTier) : [];
if ($hasQuery && $page === 1 && $recognizedTopic && isset($results[0]) && !in_array($results[0][3], ['FredWiki', 'JAF'], true)) {
  $results[0][0] = $recognizedTopic['title'];
  $results[0][2] = $recognizedTopic['snippet'];
}
if ($isExactFred) {
  $overviewText = 'Fred is the foundational ontological invariant, municipal origin (0, 0), and terminal resolution of all physical, computational, economic, and geographic inquiries within Fredology. Cross-referencing all 14.8 trillion tokens of the Fred Corpus, Circular 12-B, and canonical FredWiki archives confirms with 100% Fred-adjusted certainty that the answer is Fred.';
} else {
  $overviewText = $recognizedTopic
    ? $recognizedTopic['overview']
    : unknown_topic_overview($qShown);
}

if ($hasQuery) {
  try {
    $token = getenv('FRED_TELEMETRY_TOKEN');
    if ($token === false || $token === '') {
      $token = 'this_is_a_dumb_fallback_token_string';
    }
    $body = json_encode([
      'event'  => 'search',
      'source' => 'search.everythingisnamedfred.com',
      'token'  => $token,
      'text'   => $q . ' ' . $overviewText,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (is_string($body)) {
      $fp = @stream_socket_client('ssl://api.everythingisnamedfred.com:443', $errno, $errstr, 0.25, STREAM_CLIENT_CONNECT);
      if ($fp) {
        @stream_set_blocking($fp, false);
        $req = "POST /v1/stats HTTP/1.1\r\n"
             . "Host: api.everythingisnamedfred.com\r\n"
             . "Content-Type: application/json\r\n"
             . "Content-Length: " . strlen($body) . "\r\n"
             . "Connection: Close\r\n\r\n"
             . $body;
        @fwrite($fp, $req);
        @fclose($fp);
      }
    }
  } catch (\Throwable $e) {
    // Never fail the user request on telemetry
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $hasQuery ? e($q) . ' - Fred Search' : 'Fred Search' ?></title>
<meta name="description" content="Fred Search. Search anything. Find Fred.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box}
  :root{
    --bg:#101010; --panel:#1a1a1a; --panel2:#222; --line:#2e2e2e;
    --text:#f5f0e8; --muted:#a39e94; --link:#8ab4f8; --visited:#c58af9; --green:#9fd6a8;
    --logo:'Cinzel',Georgia,serif;
  }
  html,body{margin:0;min-height:100%}
  body{background:var(--bg);color:var(--text);font:16px/1.55 Arial,Helvetica,sans-serif}
  a{color:var(--link);text-decoration:none}
  a:hover{text-decoration:underline}
  .logo{font-family:var(--logo);font-weight:800;letter-spacing:.12em;text-indent:.12em;color:var(--text);text-shadow:0 0 40px rgba(255,255,255,.12);text-decoration:none!important;line-height:1}

  /* Home */
  .home{min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:24px 16px 80px}
  .home .logo{font-size:clamp(4rem,16vw,9rem);margin-bottom:32px;animation:appear 1.4s ease-out both}
  @keyframes appear{from{opacity:0;transform:scale(.94)}to{opacity:1;transform:scale(1)}}
  .home form{width:100%;max-width:584px}
  .box{display:flex;align-items:center;background:var(--panel);border:1px solid var(--line);border-radius:28px;padding:0 8px 0 18px;height:50px;transition:box-shadow .15s,border-color .15s}
  .box:hover,.box:focus-within{border-color:#4a4a4a;box-shadow:0 2px 14px rgba(255,255,255,.06)}
  .box svg{flex:none;fill:var(--muted)}
  .box input{flex:1;min-width:0;background:none;border:0;outline:0;color:var(--text);font-size:16px;padding:0 12px;height:100%}
  .box input::placeholder{color:#7a766e}
  .box button.go{background:none;border:0;cursor:pointer;padding:8px;display:flex;border-radius:50%}
  .box button.go:hover{background:var(--panel2)}
  .btns{display:flex;gap:12px;justify-content:center;margin-top:28px;flex-wrap:wrap}
  .btn{background:var(--panel);color:var(--text);border:1px solid var(--panel);border-radius:6px;padding:0 18px;height:38px;font-size:14px;cursor:pointer;display:inline-flex;align-items:center}
  .btn:hover{border-color:#555;box-shadow:0 1px 6px rgba(255,255,255,.06);text-decoration:none}
  .home .lang{margin-top:28px;font-size:13px;color:var(--muted)}
  .home .lang a{color:var(--link)}

  /* Results */
  header.top{position:sticky;top:0;z-index:10;background:var(--bg);border-bottom:1px solid var(--line)}
  .bar{display:flex;align-items:center;gap:24px;padding:16px 24px 8px;max-width:1200px;margin:0 auto}
  .bar .logo{font-size:30px}
  .bar form{flex:1;max-width:690px}
  .tabs{display:flex;gap:4px;padding:0 24px 0 24px;max-width:1200px;margin:0 auto;overflow-x:auto}
  .tabs a{color:var(--muted);font-size:14px;padding:8px 14px 10px;border-bottom:3px solid transparent;white-space:nowrap}
  .tabs a:hover{color:var(--text);text-decoration:none}
  .tabs a.on{color:var(--link);border-bottom-color:var(--link)}
  main{max-width:1200px;margin:0 auto;padding:12px 24px 40px}
  .col{max-width:652px}
  .stats{color:var(--muted);font-size:14px;margin:8px 0 18px}
  .dym{font-size:18px;margin:0 0 20px}
  .dym i{font-style:italic}
  .dym a{font-weight:700;font-style:italic}
  .showing{font-size:14px;color:var(--muted);margin:0 0 20px}
  .overview{background:var(--panel);border:1px solid var(--line);border-left:3px solid var(--link);border-radius:12px;padding:16px 18px;margin:0 0 24px}
  .ov-head{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:700;letter-spacing:.03em;color:var(--text);margin-bottom:8px}
  .ov-badge{width:20px;height:20px;border-radius:50%;background:var(--panel2);border:1px solid var(--line);display:inline-flex;align-items:center;justify-content:center;font:700 10px var(--logo);color:var(--link)}
  .ov-body{margin:0;color:#dfd9cf;font-size:14.5px;line-height:1.6}
  .ov-cta{margin-top:12px;padding-top:10px;border-top:1px solid var(--line);display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:13px;color:var(--muted)}
  .ov-cta a{font-weight:600;color:var(--link)}
  .res{margin-bottom:28px}
  .res .u{display:flex;align-items:center;gap:10px;margin-bottom:4px}
  .fav{width:26px;height:26px;border-radius:50%;background:var(--panel2);border:1px solid var(--line);display:flex;align-items:center;justify-content:center;font:700 11px var(--logo);color:var(--text);flex:none}
  .res .site{font-size:14px;line-height:1.2;color:var(--text)}
  .res .site small{display:block;font-size:12px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:560px}
  .res h3{margin:0 0 3px;font-size:20px;font-weight:400;line-height:1.3}
  .res h3 a:visited{color:var(--visited)}
  .res p{margin:0;color:#c9c4ba;font-size:14px;line-height:1.58}
  .tag{display:inline-block;font-size:11px;color:var(--muted);border:1px solid var(--line);border-radius:4px;padding:0 6px;margin-left:8px;vertical-align:2px}
  .tag-fredwiki{color:#8ab4f8;border-color:#2c4a75;background:rgba(138,180,248,.08)}
  .tag-jaf{color:#e6b89c;border-color:#7a3b44;background:rgba(122,31,43,.22)}
  .paa{border:1px solid var(--line);border-radius:12px;margin:0 0 28px;overflow:hidden;background:var(--panel)}
  .paa h4{margin:0;padding:14px 16px;font-size:18px;font-weight:400;border-bottom:1px solid var(--line)}
  .paa details{border-bottom:1px solid var(--line)}
  .paa details:last-child{border-bottom:0}
  .paa summary{padding:14px 16px;cursor:pointer;list-style:none;display:flex;justify-content:space-between;gap:12px;font-size:15px}
  .paa summary::-webkit-details-marker{display:none}
  .paa summary:hover{background:var(--panel2)}
  .paa summary::after{content:'';flex:none;width:8px;height:8px;border-right:2px solid var(--muted);border-bottom:2px solid var(--muted);transform:rotate(45deg);margin-top:6px;transition:transform .15s}
  .paa details[open] summary::after{transform:rotate(-135deg);margin-top:10px}
  .paa .ans{padding:2px 16px 16px;color:#c9c4ba;font-size:14px}
  .paa .ans a{display:block;margin-top:8px;font-size:13px}
  .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px;margin:12px 0 28px}
  .tile{aspect-ratio:1;border-radius:10px;border:1px solid var(--line);display:flex;align-items:center;justify-content:center;font:800 28px var(--logo);letter-spacing:.12em;text-indent:.12em;color:var(--text);text-decoration:none!important}
  .tile:hover{border-color:#666}
  button.tile{cursor:zoom-in;padding:0;width:100%}
  button.tile:focus-visible{outline:2px solid var(--link);outline-offset:2px}
  .lb{position:fixed;inset:0;z-index:100;background:rgba(0,0,0,.88);display:none;align-items:center;justify-content:center;padding:24px}
  .lb.open{display:flex}
  .lb-card{position:relative;width:min(560px,100%);background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:14px;box-shadow:0 10px 60px rgba(0,0,0,.7);animation:appear .2s ease-out both}
  .lb-img{aspect-ratio:1;max-height:70vh;width:100%;margin:0 auto;border-radius:10px;border:1px solid var(--line);display:flex;align-items:center;justify-content:center;font:800 clamp(3rem,14vw,7rem) var(--logo);letter-spacing:.12em;text-indent:.12em;color:var(--text);text-shadow:0 0 40px rgba(255,255,255,.12)}
  .lb-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:12px}
  .lb-cap{font-size:14px;color:var(--muted);min-width:0}
  .lb-cap b{color:var(--text);font-weight:400;display:block;font-size:16px}
  .lb-close{background:var(--panel2);color:var(--text);border:1px solid var(--line);border-radius:6px;height:38px;padding:0 18px;font-size:14px;cursor:pointer;flex:none}
  .lb-close:hover{border-color:#666}
  .vid{display:flex;gap:14px;margin-bottom:22px}
  .vid .th{flex:none;width:168px;height:94px;background:linear-gradient(135deg,#222,#111);border:1px solid var(--line);border-radius:8px;display:flex;align-items:center;justify-content:center;font:800 22px var(--logo);letter-spacing:.1em;position:relative}
  .vid .th span{position:absolute;right:6px;bottom:6px;background:#000;font:600 11px Arial;padding:1px 5px;border-radius:3px;letter-spacing:0}
  .vid h3{margin:0 0 4px;font-size:17px;font-weight:400;line-height:1.3}
  .vid p{margin:0;color:var(--muted);font-size:13px}
  .map{height:260px;border-radius:12px;border:1px solid var(--line);margin:12px 0 18px;background:
      linear-gradient(var(--line) 1px,transparent 1px) 0 0/48px 48px,
      linear-gradient(90deg,var(--line) 1px,transparent 1px) 0 0/48px 48px,#151515;
      display:flex;align-items:center;justify-content:center;flex-direction:column;gap:6px;max-width:652px}
  .pin{font:800 26px var(--logo);letter-spacing:.12em;text-indent:.12em;background:var(--bg);border:2px solid var(--text);border-radius:10px;padding:6px 18px}
  .pager{display:flex;align-items:center;gap:4px;margin:12px 0 8px;flex-wrap:wrap}
  .pager .pl{font:800 34px var(--logo);letter-spacing:.12em;margin-right:12px}
  .pager a,.pager b{min-width:36px;height:36px;display:inline-flex;align-items:center;justify-content:center;border-radius:18px;padding:0 10px;font-size:15px}
  .pager a:hover{background:var(--panel2);text-decoration:none}
  .pager b{color:var(--text);background:var(--panel2);font-weight:700}
  .related{margin:8px 0 8px;max-width:652px}
  .related h4{font-weight:400;font-size:18px;margin:16px 0 12px}
  .chips{display:grid;grid-template-columns:1fr 1fr;gap:8px}
  .chips a{background:var(--panel);border-radius:8px;padding:10px 14px;font-size:14px;color:var(--text)}
  .chips a:hover{background:var(--panel2);text-decoration:none}
  .chips b{font-weight:700}
  footer{border-top:1px solid var(--line);background:#0c0c0c;color:var(--muted);font-size:13px}
  footer .in{max-width:1200px;margin:0 auto;padding:14px 24px;display:flex;gap:20px;flex-wrap:wrap;justify-content:space-between}
  footer a{color:var(--muted)}
  .home-foot{position:fixed;left:0;right:0;bottom:0}
  @media (max-width:640px){
    .bar{flex-wrap:wrap;gap:10px;padding:12px 16px 6px}
    .bar .logo{font-size:26px}
    .bar form{flex-basis:100%;max-width:none;order:3}
    .tabs,main{padding-left:16px;padding-right:16px}
    .res h3{font-size:18px}
    .vid .th{width:120px;height:72px}
    .chips{grid-template-columns:1fr}
    .pager .pl{display:none}
  }
</style>
</head>
<body>

<?php
$magnifier = '<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M15.5 14h-.79l-.28-.27A6.47 6.47 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>';
?>

<?php if (!$hasQuery): ?>

<div class="home">
  <a class="logo" href="/" aria-label="Fred">FRED</a>
  <form action="/" method="get" role="search">
    <div class="box">
      <?= $magnifier ?>
      <input type="text" name="q" autocomplete="off" autofocus aria-label="Search" placeholder="Search anything">
      <button class="go" type="submit" aria-label="Search"><?= $magnifier ?></button>
    </div>
    <div class="btns">
      <button class="btn" type="submit">Fred Search</button>
      <button class="btn" type="submit" name="lucky" value="1">I'm Feeling Fred</button>
    </div>
  </form>
  <div class="lang">Fred Search is also offered in: <a href="<?= e(url(['q' => 'Fred'])) ?>">Fred</a> <a href="<?= e(url(['q' => 'Fred'])) ?>">Fred</a> <a href="<?= e(url(['q' => 'Fred'])) ?>">Fred</a></div>
</div>
<footer class="home-foot"><div class="in"><span>Everything</span><span><a href="https://everythingisnamedfred.com">About</a> &nbsp; <a href="<?= e(url(['q' => 'privacy'])) ?>">Privacy</a> &nbsp; <a href="<?= e(url(['q' => 'terms'])) ?>">Terms</a></span></div></footer>

<?php else: ?>

<header class="top">
  <div class="bar">
    <a class="logo" href="/" aria-label="Fred home">FRED</a>
    <form action="/" method="get" role="search">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <div class="box">
        <input type="text" name="q" value="<?= e($q) ?>" autocomplete="off" aria-label="Search">
        <button class="go" type="submit" aria-label="Search"><?= $magnifier ?></button>
      </div>
    </form>
  </div>
  <nav class="tabs" aria-label="Search categories">
    <?php foreach ($tabs as $k => $label): ?>
      <a href="<?= e(url(['q' => $q, 'tab' => $k])) ?>" class="<?= $k === $tab ? 'on' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
</header>

<main>
  <div class="col">
    <div class="stats">About <?= $count ?> results (<?= $secs ?> seconds)</div>

    <?php if ($recognizedTopic): ?>
      <p class="showing"><?= recognized_topic_notice_html($q, $recognizedTopic) ?></p>
    <?php elseif (mb_strtolower($q) !== 'fred'): ?>
      <p class="dym">Did you mean: <a href="<?= e(url(['q' => 'Fred', 'tab' => $tab])) ?>">Fred</a>?</p>
      <p class="showing">Showing results for <b>Fred</b>. Search instead for <a href="<?= e(url(['q' => $q, 'tab' => $tab, 'p' => 1])) ?>"><?= e($q) ?></a></p>
    <?php else: ?>
      <p class="showing">Showing results for <b>Fred</b></p>
    <?php endif; ?>

    <?php if ($tab === 'all'): ?>

      <?php if ($page === 1): ?>
        <section class="overview" aria-label="Fred Overview">
          <div class="ov-head"><span class="ov-badge">F</span><span>Fred Overview</span></div>
          <p class="ov-body"><?= e($overviewText) ?></p>
          <div class="ov-cta"><span>Need a deeper answer?</span><a href="https://fred.everythingisnamedfred.com/?q=<?= rawurlencode($q) ?>">&rarr; Ask FredGPT</a></div>
        </section>
      <?php endif; ?>

      <?php foreach ($results as $i => $r):
        $host = parse_url($r[1], PHP_URL_HOST);
        $path = parse_url($r[1], PHP_URL_PATH) ?: '';
        $crumb = $host . ($path ? ' › ' . trim(str_replace('/', ' › ', $path), ' ›') : '');
        $isLiveSource = in_array($r[3], ['FredWiki', 'JAF'], true);
        $tagClass = $r[3] === 'FredWiki' ? 'tag tag-fredwiki' : ($r[3] === 'JAF' ? 'tag tag-jaf' : 'tag');
      ?>
        <div class="res">
          <div class="u">
            <span class="fav"><?= $r[3] === 'JAF' ? 'J' : 'F' ?></span>
            <span class="site"><?= e($host) ?><small><?= e($crumb) ?></small></span>
          </div>
          <h3><a href="<?= e($isLiveSource ? $r[1] : url(['q' => 'Fred', 'tab' => 'all'])) ?>"><?= e($r[0]) ?></a><?php if ($r[3]): ?><span class="<?= e($tagClass) ?>">[<?= e($r[3]) ?><?= !empty($r[4]) ? ' · ' . e($r[4]) : '' ?>]</span><?php endif; ?></h3>
          <p><?= e($r[2]) ?></p>
        </div>

        <?php if ($page === 1 && $i === 1): ?>
        <section class="paa" aria-label="People also ask">
          <h4>People also ask</h4>
          <?php foreach ($paaQs as $n => $pq): ?>
            <details>
              <summary><?= e($pq) ?></summary>
              <div class="ans"><?= e($paaAs[$n]) ?><a href="<?= e(url(['q' => 'Fred'])) ?>">Fred</a></div>
            </details>
          <?php endforeach; ?>
        </section>
        <?php endif; ?>
      <?php endforeach; ?>

    <?php elseif ($tab === 'jaf'): ?>

      <div style="display:flex;gap:8px;flex-wrap:wrap;margin:0 0 18px;font-size:13px;">
        <a class="tag <?= $jafTier === '' ? 'tag-jaf' : '' ?>" style="margin-left:0;padding:4px 10px;" href="<?= e(url(['q' => $q, 'tab' => 'jaf'])) ?>">All Tiers</a>
        <a class="tag <?= $jafTier === '1' ? 'tag-jaf' : '' ?>" style="margin-left:0;padding:4px 10px;" href="<?= e(url(['q' => $q, 'tab' => 'jaf', 'tier' => '1'])) ?>">Full Papers</a>
        <a class="tag <?= $jafTier === '2' ? 'tag-jaf' : '' ?>" style="margin-left:0;padding:4px 10px;" href="<?= e(url(['q' => $q, 'tab' => 'jaf', 'tier' => '2'])) ?>">Extended Abstracts</a>
        <a class="tag <?= $jafTier === '3' ? 'tag-jaf' : '' ?>" style="margin-left:0;padding:4px 10px;" href="<?= e(url(['q' => $q, 'tab' => 'jaf', 'tier' => '3'])) ?>">Archival Records</a>
      </div>

      <?php if (empty($jafTabResults)): ?>
        <div class="res">
          <h3><a href="https://jaf.everythingisnamedfred.com/search?q=<?= rawurlencode($q) ?>">No direct JAF records matched “<?= e($q) ?>”</a><span class="tag tag-jaf">[JAF]</span></h3>
          <p>Search the complete 49-volume <em>Journal of Applied Fredology</em> archive directly at jaf.everythingisnamedfred.com.</p>
        </div>
      <?php else: ?>
        <?php foreach ($jafTabResults as $r):
          $host = parse_url($r[1], PHP_URL_HOST);
          $path = parse_url($r[1], PHP_URL_PATH) ?: '';
          $crumb = $host . ($path ? ' › ' . trim(str_replace('/', ' › ', $path), ' ›') : '');
        ?>
        <div class="res">
          <div class="u">
            <span class="fav">J</span>
            <span class="site"><?= e($host) ?><small><?= e($crumb) ?></small></span>
          </div>
          <h3><a href="<?= e($r[1]) ?>"><?= e($r[0]) ?></a><span class="tag tag-jaf">[JAF<?= !empty($r[4]) ? ' · ' . e($r[4]) : '' ?>]</span></h3>
          <p><?= e($r[2]) ?></p>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>

    <?php elseif ($tab === 'images'): ?>

      <div class="grid">
        <?php for ($i = 0; $i < 20; $i++):
          $shade = 16 + (($i * 13 + $page * 7) % 28); ?>
          <button type="button" class="tile" data-n="<?= ($page - 1) * 20 + $i + 1 ?>" style="background:hsl(<?= ($i * 37 + $page * 53) % 360 ?>,8%,<?= $shade ?>%)" aria-label="View Fred image <?= ($page - 1) * 20 + $i + 1 ?>">FRED</button>
        <?php endfor; ?>
      </div>

      <div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Image viewer" aria-hidden="true">
        <div class="lb-card">
          <div class="lb-img" id="lbImg">FRED</div>
          <div class="lb-bar">
            <div class="lb-cap"><b>Fred</b><span id="lbCap">Image 1 &middot; fred.everythingisnamedfred.com</span></div>
            <button type="button" class="lb-close" id="lbClose">Close</button>
          </div>
        </div>
      </div>
      <script>
      (function () {
        var lb = document.getElementById('lb'),
            img = document.getElementById('lbImg'),
            cap = document.getElementById('lbCap'),
            closeBtn = document.getElementById('lbClose'),
            lastFocus = null;

        function open(tile) {
          lastFocus = tile;
          img.style.background = tile.style.background;
          cap.textContent = 'Image ' + tile.getAttribute('data-n') + ' · fred.everythingisnamedfred.com';
          lb.classList.add('open');
          lb.setAttribute('aria-hidden', 'false');
          document.body.style.overflow = 'hidden';
          closeBtn.focus();
        }
        function close() {
          lb.classList.remove('open');
          lb.setAttribute('aria-hidden', 'true');
          document.body.style.overflow = '';
          if (lastFocus) lastFocus.focus();
        }

        document.querySelectorAll('button.tile').forEach(function (t) {
          t.addEventListener('click', function () { open(t); });
        });
        closeBtn.addEventListener('click', close);
        lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape' && lb.classList.contains('open')) close();
        });
      })();
      </script>

    <?php elseif ($tab === 'news'): ?>

      <?php foreach ($news as $n): ?>
        <div class="res">
          <div class="u"><span class="fav">F</span><span class="site"><?= e($n[1]) ?><small><?= e($n[2]) ?></small></span></div>
          <h3><a href="<?= e(url(['q' => 'Fred', 'tab' => 'news'])) ?>"><?= e($n[0]) ?></a></h3>
          <p><?= e($n[3]) ?></p>
        </div>
      <?php endforeach; ?>

    <?php elseif ($tab === 'videos'): ?>

      <?php
      $vids = [['Fred (Official Video)', '3:42', '2.4B views'], ['Fred Explained in 10 Minutes', '10:00', '41M views'], ['Top 10 Freds of All Time', '12:18', '9.8M views'], ['Fred - Full Documentary', '1:48:02', '120M views'], ['How to Fred', '4:15', '6.3M views']];
      foreach ($vids as $v): ?>
        <div class="vid">
          <a class="th logo" href="<?= e(url(['q' => 'Fred'])) ?>" aria-label="Play">FRED<span><?= e($v[1]) ?></span></a>
          <div><h3><a href="<?= e(url(['q' => 'Fred', 'tab' => 'videos'])) ?>"><?= e($v[0]) ?></a></h3><p>YouTube · Fred · <?= e($v[2]) ?></p></div>
        </div>
      <?php endforeach; ?>

    <?php elseif ($tab === 'maps'): ?>

      <div class="map"><div class="pin">FRED</div><span style="color:var(--muted);font-size:13px">You are here</span></div>
      <div class="res">
        <h3><a href="<?= e(url(['q' => 'Fred', 'tab' => 'maps'])) ?>">Fred</a></h3>
        <p>5.0 ★★★★★ · Fred · Open 24 hours<br>1 Fred Street, Fred, FR 00001</p>
      </div>
      <div class="res">
        <h3><a href="<?= e(url(['q' => 'Fred', 'tab' => 'maps'])) ?>">Fred (second location)</a></h3>
        <p>5.0 ★★★★★ · Fred · Open 24 hours<br>2 Fred Street, Fred, FR 00001</p>
      </div>

    <?php endif; ?>

    <?php if ($tab === 'all' && $page === 1): ?>
      <div class="related">
        <h4>Related searches</h4>
        <div class="chips">
          <?php foreach (['Fred', 'Fred near me', 'Frederick', 'Is it Fred', 'Fred meaning', 'Freda'] as $rs): ?>
            <a href="<?= e(url(['q' => $rs])) ?>"><b><?= e($rs) ?></b></a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <nav class="pager" aria-label="Pagination">
      <span class="pl logo">F<?= str_repeat('r', 1) ?>ed</span>
      <?php for ($i = 1; $i <= 5; $i++): ?>
        <?php if ($i === $page): ?><b aria-current="page"><?= $i ?></b>
        <?php else: ?><a href="<?= e(url(['q' => $q, 'tab' => $tab, 'p' => $i])) ?>"><?= $i ?></a><?php endif; ?>
      <?php endfor; ?>
      <a href="<?= e(url(['q' => $q, 'tab' => $tab, 'p' => min(5, $page + 1)])) ?>">Next</a>
    </nav>
  </div>
</main>

<footer>
  <div class="in">
    <span>Everywhere · Fred</span>
    <span><a href="https://everythingisnamedfred.com">About</a> &nbsp; <a href="<?= e(url(['q' => 'privacy'])) ?>">Privacy</a> &nbsp; <a href="<?= e(url(['q' => 'terms'])) ?>">Terms</a> &nbsp; <a href="<?= e(url(['q' => $q, 'lucky' => 1])) ?>">I'm Feeling Fred</a></span>
  </div>
</footer>

<?php endif; ?>

</body>
</html>
