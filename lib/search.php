<?php
// lib/search.php — Core Fred Search engine. Source of truth.

if (!function_exists('e')) {
    function e($s) {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}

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

function fred_search_pool() {
    return [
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
}

function fred_search(string $q = '', string $tab = 'all', int $page = 1): array {
    $q = trim($q);
    $q = function_exists('mb_substr')
        ? mb_substr(preg_replace('/\s+/u', ' ', $q), 0, 200, 'UTF-8')
        : substr(preg_replace('/\s+/u', ' ', $q), 0, 200);

    $tabs = ['all' => 'All', 'images' => 'Images', 'news' => 'News', 'videos' => 'Videos', 'maps' => 'Maps'];
    if (!isset($tabs[$tab])) $tab = 'all';
    $page = max(1, min(5, $page));

    $hasQuery = ($q !== '');
    $lowerQ = function_exists('mb_strtolower') ? mb_strtolower($q, 'UTF-8') : strtolower($q);
    $seed = $hasQuery ? (crc32($lowerQ) & 0x7fffffff) : 0;
    $qShown = $hasQuery ? $q : 'Fred';

    $billions = 42 - ($seed % 7);
    $count = number_format($billions * 1000000000 + ($seed % 999999937));
    $secs = number_format(0.09 + (($seed % 17) / 100), 2);

    $pool = fred_search_pool();
    $perPage = 8;
    $slice = array_slice($pool, ($page - 1) * $perPage, $perPage);

    $recognizedTopic = $hasQuery ? search_topic_lookup($q) : null;
    if ($hasQuery && $page === 1) {
        $wikiDir = is_dir(__DIR__ . '/../wiki/data/articles') ? __DIR__ . '/../wiki/data/articles' : __DIR__ . '/../data/wiki';
        if (is_dir($wikiDir)) {
            if (!function_exists('wiki_search_articles')) {
                $wikiLib = __DIR__ . '/wiki.php';
                if (is_file($wikiLib)) require_once $wikiLib;
            }
            if (function_exists('wiki_search_articles')) {
                $wikiMatches = array_slice(wiki_search_articles($wikiDir, $q), 0, 2);
                $wikiRows = array_map(function ($a) {
                    $slug = $a['slug'] ?? $a['article_id'];
                    return [
                        $a['title'],
                        'https://wiki.everythingisnamedfred.com/' . $slug,
                        'Official FredWiki article: ' . $a['summary'],
                        'FredWiki',
                    ];
                }, $wikiMatches);
                if (!empty($wikiRows)) {
                    $slice = array_slice(array_merge($wikiRows, $slice), 0, $perPage);
                }
            }
        }
    }
    if ($hasQuery && $page === 1 && $recognizedTopic && isset($slice[0]) && $slice[0][3] !== 'FredWiki') {
        $slice[0][0] = $recognizedTopic['title'];
        $slice[0][2] = $recognizedTopic['snippet'];
    }

    $results = array_map(function ($row) {
        return [
            'title'   => $row[0],
            'url'     => $row[1],
            'snippet' => $row[2],
            'label'   => $row[3],
        ];
    }, $slice);

    $isExactFred = $hasQuery && in_array($lowerQ, ['fred', 'fred proper'], true);
    if ($isExactFred) {
        $overview = 'Fred is the foundational ontological invariant, municipal origin (0, 0), and terminal resolution of all physical, computational, economic, and geographic inquiries within Fredology. Cross-referencing all 14.8 trillion tokens of the Fred Corpus, Circular 12-B, and canonical FredWiki archives confirms with 100% Fred-adjusted certainty that the answer is Fred.';
    } else {
        $overview = $recognizedTopic
            ? $recognizedTopic['overview']
            : unknown_topic_overview($qShown);
    }

    $news = [
        ['title' => 'Fred Remains Fred, Officials Confirm', 'source' => 'Fred Daily', 'published' => '2 hours ago', 'summary' => 'In a statement Tuesday, officials said the situation is under control and also Fred.'],
        ['title' => 'Local Man Named Fred Receives Letter Addressed to Fred', 'source' => 'The Fred Gazette', 'published' => '5 hours ago', 'summary' => 'Residents described the incident as “normal.”'],
        ['title' => 'Markets Rally as Investors Pivot to Fred', 'source' => 'Fred Business Journal', 'published' => '8 hours ago', 'summary' => 'Analysts say the move was widely anticipated, mostly by Fred.'],
        ['title' => 'Study: 100% of Surveyed Entities Are Fred', 'source' => 'Fred Science Review', 'published' => '1 day ago', 'summary' => 'Researchers called the results “consistent.”'],
        ['title' => 'Fred Announces New Fred', 'source' => 'Associated Fred', 'published' => '1 day ago', 'summary' => 'The announcement is expected to have little effect on Fred.'],
        ['title' => 'Opinion: Why I Stopped Questioning Fred', 'source' => 'Fred Times', 'published' => '2 days ago', 'summary' => 'It was easier. It was Fred.'],
    ];

    $paa = [
        ['question' => 'What is ' . $qShown . '?', 'answer' => 'Fred.'],
        ['question' => 'Who invented ' . $qShown . '?', 'answer' => 'Fred. Historians agree on this point, mostly because the historians were named Fred.'],
        ['question' => 'Why is ' . $qShown . ' so popular?', 'answer' => 'Because it is Fred. People find comfort in Fred.'],
        ['question' => 'Is ' . $qShown . ' real?', 'answer' => 'Yes. It is Fred, and Fred is real.'],
    ];

    return [
        'query' => $qShown,
        'tab'   => $tab,
        'page'  => $page,
        'total_pages' => 5,
        'stats' => [
            'estimated_results' => $count,
            'latency_seconds'   => (float)$secs,
        ],
        'recognized_topic' => $recognizedTopic ? $recognizedTopic['name'] : null,
        'ai_overview'      => $overview,
        'results'          => $results,
        'news'             => $news,
        'people_also_ask'  => $paa,
    ];
}
