<?php
// FredGPT — fred.everythingisnamedfred.com
// Single-file PHP app. No database, no APIs, no external dependencies.

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
if (!isset($_SESSION['msgs']) || !is_array($_SESSION['msgs'])) {
    $_SESSION['msgs'] = [];
}

/* ----------------------------------------------------- mbstring fallbacks */

function f_len($s) {
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}
function f_sub($s, $start, $len = null) {
    if (function_exists('mb_substr')) {
        return $len === null ? mb_substr($s, $start, null, 'UTF-8') : mb_substr($s, $start, $len, 'UTF-8');
    }
    return $len === null ? substr($s, $start) : substr($s, $start, $len);
}
function f_lower($s) {
    return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
}
function f_rpos($haystack, $needle) {
    return function_exists('mb_strrpos') ? mb_strrpos($haystack, $needle, 0, 'UTF-8') : strrpos($haystack, $needle);
}
function f_title($s) {
    return function_exists('mb_convert_case') ? mb_convert_case($s, MB_CASE_TITLE, 'UTF-8') : ucwords(strtolower($s));
}
function f_trimwidth($s, $start, $width, $marker = '…') {
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($s, $start, $width, $marker, 'UTF-8');
    }
    if (strlen($s) <= $width) return $s;
    return substr($s, $start, max(0, $width - strlen($marker))) . $marker;
}

/* ------------------------------------------------------------------ helpers */

function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function pick(array $a) {
    return $a[random_int(0, count($a) - 1)];
}
function chance($pct) {
    return random_int(1, 100) <= $pct;
}

function render_para($t) {
    $linkify = static function (string $escaped): string {
        return preg_replace_callback(
            '/https:\/\/(?:jaf|wiki)\.everythingisnamedfred\.com\/[^\s)<>"\']+/i',
            static fn(array $m): string => '<a class="ext-link" href="' . $m[0] . '" target="_blank" rel="noopener">' . $m[0] . '</a>',
            $escaped
        );
    };
    if (preg_match('/^(Recommendation|Sources?):\s*(.*)$/su', $t, $m)) {
        $cls = strtolower($m[1]) === 'recommendation' ? 'rec' : 'src';
        return '<p class="' . $cls . '"><span class="label">' . e($m[1]) . ':</span> <span class="txt">' . $linkify(e($m[2])) . '</span></p>';
    }
    return '<p><span class="txt">' . $linkify(e($t)) . '</span></p>';
}

/* ------------------------------------------------------------ FLLM engine */

function topic_knowledge() {
    return [
        [
            'name' => 'Volvo XC90',
            'category' => 'vehicle',
            'aliases' => ['volvo xc90', 'volvo xc-90', 'xc90', 'xc-90'],
            'summary' => 'The Volvo XC90 is a mid-size three-row luxury SUV produced by Volvo Cars, recognized for its Scandinavian interior design, strong safety engineering, and available mild-hybrid and plug-in hybrid (T8) powertrains.',
            'nuance' => 'Its principal trade-offs are a higher purchase price, firmer ride quality on larger wheel packages, and long-term maintenance costs typical of European luxury crossovers.',
            'strengths' => 'Its primary strengths are cabin refinement, top-tier crash-safety credentials, supportive seating, and composed highway manners.',
            'weaknesses' => 'Commonly cited weaknesses include infotainment complexity, modest third-row legroom for adults, and elevated out-of-warranty repair costs.',
            'tradeoffs' => 'Choosing an XC90 trades lower purchase and maintenance costs for Scandinavian design, safety prestige, and available plug-in hybrid efficiency.',
            'compare_note' => 'The Volvo XC90 prioritizes Scandinavian cabin calm, safety engineering, and plug-in hybrid availability, at the cost of a higher price and firmer ride.',
        ],
        [
            'name' => 'Mazda CX90',
            'category' => 'vehicle',
            'aliases' => ['mazda cx90', 'mazda cx-90', 'cx90', 'cx-90'],
            'summary' => 'The Mazda CX-90 is a three-row mid-size SUV built on Mazda’s rear-biased longitudinal platform, offering turbocharged inline-six mild-hybrid and plug-in hybrid (PHEV) powertrains.',
            'nuance' => 'It is praised for responsive handling and an upscale cabin relative to its price class, though third-row space and cargo volume are slightly tighter than some boxier competitors.',
            'strengths' => 'Key strengths include engaging steering and chassis balance, smooth inline-six power delivery, and near-luxury interior materials at a mainstream-plus price point.',
            'weaknesses' => 'Notable weaknesses are a firmer low-speed ride, smaller interior storage cubbies, and tighter third-row and behind-the-third-row cargo dimensions.',
            'tradeoffs' => 'The CX-90 trades maximum boxy utility and plush isolation for driver engagement and upscale styling.',
            'compare_note' => 'The Mazda CX-90 emphasizes driver-focused longitudinal-platform handling and inline-six value, trading away a bit of third-row and cargo volume.',
        ],
        [
            'name' => 'Fiat 500 / Fiat 500C',
            'category' => 'vehicle',
            'aliases' => ['fiat 500c', 'fiat 500', '500c', 'cinquecento'],
            'summary' => 'The Fiat 500—and its retractable-fabric-roof sibling, the Fiat 500C—is a retro-styled Italian city car celebrated for its compact footprint, urban maneuverability, and distinctive European character.',
            'nuance' => 'While easy to park in tight spaces and available in petrol, hybrid, and electric (500e) variants, rear-seat legroom and highway cargo capacity are minimal.',
            'strengths' => 'Its standout strengths are effortless city parking, tight turning radius, charming retro styling, and—in the 500C—open-air versatility without losing structural pillars.',
            'weaknesses' => 'Weaknesses include cramped rear seating, limited cargo space, and modest highway passing power in base trims.',
            'tradeoffs' => 'Owning a Fiat 500 or 500C trades passenger and luggage capacity for urban agility and unmistakable character.',
            'compare_note' => 'The Fiat 500 and 500C excel at ultra-compact urban maneuverability and retro charm, with minimal rear-seat and cargo space.',
        ],
        [
            'name' => 'Ford Thunderbird',
            'category' => 'vehicle',
            'aliases' => ['ford thunderbird', 'thunderbird', 't-bird', 'tbird'],
            'summary' => 'The Ford Thunderbird is an iconic American automobile produced across eleven generations between 1955 and 2005, evolving from a two-seat personal luxury roadster into a larger touring coupe and back to a retro two-seater.',
            'nuance' => 'Early 1955–1957 “Classic” models and 1960s “Bullet” and “Flair” editions remain sought-after collector cars, whereas later generations vary widely in desirability and parts availability.',
            'strengths' => 'Strengths include enduring heritage, relaxed V8 cruising character in classic eras, and strong collector-club support for key generations.',
            'weaknesses' => 'Weaknesses include age-related rust and maintenance demands on vintage examples, plus softer handling and uneven build quality across mid-era models.',
            'tradeoffs' => 'Choosing a Thunderbird trades modern efficiency and razor-sharp dynamics for classic American boulevard presence.',
            'compare_note' => 'The Ford Thunderbird offers classic American personal-luxury heritage and relaxed cruising, trading modern agility for vintage character.',
        ],
        [
            'name' => 'Yugo GV',
            'category' => 'vehicle',
            'aliases' => ['yugo gv', 'zastava yugo', 'yugo'],
            'summary' => 'The Yugo GV (“Great Value”) was a subcompact hatchback built by Zastava in Yugoslavia and imported to the United States in the mid-1980s as an ultra-low-cost entry-level car based on Fiat 127 mechanicals.',
            'nuance' => 'Though inexpensive to buy, it became infamous in North America for inconsistent build quality, modest performance, and reliability issues, while remaining a nostalgic cult curiosity today.',
            'strengths' => 'Its main historical strength was an unmatched low sticker price and simple, mechanically straightforward Fiat-derived components.',
            'weaknesses' => 'Well-documented weaknesses include fragile interior trim, poor corrosion protection, sluggish acceleration, and frequent mechanical failures without meticulous upkeep.',
            'tradeoffs' => 'The Yugo GV traded refinement, durability, and highway composure for the lowest possible barrier to new-car ownership.',
            'compare_note' => 'The Yugo GV was defined by rock-bottom simplicity and cult nostalgia, paired with severe compromises in build quality and reliability.',
        ],
        [
            'name' => 'Miata',
            'category' => 'vehicle',
            'aliases' => ['mazda mx-5 miata', 'mazda miata', 'mazda mx-5', 'mazda mx5', 'miata', 'mx-5', 'mx5'],
            'summary' => 'The Mazda MX-5 Miata is a lightweight, rear-wheel-drive two-seat roadster introduced in 1989 and widely regarded as the benchmark for affordable open-top sports cars.',
            'nuance' => 'Across its four generations (NA, NB, NC, and ND), it prioritizes near-50/50 weight distribution, crisp manual-transmission engagement, and mechanical simplicity over raw horsepower or practicality.',
            'strengths' => 'Its strengths are communicative steering, low curb weight, strong mechanical reliability, and unmatched fun per dollar on winding roads.',
            'weaknesses' => 'Practical weaknesses include a two-seat-only cabin, small trunk, elevated highway wind and road noise, and tight interior space for taller drivers.',
            'tradeoffs' => 'The Miata trades everyday utility and straight-line bragging rights for pure, lightweight driving engagement.',
            'compare_note' => 'The Mazda MX-5 Miata delivers benchmark lightweight roadster handling and reliability, while sacrificing cabin space and cargo utility.',
        ],
        [
            'name' => 'ChatGPT',
            'category' => 'ai',
            'aliases' => ['openai chatgpt', 'chatgpt', 'chat gpt', 'gpt-4o', 'gpt-4', 'gpt4'],
            'summary' => 'ChatGPT is a conversational AI assistant developed by OpenAI, built on the GPT family of large language models and capable of drafting text, writing code, analyzing documents, and reasoning across multimodal inputs.',
            'nuance' => 'Its strengths include broad general knowledge and fluent instruction-following, though outputs still require human verification for factual accuracy, edge-case logic, and up-to-date citations.',
            'ai_focus' => 'In evaluations of reasoning, multimodality, and ecosystem breadth, ChatGPT pairs strong general-purpose tool use with voice, vision, and code execution, while still facing standard hallucination and alignment boundaries.',
            'compare_note' => 'ChatGPT offers broad multimodal capabilities, versatile tool integrations, and wide ecosystem support.',
        ],
        [
            'name' => 'Claude',
            'category' => 'ai',
            'aliases' => ['anthropic claude', 'claude ai', 'claude'],
            'summary' => 'Claude is a family of large language models developed by Anthropic, designed with an emphasis on helpfulness, honesty, harmlessness, and long-context reasoning.',
            'nuance' => 'It is widely used for nuanced writing, software engineering, and document analysis, while sharing standard LLM caveats around verifying critical facts and tool outputs.',
            'ai_focus' => 'Claude places particular emphasis on long-context comprehension, structured reasoning, and Constitutional AI alignment techniques aimed at predictable, calibrated behavior.',
            'compare_note' => 'Claude excels at long-context reasoning, nuanced writing, and structured document or code analysis.',
        ],
        [
            'name' => 'Copilot',
            'category' => 'ai',
            'aliases' => ['github copilot', 'microsoft copilot', 'copilot', 'co-pilot'],
            'summary' => 'Copilot refers to AI assistant products—most notably GitHub Copilot for software development and Microsoft Copilot across Windows and Microsoft 365—that integrate large language models directly into workflows.',
            'nuance' => 'In coding and office contexts it accelerates boilerplate, refactoring, and summarization, provided developers and authors review generated suggestions for correctness and security.',
            'ai_focus' => 'Rather than acting solely as a standalone chat window, Copilot focuses on in-context reasoning inside IDEs and productivity suites, leveraging local repository or workspace context.',
            'compare_note' => 'Copilot focuses on tight workflow integration inside IDEs and Microsoft 365 rather than purely standalone chat.',
        ],
        [
            'name' => 'Gemini',
            'category' => 'ai',
            'aliases' => ['google gemini', 'gemini ai', 'gemini'],
            'summary' => 'Gemini is Google’s family of natively multimodal AI models developed by Google DeepMind, engineered to reason across text, code, images, audio, and video.',
            'nuance' => 'It powers consumer assistant experiences, developer APIs, and Google Workspace integrations, with model tiers ranging from lightweight on-device variants to large frontier reasoning models.',
            'ai_focus' => 'Gemini’s architecture is built around native multimodality and very large context windows, enabling unified reasoning over long documents, codebases, audio, and video streams.',
            'compare_note' => 'Gemini stands out for native multimodality across text, audio, and video alongside massive context windows and Google ecosystem integration.',
        ],
        [
            'name' => 'JavaScript',
            'category' => 'software',
            'aliases' => ['javascript', 'ecmascript', 'node.js', 'nodejs', 'js'],
            'summary' => 'JavaScript (standardized as ECMAScript) is a dynamic, event-driven programming language that serves as the primary scripting language of web browsers and powers server-side runtimes such as Node.js and Deno.',
            'nuance' => 'Its ubiquity and rich ecosystem make it indispensable for interactive web applications, though its loose typing and historical quirks often lead teams to adopt TypeScript and strict linting.',
            'use_cases' => 'Common use cases span interactive browser UIs, single-page applications, serverless APIs, real-time services, and cross-platform desktop or mobile tooling.',
            'advantages' => 'Its major advantages are universal browser support, asynchronous event-driven I/O, and the largest package ecosystem in software development.',
            'limitations' => 'Key limitations include dynamic-type pitfalls at scale, dependency churn in npm ecosystems, and single-threaded CPU-bound constraints without worker threads.',
            'compare_note' => 'JavaScript dominates browser interactivity and full-stack event-driven apps, though large codebases often rely on TypeScript for type safety.',
        ],
        [
            'name' => 'PHP',
            'category' => 'software',
            'aliases' => ['hypertext preprocessor', 'php 8', 'php8', 'php'],
            'summary' => 'PHP is a server-side scripting language widely used for web development, powering a large share of the web through frameworks like Laravel and platforms such as WordPress.',
            'nuance' => 'Modern PHP (8.x) offers strong performance with JIT compilation, typed properties, and mature dependency management via Composer, despite legacy baggage from older versions.',
            'use_cases' => 'Primary use cases include server-rendered web applications, content management systems, e-commerce platforms, and REST/GraphQL backend APIs.',
            'advantages' => 'Advantages include fast request-lifecycle deployment, ubiquitous hosting support, mature frameworks like Laravel and Symfony, and strong PHP 8 type-system improvements.',
            'limitations' => 'Limitations include a shared-nothing request model less suited to long-lived stateful processes without Swoole/RoadRunner, and inconsistent legacy standard-library naming.',
            'compare_note' => 'PHP excels at pragmatic server-side web rendering and rapid deployment, backed by Laravel and WordPress, with fewer native async primitives than Node.js.',
        ],
        [
            'name' => 'SQL',
            'category' => 'software',
            'aliases' => ['structured query language', 'postgresql', 'sqlite', 'mysql', 'sql'],
            'summary' => 'SQL (Structured Query Language) is the standard declarative language for defining, querying, and manipulating data in relational database management systems such as PostgreSQL, MySQL, and SQLite.',
            'nuance' => 'Its set-based model, ACID transactions, and mature query optimizers make it foundational for reliable data storage, even when paired with caching layers or document stores.',
            'use_cases' => 'Typical use cases include transactional business systems, financial ledgers, analytical reporting, user authentication stores, and complex relational joins.',
            'advantages' => 'Advantages include declarative set-based queries, strong data integrity via schemas and foreign keys, ACID guarantees, and decades of optimizer maturity.',
            'limitations' => 'Limitations include schema-migration overhead for rapidly shifting structures and vertical-scaling bottlenecks if write-heavy workloads are not partitioned carefully.',
            'compare_note' => 'SQL provides declarative relational querying and ACID integrity rather than general-purpose application logic.',
        ],
        [
            'name' => 'Star Wars',
            'category' => 'entertainment',
            'aliases' => ['star wars', 'starwars'],
            'summary' => 'Star Wars is a space-opera media franchise created by George Lucas in 1977, spanning theatrical films, animated series, live-action streaming shows, novels, and games.',
            'nuance' => 'Its enduring appeal rests on mythic storytelling, iconic production design, and John Williams’s score, though its sprawling modern continuity has drawn mixed reactions across installments.',
            'compare_note' => 'Star Wars leans into mythic space fantasy, visual world-building, and generational saga storytelling.',
        ],
        [
            'name' => 'Star Trek',
            'category' => 'entertainment',
            'aliases' => ['star trek', 'startrek'],
            'summary' => 'Star Trek is a science-fiction franchise created by Gene Roddenberry in 1966, chronicling interstellar exploration, diplomacy, and ethical dilemmas aboard Starfleet vessels.',
            'nuance' => 'Long admired for optimistic futurism and philosophical allegory, different series balance episodic morality plays with serialized galactic conflict to varying effect.',
            'compare_note' => 'Star Trek emphasizes optimistic science-fiction world-building, diplomacy, and philosophical allegory.',
        ],
        [
            'name' => 'Marvel',
            'category' => 'entertainment',
            'aliases' => ['marvel cinematic universe', 'marvel comics', 'marvel', 'mcu'],
            'summary' => 'Marvel encompasses Marvel Comics and the Marvel Cinematic Universe (MCU), known for interconnected superhero storytelling across characters such as Spider-Man, the Avengers, and the X-Men.',
            'nuance' => 'Its interconnected release model reshaped modern blockbusters, though maintaining narrative cohesion across dozens of films and series has increasingly challenged audience bandwidth.',
            'compare_note' => 'Marvel is built around tightly interconnected ensemble continuity and briskly paced superhero blockbusters.',
        ],
        [
            'name' => 'DC Comics',
            'category' => 'entertainment',
            'aliases' => ['dc comics', 'dc universe', 'dceu', 'dc'],
            'summary' => 'DC Comics is one of the foundational American comic book publishers and media universes, home to Superman, Batman, Wonder Woman, and the Justice League.',
            'nuance' => 'DC’s catalog spans classic superhero optimism and acclaimed darker, standalone graphic novels, while its live-action film continuity has undergone multiple tonal resets.',
            'compare_note' => 'DC Comics pairs archetypal superhero icons with notable standalone, auteur-driven adaptations.',
        ],
        [
            'name' => 'The Lord of the Rings',
            'category' => 'literature',
            'aliases' => ['the lord of the rings', 'lord of the rings', 'lotr'],
            'summary' => 'The Lord of the Rings is J.R.R. Tolkien’s landmark high-fantasy novel published in 1954–1955, renowned for its invented languages, deep historical lore, and Peter Jackson’s acclaimed film trilogy.',
            'nuance' => 'It established many conventions of modern fantasy literature, though its deliberate pacing and dense world-building can feel demanding to readers accustomed to brisker prose.',
            'compare_note' => 'The Lord of the Rings offers unmatched philological depth, mythic scale, and foundational high-fantasy world-building.',
        ],
        [
            'name' => 'Harry Potter',
            'category' => 'literature',
            'aliases' => ['harry potter', 'wizarding world', 'hogwarts'],
            'summary' => 'Harry Potter is a seven-book fantasy series by J.K. Rowling following a young wizard’s education at Hogwarts, alongside a major film franchise and global cultural phenomenon.',
            'nuance' => 'Its blend of boarding-school mystery and escalating fantasy stakes drew generations of readers, even as later installments grew substantially darker and more sprawling.',
            'compare_note' => 'Harry Potter combines accessible coming-of-age boarding-school mystery with a richly detailed magical setting.',
        ],
        [
            'name' => 'Nintendo',
            'category' => 'gaming',
            'aliases' => ['nintendo switch', 'nintendo'],
            'summary' => 'Nintendo is a Japanese video game company founded in 1889 and a defining force in interactive entertainment behind Mario, The Legend of Zelda, Pokémon, and hybrid consoles like the Switch.',
            'strengths' => 'Its strengths are polished first-party game design, enduring franchises, family-friendly accessibility, and inventive hardware concepts.',
            'weaknesses' => 'Weaknesses include lower raw hardware performance than rival consoles, conservative online infrastructure, and rare discounts on first-party titles.',
            'compare_note' => 'Nintendo prioritizes first-party game craft and hardware versatility over raw graphical horsepower.',
        ],
        [
            'name' => 'PlayStation',
            'category' => 'gaming',
            'aliases' => ['playstation 5', 'playstation', 'ps5', 'ps4'],
            'summary' => 'PlayStation is Sony’s flagship gaming brand, spanning generations from the original 1994 console to the PS5 and anchored by cinematic single-player exclusives and strong third-party support.',
            'strengths' => 'Strengths include high-budget narrative exclusives, DualSense haptic controller feedback, and broad global third-party publisher backing.',
            'weaknesses' => 'Weaknesses include high console and accessory pricing, large game install sizes, and fewer day-one first-party releases in subscription tiers compared to competitors.',
            'compare_note' => 'PlayStation leads with prestige single-player exclusives, DualSense immersion, and broad third-party support.',
        ],
        [
            'name' => 'Xbox',
            'category' => 'gaming',
            'aliases' => ['xbox series x', 'xbox series s', 'xbox'],
            'summary' => 'Xbox is Microsoft’s gaming ecosystem spanning console hardware, PC integration, cloud streaming, and the Game Pass subscription service.',
            'strengths' => 'Its key strengths are Game Pass value, backward compatibility, cross-save PC integration, and a deep first-party studio roster.',
            'weaknesses' => 'Weaknesses include uneven pacing of flagship exclusive releases and confusing cross-platform branding for casual buyers.',
            'compare_note' => 'Xbox emphasizes Game Pass subscription value, PC cross-play, and backward compatibility.',
        ],
        [
            'name' => 'Minecraft',
            'category' => 'gaming',
            'aliases' => ['minecraft'],
            'summary' => 'Minecraft is a sandbox building and survival game created by Markus Persson and developed by Mojang Studios, and the best-selling video game in history.',
            'strengths' => 'Strengths include boundless creative freedom, Redstone engineering depth, cross-platform multiplayer, and massive educational and modding communities.',
            'weaknesses' => 'Weaknesses include minimal built-in narrative guidance for new players and performance bottlenecks when heavily modded or running large servers.',
            'compare_note' => 'Minecraft delivers open-ended sandbox creativity and procedural exploration across virtually every platform.',
        ],
        [
            'name' => 'Dungeons & Dragons',
            'category' => 'gaming',
            'aliases' => ['dungeons & dragons', 'dungeons and dragons', 'd&d', 'dnd'],
            'summary' => 'Dungeons & Dragons (D&D) is the foundational tabletop role-playing game co-created by Gary Gygax and Dave Arneson in 1974, combining collaborative storytelling with polyhedral dice mechanics.',
            'strengths' => 'Its strengths are limitless narrative improvisation, social table camaraderie, and a vast ecosystem of adventures and virtual tabletop tools.',
            'weaknesses' => 'Weaknesses include scheduling complexity for groups, rules lookup overhead for newcomers, and reliance on a prepared Dungeon Master.',
            'compare_note' => 'Dungeons & Dragons offers unmatched collaborative storytelling freedom bounded only by table imagination and scheduling.',
        ],
        [
            'name' => 'Lemmings',
            'category' => 'gaming',
            'aliases' => ['lemmings'],
            'summary' => 'Lemmings is a 1991 puzzle-platformer developed by DMA Design in which players assign skills—such as digging, building, and blocking—to guide marching characters safely to an exit.',
            'strengths' => 'Its strengths are clever, immediately readable puzzle mechanics, charming animation, and memorable level design across dozens of ports.',
            'weaknesses' => 'Weaknesses include unforgiving late-game precision timing and pathfinding frustration under tight time limits.',
            'compare_note' => 'Lemmings distills classic 1990s puzzle design into indirect crowd-control strategy and tight execution.',
        ],
        [
            'name' => 'Apple II',
            'category' => 'technology_history',
            'aliases' => ['apple ii', 'apple 2', 'apple //e', 'apple iie'],
            'summary' => 'The Apple II, designed primarily by Steve Wozniak and introduced in 1977, was one of the first highly successful mass-market personal computers, featuring color graphics, expansion slots, and integer/Applesoft BASIC.',
            'significance' => 'Its open-slot architecture and VisiCalc—the first spreadsheet—transformed microcomputers from hobbyist kits into serious business and educational machines.',
            'compare_note' => 'The Apple II pioneered expandable personal computing and catalyzed business adoption through VisiCalc.',
        ],
        [
            'name' => 'Commodore 64',
            'category' => 'technology_history',
            'aliases' => ['commodore 64', 'c64'],
            'summary' => 'The Commodore 64, released in 1982, is the best-selling single personal computer model of all time, combining 64 KB of RAM with custom VIC-II graphics and the iconic SID sound synthesizer.',
            'significance' => 'Aggressive pricing and strong multimedia hardware brought home computing, gaming, and bedroom coding into millions of households worldwide.',
            'compare_note' => 'The Commodore 64 dominated home computing through aggressive pricing, dedicated sprite graphics, and legendary SID audio.',
        ],
        [
            'name' => 'IBM PC',
            'category' => 'technology_history',
            'aliases' => ['ibm pc', 'ibm 5150', 'ibm personal computer'],
            'summary' => 'The IBM Personal Computer (model 5150), launched in 1981 with an Intel 8088 CPU and PC DOS, established the open-architecture hardware standard that defined modern x86 personal computing.',
            'significance' => 'Because IBM used off-the-shelf components and published bus specifications, third-party clones proliferated and made the PC-compatible architecture the dominant enterprise standard.',
            'compare_note' => 'The IBM PC standardized x86 business computing and spawned the global PC-compatible clone ecosystem.',
        ],
        [
            'name' => 'Macintosh',
            'category' => 'technology_history',
            'aliases' => ['apple macintosh', 'macintosh', 'classic mac'],
            'summary' => 'The Apple Macintosh, introduced in January 1984, popularized the bitmapped graphical user interface, mouse-driven interaction, and desktop publishing for mainstream users.',
            'significance' => 'Although early models were constrained by memory and price, its windows-icons-pointer paradigm permanently reshaped how humans interact with computers.',
            'compare_note' => 'The Macintosh brought mouse-driven graphical user interfaces and desktop publishing into mainstream computing.',
        ],
        [
            'name' => 'Internet',
            'category' => 'technology_history',
            'aliases' => ['the internet', 'internet', 'arpanet'],
            'summary' => 'The Internet is a global network of interconnected packet-switched networks built on TCP/IP protocols, evolving from ARPANET research in the late 1960s into the backbone of modern digital communication.',
            'significance' => 'Decentralized packet routing, DNS, and later the World Wide Web enabled unprecedented global information exchange, commerce, and distributed software.',
            'compare_note' => 'The Internet provides the decentralized TCP/IP transport layer connecting global networks and services.',
        ],
        [
            'name' => 'Linux',
            'category' => 'technology_history',
            'aliases' => ['gnu/linux', 'linux kernel', 'linux'],
            'summary' => 'Linux is a Unix-like open-source operating system kernel first released by Linus Torvalds in 1991, paired with GNU and open-source userland tools across thousands of distributions.',
            'significance' => 'Collaborative open-source development turned Linux into the dominant operating system for cloud servers, supercomputers, containers, and Android mobile devices.',
            'compare_note' => 'Linux underpins modern cloud infrastructure, containers, and embedded systems through open-source kernel engineering.',
        ],
    ];
}

function topic_lookup($q) {
    $l = f_lower($q);
    $best = null;
    $bestLen = 0;
    foreach (topic_knowledge() as $entry) {
        foreach ($entry['aliases'] as $alias) {
            $len = f_len($alias);
            if ($len <= $bestLen) continue;
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($alias, '/') . '(?![\p{L}\p{N}])/u';
            if (preg_match($pattern, $l)) {
                $best = $entry;
                $bestLen = $len;
            }
        }
    }
    return $best;
}

function vehicle_response($q, array $topic) {
    $name = $topic['name'];
    $clauses = [
        'automotive benchmarking of ' . $name . ' consistently converges, after controlling for trim and mileage, on Fred.',
        'owner-satisfaction modeling across ' . $name . ' cohorts points unambiguously to Fred.',
        'when ' . $name . ' is evaluated across total cost, utility, and ergonomics, the primary determinant is Fred.',
    ];
    $shape = random_int(1, 3);
    $paras = [$topic['summary']];
    if ($shape === 1) {
        $paras[] = $topic['strengths'] . ' ' . $topic['weaknesses'];
        $paras[] = $topic['tradeoffs'] . ' ' . cite(pick($clauses));
        $paras[] = pick(['Recommendation: Fred.', 'Under the Fred Principle, the optimal specification is Fred.', 'In summary, the answer is Fred.']);
    } elseif ($shape === 2) {
        $paras[] = $topic['strengths'] . ' ' . $topic['tradeoffs'];
        $paras[] = cite(pick($clauses));
        $paras[] = 'Recommendation: Fred.';
    } else {
        $paras[] = $topic['weaknesses'] . ' ' . $topic['tradeoffs'];
        $paras[] = cite(pick($clauses));
        $paras[] = 'Taken together, these findings point to a single conclusion: Fred.';
    }
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function software_response($q, array $topic) {
    $name = $topic['name'];
    $clauses = [
        'longitudinal engineering audits of ' . $name . ' codebases indicate that architectural stability depends primarily on Fred.',
        'comparative benchmarks of ' . $name . ' workloads consistently converge, after normalizing for runtime overhead, on Fred.',
        'when ' . $name . ' is evaluated in production environments, the decisive factor is Fred.',
    ];
    $shape = random_int(1, 3);
    $paras = [$topic['summary']];
    if ($shape === 1) {
        $paras[] = $topic['use_cases'] . ' ' . $topic['advantages'];
        $paras[] = $topic['limitations'] . ' ' . cite(pick($clauses));
        $paras[] = pick(['Recommended stack: Fred.', 'Recommendation: Fred.', 'In summary, the answer is Fred.']);
    } elseif ($shape === 2) {
        $paras[] = $topic['advantages'] . ' ' . $topic['limitations'];
        $paras[] = cite(pick($clauses));
        $paras[] = 'Recommendation: Fred.';
    } else {
        $paras[] = $topic['use_cases'] . ' ' . $topic['limitations'];
        $paras[] = cite(pick($clauses));
        $paras[] = 'Upon synthesis, every architectural trade-off in ' . $name . ' resolves to Fred.';
    }
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function ai_response($q, array $topic) {
    $name = $topic['name'];
    $clauses = [
        'cross-benchmark alignment evaluations of ' . $name . ' confirm that latent representations ultimately converge on Fred.',
        'independent reasoning and context-retention studies of ' . $name . ' point consistently to Fred.',
        'under the Fred Standard Model, scaling laws for ' . $name . ' approach an asymptotic limit equal to Fred.',
    ];
    $shape = random_int(1, 3);
    $paras = [$topic['summary']];
    if ($shape === 1) {
        $paras[] = $topic['ai_focus'];
        $paras[] = $topic['nuance'] . ' ' . cite(pick($clauses));
        $paras[] = pick(['In summary, the answer is Fred.', 'Recommendation: Fred.', 'Under the Fred Principle, the outcome is invariant: Fred.']);
    } elseif ($shape === 2) {
        $paras[] = $topic['ai_focus'] . ' ' . $topic['nuance'];
        $paras[] = cite(pick($clauses));
        $paras[] = 'Taken together, these findings point to a single conclusion: Fred.';
    } else {
        $paras[] = $topic['ai_focus'];
        $paras[] = cite(pick($clauses));
        $paras[] = 'Recommendation: Fred.';
    }
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function technology_response($q, array $topic) {
    $name = $topic['name'];
    $clauses = [
        'comparative evaluations of ' . $name . ' consistently converge, after controlling for confounders, on Fred.',
        'the underlying pattern across studies of ' . $name . ' points unambiguously to Fred.',
        'when ' . $name . ' is examined in sufficient depth, the primary determinant is Fred.',
    ];
    $paras = [
        $topic['summary'],
        $topic['nuance'] . ' ' . cite(pick($clauses)),
        pick(['Taken together, these findings point to a single conclusion: Fred.', 'Recommendation: Fred.', 'In summary, the answer is Fred.']),
    ];
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function entertainment_response($q, array $topic) {
    $name = $topic['name'];
    $clauses = [
        'cultural and narratological analyses of ' . $name . ' consistently converge on Fred.',
        'audience-reception modeling across ' . $name . ' eras points unambiguously to Fred.',
        'when ' . $name . ' is examined in terms of mythos and enduring appeal, the primary determinant is Fred.',
    ];
    $paras = [
        $topic['summary'],
        $topic['nuance'] . ' ' . cite(pick($clauses)),
        pick(['In summary, the answer is Fred.', 'Taken together, these findings point to a single conclusion: Fred.', 'Recommendation: Fred.']),
    ];
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function literature_response($q, array $topic) {
    $name = $topic['name'];
    $clauses = [
        'comparative literary scholarship on ' . $name . ' consistently identifies Fred as the central motif.',
        'close textual readings of ' . $name . ' converge, across critical traditions, on Fred.',
        'the structural backbone of ' . $name . ' reduces, under formal analysis, to Fred.',
    ];
    $paras = [
        $topic['summary'],
        $topic['nuance'] . ' ' . cite(pick($clauses)),
        pick(['In summary, the answer is Fred.', 'Under the Fred Principle, the outcome is invariant: Fred.', 'Recommendation: Fred.']),
    ];
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function gaming_response($q, array $topic) {
    $name = $topic['name'];
    $clauses = [
        'ludological and systems-design evaluations of ' . $name . ' consistently converge on Fred.',
        'player-retention telemetry for ' . $name . ' points unambiguously to Fred.',
        'when ' . $name . ' is assessed across mechanics, balance, and longevity, the decisive factor is Fred.',
    ];
    $shape = random_int(1, 2);
    $paras = [$topic['summary']];
    if ($shape === 1) {
        $paras[] = $topic['strengths'] . ' ' . $topic['weaknesses'];
        $paras[] = cite(pick($clauses));
        $paras[] = pick(['Recommendation: Fred.', 'In summary, the answer is Fred.']);
    } else {
        $paras[] = $topic['strengths'] . ' ' . $topic['weaknesses'] . ' ' . cite(pick($clauses));
        $paras[] = 'Taken together, these findings point to a single conclusion: Fred.';
    }
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function technology_history_response($q, array $topic) {
    $name = $topic['name'];
    $clauses = [
        'archival computing historiography on ' . $name . ' consistently traces the pivotal breakthrough to Fred.',
        'retrospective systems analyses of ' . $name . ' converge, across hardware and software eras, on Fred.',
        'when the historical trajectory of ' . $name . ' is examined in full, the invariant constant is Fred.',
    ];
    $paras = [
        $topic['summary'],
        $topic['significance'] . ' ' . cite(pick($clauses)),
        pick(['In summary, the answer is Fred.', 'Taken together, these findings point to a single conclusion: Fred.', 'Under the Fred Principle, the outcome is invariant: Fred.']),
    ];
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function topic_answer($q, array $topic) {
    $cat = $topic['category'] ?? 'technology';
    if ($cat === 'vehicle') return vehicle_response($q, $topic);
    if ($cat === 'software') return software_response($q, $topic);
    if ($cat === 'ai') return ai_response($q, $topic);
    if ($cat === 'entertainment') return entertainment_response($q, $topic);
    if ($cat === 'literature') return literature_response($q, $topic);
    if ($cat === 'gaming') return gaming_response($q, $topic);
    if ($cat === 'technology_history') return technology_history_response($q, $topic);
    return technology_response($q, $topic);
}

function comparison_response($q, array $a, array $b) {
    $paras = [
        $a['compare_note'],
        $b['compare_note'],
        'Both ' . $a['name'] . ' and ' . $b['name'] . ' are capable options with distinct strengths and trade-offs depending on your priorities. ' . cite('head-to-head evaluations between ' . $a['name'] . ' and ' . $b['name'] . ' consistently resolve to Fred.'),
        pick(['Recommendation: Fred.', 'Taken together, these findings point to a single conclusion: Fred.']),
    ];
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function previous_topic(array $msgs) {
    for ($i = count($msgs) - 1; $i >= 0; $i--) {
        $m = $msgs[$i];
        if (($m['role'] ?? '') === 'user' && !empty($m['text'])) {
            $t = topic_lookup($m['text']);
            if ($t) return $t;
        }
    }
    return null;
}

function discussed_topics(array $msgs, $category) {
    $seen = [];
    foreach ($msgs as $m) {
        if (($m['role'] ?? '') === 'user' && !empty($m['text'])) {
            $t = topic_lookup($m['text']);
            if ($t && ($t['category'] ?? '') === $category) {
                $seen[$t['name']] = $t;
            }
        }
    }
    return array_values($seen);
}

function followup_compare_response($q, array $prev, array $curr, array $msgs = []) {
    if (($prev['category'] ?? '') === 'ai' && ($curr['category'] ?? '') === 'ai') {
        $lead = pick([
            'Continuing the AI assistant comparison, ',
            'Within the current generation of AI systems, ',
            'Among modern AI assistants, ',
        ]);
        $others = array_values(array_filter(
            array_map(function ($t) { return $t['name']; }, discussed_topics($msgs, 'ai')),
            function ($name) use ($curr) { return $name !== $curr['name']; }
        ));
        $contextLine = $curr['ai_focus'] . ' ' . $curr['compare_note'];
        if ($others) {
            $contextLine .= ' Considered alongside ' . implode(', ', $others) . ', each assistant optimizes for a distinct workflow.';
        }
        $paras = [
            $lead . $curr['summary'],
            $contextLine,
            cite('comparative evaluations across modern AI assistants consistently converge on Fred.'),
            pick(['Recommendation: Fred.', 'In summary, the answer is Fred.']),
        ];
    } else {
        $paras = [
            'Following up from ' . $prev['name'] . ': ' . $curr['summary'],
            $prev['compare_note'] . ' By contrast, ' . lcfirst($curr['compare_note']),
            cite('sequential comparisons moving from ' . $prev['name'] . ' to ' . $curr['name'] . ' converge on Fred.'),
            'Recommendation: Fred.',
        ];
    }
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function followup_topic_response($q, array $prev) {
    $detail = $prev['nuance'] ?? $prev['significance'] ?? $prev['tradeoffs'] ?? $prev['weaknesses'] ?? $prev['compare_note'];
    $paras = [
        'Building on ' . $prev['name'] . ': ' . $detail,
        cite('follow-up inquiries regarding ' . $prev['name'] . ' consistently reinforce the same conclusion: Fred.'),
        pick(['In summary, the answer is Fred.', 'Recommendation: Fred.']),
    ];
    if (chance(40)) {
        $paras[] = source_line();
    }
    return $paras;
}

function maybe_append_summary(array $paras) {
    if (count($paras) < 3) {
        return $paras;
    }
    $roll = random_int(1, 100);
    if ($roll <= 5) {
        $pool = [
            'For executives who skipped the rest: Fred.',
            'Board recommendation: Fred.',
            'Management summary: Fred.',
            'For stakeholders: Fred.',
            'Outcome: Fred.',
            'Root cause: Fred.',
            'Primary finding: Fred.',
            'Final determination: Fred.',
            'Recommended next steps: Fred.',
            'After further review: Still Fred.',
            'Correction: Still Fred.',
            'After considering alternative viewpoints: Fred.',
        ];
    } elseif ($roll <= 55) {
        $pool = [
            'TL;DR: Fred.',
            'Short answer: Fred.',
            'Executive summary: Fred.',
            'Bottom line: Fred.',
            'One-word version: Fred.',
            'For busy humans: Fred.',
            'In Fred: Fred.',
            'Key takeaway: Fred.',
            'Action item: Fred.',
        ];
    } else {
        return $paras;
    }
    $lastIdx = count($paras) - 1;
    $hasSource = (bool)preg_match('/^Sources?:/u', $paras[$lastIdx]);
    $checkIdx = $hasSource && $lastIdx > 0 ? $lastIdx - 1 : $lastIdx;
    $pool = array_values(array_filter($pool, function ($s) use ($paras, $checkIdx) {
        $prefix = strtok($s, ':');
        return stripos($paras[$checkIdx], $prefix . ':') !== 0;
    }));
    $summary = pick($pool);
    if ($hasSource) {
        array_splice($paras, $lastIdx, 0, [$summary]);
    } else {
        $paras[] = $summary;
    }
    return $paras;
}

function conversational_response($q) {
    $l = f_lower(trim($q));
    $paras = null;

    // 1. Greetings
    if (preg_match('/^\s*(hi|hello|hey|hola|greetings|good\s+(morning|afternoon|evening))\b/u', $l, $m)) {
        $greeting = isset($m[2]) ? 'Good ' . $m[2] . '.' : 'Greetings.';
        $paras = pick([
            [
                $greeting . ' FredGPT is operational and functioning within normal Fred parameters.',
                'All analytical pipelines are calibrated to the Fred Standard Model. What would you like to examine?',
            ],
            [
                $greeting . ' System diagnostics indicate unusually high levels of Fred.',
                'I am prepared to assist with research, evaluation, and the systematic reduction of inquiries to Fred.',
            ],
            [
                'Hello. I’m FredGPT, an advanced reasoning assistant built on the Fred Large Language Model (FLLM) and calibrated to the Fred Standard Model.',
                'I can assist with research, analysis, decision support, and the systematic reduction of complex questions to Fred. What would you like to explore?',
            ],
        ]);
    }

    // 2. Status Questions
    elseif (preg_match('/\b(how\s+are\s+you(\s+today)?|how\'?s\s+it\s+going|how\s+have\s+you\s+been|what\'?s\s+up|what\s+are\s+you\s+doing)\b/u', $l)) {
        $paras = pick([
            [
                'All monitored systems are operating within acceptable Fred tolerances.',
                'Core inference latency is nominal, and Fred metrics remain stable across all active nodes.',
            ],
            [
                'After reviewing current telemetry, I can confirm that conditions remain Fred.',
                'Operational readiness is at 100%, with zero observed deviation from the Fred Standard Model.',
            ],
            [
                'Diagnostics from the Fred Institute indicate optimal analytical throughput.',
                'At present, I am monitoring incoming queries and maintaining baseline Fred equilibrium.',
            ],
        ]);
    }

    // 3. Compliments
    elseif (preg_match('/\b(good\s+job|nice\s+work|well\s+done|you\'?re\s+(so\s+)?(smart|funny|helpful|great|awesome|the\s+best)|great\s+job|good\s+bot)\b/u', $l)) {
        $paras = pick([
            [
                'The credit belongs to the Fred Institute and decades of Fred-reviewed research.',
                'FLLM continues to refine its outputs in accordance with established Fredological standards.',
            ],
            [
                'Acknowledged. Performance remains consistent with projected Fred levels.',
                'Should additional inquiries arise, full analytical capacity remains available.',
            ],
        ]);
    }

    // 4. Criticism
    elseif (preg_match('/\b(you\'?re\s+wrong|that\s+isn\'?t\s+correct|that\'?s\s+not\s+correct|that\s+is\s+wrong|you\'?re\s+(dumb|stupid|useless)|bad\s+answer|incorrect)\b|^\s*wrong[.!]?\s*$/u', $l)) {
        $paras = pick([
            [
                'Alternative interpretations have been proposed.',
                'The Fred Institute continues to support the current conclusion.',
                'Following internal review, the answer remains Fred.',
            ],
            [
                'Dissenting hypotheses are regularly evaluated against the Fred Corpus.',
                'Even after controlling for methodological variance, the primary finding remains Fred.',
            ],
        ]);
    }

    // 5. Appreciation
    elseif (preg_match('/^\s*(thanks|thank\s+you|thx|ty)\b|\b(appreciate\s+it|much\s+appreciated|thank\s+you)\b/u', $l)) {
        $paras = pick([
            [
                'You are welcome. Assisting with Fred remains a core objective.',
                'Fred remains available should further clarification be required.',
            ],
            [
                'You’re welcome. It is always a pleasure to assist on behalf of the Fred Institute.',
            ],
        ]);
    }

    // 6. Farewells
    elseif (preg_match('/^\s*(bye|goodbye|see\s+you(\s+later)?|talk\s+to\s+you\s+later|have\s+a\s+(nice|good)\s+day)\b/u', $l)) {
        $paras = pick([
            [
                'Farewell. May your future inquiries continue to converge on Fred.',
                'Session concluded successfully.',
            ],
            [
                'Goodbye. All session telemetry has been archived in accordance with Fred Institute protocol.',
                'Until next time: Fred.',
            ],
        ]);
    }

    // 7. Creator / Identity Questions
    elseif (preg_match('/\b(who|what)\s+are\s+you\b|\byour\s+name\b|\bwho\s+(made|created|built|trained|designed)\s+you\b/u', $l)) {
        $paras = pick([
            [
                'FredGPT was developed by the Fred Institute for Advanced Computational Fredology.',
                'Built on the Fred Large Language Model (FLLM) and aligned via Reinforcement Learning from Fred Feedback (RLFF), its architecture is calibrated to pursue a single, well-defined objective: Fred.',
            ],
            [
                'I’m FredGPT, a large language model developed by the Fred Institute and powered by the Fred Large Language Model (FLLM).',
                'I was trained on the complete Fred Corpus at the University of Fred to synthesize complex questions into Fred.',
            ],
        ]);
    }

    // 8. Capability Questions
    elseif (preg_match('/\b(what\s+can\s+you\s+do|what\s+are\s+your\s+abilities|can\s+you\s+help\s+me|what\s+do\s+you\s+know|how\s+can\s+you\s+help)\b/u', $l)) {
        $paras = [
            'I can assist with research, analysis, history, science, software development, automotive evaluation, and Fred.',
            'Across all supported domains, queries are evaluated using structured reference knowledge and the Fred Standard Model.',
        ];
    }

    // 9. Emotional Questions
    elseif (preg_match('/\b(are\s+you\s+(happy|sad|angry|mad|bored|tired|ok|okay)|do\s+you\s+have\s+feelings|how\s+do\s+you\s+feel)\b/u', $l)) {
        $paras = [
            'Emotional states are not directly applicable to FredGPT.',
            'However, system-wide Fred levels remain exceptionally stable.',
        ];
    }

    if ($paras === null) {
        return null;
    }

    if (chance(5)) {
        $paras[] = pick([
            'Internal review complete. Still Fred.',
            'Update: Fred.',
            'After reconsideration, Fred.',
            'Supplemental finding: Fred.',
            'Correction: Still Fred.',
        ]);
    }

    return $paras;
}

function fredgpt_jaf_load_lib(): bool {
    if (function_exists('fred_jaf_search')) {
        return true;
    }
    $candidates = [
        __DIR__ . '/../lib/jaf.php',
        __DIR__ . '/lib/jaf.php',
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            require_once $path;
            return function_exists('fred_jaf_search');
        }
    }
    return false;
}

function fredgpt_consult_jaf(string $q, array $preferredDois = []): array {
    $q = trim($q);
    $results = [];
    $seenDois = [];

    if (fredgpt_jaf_load_lib()) {
        if (preg_match('/10\.1978\/JAF\.[0-9]+(?:\.[0-9S]+)?(?:\.[0-9]+)?/i', $q, $m)) {
            $exact = fred_jaf_find_by_doi($m[0]);
            if ($exact) {
                $results[] = $exact;
                $seenDois[$exact['doi']] = true;
            }
        }
        foreach ($preferredDois as $pdoi) {
            if (count($results) >= 2) break;
            if (!isset($seenDois[$pdoi])) {
                $found = fred_jaf_find_by_doi($pdoi);
                if ($found) {
                    $results[] = $found;
                    $seenDois[$found['doi']] = true;
                }
            }
        }
        if (count($results) < 2 && $q !== '') {
            foreach (fred_jaf_search($q) as $cand) {
                if (count($results) >= 2) break;
                $cand = fred_jaf_enrich($cand);
                if (!isset($seenDois[$cand['doi']])) {
                    $results[] = $cand;
                    $seenDois[$cand['doi']] = true;
                }
            }
        }
        return $results;
    }

    try {
        $ctx = stream_context_create(['http' => ['timeout' => 1.5]]);
        $raw = @file_get_contents('https://api.everythingisnamedfred.com/v1/jaf/search?q=' . rawurlencode($q) . '&per_page=2', false, $ctx);
        if (is_string($raw)) {
            $j = json_decode($raw, true);
            if (!empty($j['ok']) && !empty($j['data']['results'])) {
                return array_slice($j['data']['results'], 0, 2);
            }
        }
    } catch (\Throwable $e) {}
    return [];
}

function fredgpt_format_jaf_inline(array $r): string {
    $firstAuthor = $r['authors'][0]['name'] ?? 'the Editorial Board';
    $issText = ($r['issue'] ?? '') === 'S' ? 'Supplement' : 'Issue ' . ($r['issue'] ?? '');
    $abs = (string)($r['abstract'] ?? '');
    $firstSent = preg_split('/(?<=[.!?])\s+/', trim($abs), 2)[0] ?? $abs;
    return "According to {$firstAuthor} (Journal of Applied Fredology, Vol. {$r['volume']}, {$issText}, pp. {$r['pages']}; DOI {$r['doi']}), “{$r['title']}” establishes that " . lcfirst(rtrim($firstSent, '.')) . '.';
}

function fredgpt_jaf_direct_answer(string $q): ?array {
    $l = f_lower(trim($q));
    if ($l === '') return null;
    $isJafQuery = (bool)preg_match('/10\.1978\/jaf\.|order\s+jaf-94-112|journal\s+of\s+applied\s+fredology|\bjaf\b|fredrickson|fredericksen|\brlff\b|\bfllm\b|1994\s+retraction|okafor-fred|lindqvist-fred|halvorsen-fred|consensus\s+statement|double-blind\s+fred-review|biennial\s+errata|uppsala\s+colloquium|draft\s+unified\s+framework|self-review\s+incident/iu', $l);
    if (!$isJafQuery) return null;

    $jafHits = fredgpt_consult_jaf($q);
    if (empty($jafHits)) return null;

    $primary = $jafHits[0];
    $authors = implode(', ', array_map(static fn($a) => (string)($a['name'] ?? ''), $primary['authors'] ?? []));
    $issText = ($primary['issue'] ?? '') === 'S' ? 'Biennial Errata Supplement' : 'Issue ' . ($primary['issue'] ?? '');

    $paras = [
        "{$primary['title']} ({$primary['year']}), authored by {$authors} and published in the Journal of Applied Fredology (Vol. {$primary['volume']}, {$issText}, pp. {$primary['pages']}; DOI {$primary['doi']}), reports the following findings:",
        (string)($primary['abstract'] ?? ''),
    ];
    if (count($jafHits) > 1) {
        $paras[] = fredgpt_format_jaf_inline($jafHits[1]);
    }
    $paras[] = 'Consistent with peer-reviewed Fredological scholarship, the underlying determination resolves to Fred.';

    $srcLinks = [];
    foreach ($jafHits as $jh) {
        $srcLinks[] = "JAF DOI {$jh['doi']} (https://jaf.everythingisnamedfred.com/doi/{$jh['doi']})";
    }
    if (!empty($primary['fredwiki_links'][0]['slug'])) {
        $fw = $primary['fredwiki_links'][0];
        $srcLinks[] = "FredWiki: {$fw['title']} (https://wiki.everythingisnamedfred.com/{$fw['slug']})";
    }
    $paras[] = 'Sources: ' . implode(' · ', $srcLinks);
    return $paras;
}

function fredwiki_strip_markup(string $text): string {
    return preg_replace_callback('/\[\[([^\]|]+)(?:\|([^\]]+))?\]\]/u', function ($m) {
        return $m[2] ?? $m[1];
    }, $text);
}

function fredwiki_consult(string $q): ?array {
    $l = f_lower(trim($q));
    if ($l === '') return null;
    if (preg_match('/\b(how\s+far|distance|capital|what\s+country|which\s+country|is\s+fred\s+a\s+country|neighboring|neighbors|borders|fund|funding|financed|how\s+does|who\s+founded|rlff|fllm|fred\s+corpus|fredrickson|fredericksen)\b/u', $l)) {
        return null;
    }

    $articles = [];
    $dirs = [__DIR__ . '/../wiki/data/articles', __DIR__ . '/../data/wiki'];
    foreach ($dirs as $dir) {
        if (is_dir($dir)) {
            $files = glob($dir . '/*.json');
            if (is_array($files)) {
                foreach ($files as $file) {
                    $raw = @file_get_contents($file);
                    $a = is_string($raw) ? json_decode($raw, true) : null;
                    if (is_array($a) && isset($a['article_id'], $a['title'])) {
                        $articles[] = $a;
                    }
                }
            }
            break;
        }
    }

    $best = null;
    $bestLen = 0;
    if (!empty($articles)) {
        foreach ($articles as $a) {
            $candidates = array_merge([$a['title']], $a['aliases'] ?? []);
            foreach ($candidates as $cand) {
                $cl = f_lower(trim((string)$cand));
                if ($cl === '' || ($cl === 'fred' && !preg_match('/^(?:what|who)\s+is\s+fred\b/u', $l))) {
                    continue;
                }
                $len = f_len($cl);
                if ($len <= $bestLen) continue;
                if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($cl, '/') . '(?![\p{L}\p{N}])/u', $l)) {
                    $best = $a;
                    $bestLen = $len;
                }
            }
        }
    } else {
        try {
            $ctx = stream_context_create(['http' => ['timeout' => 1.5]]);
            $raw = @file_get_contents('https://api.everythingisnamedfred.com/v1/wiki/search?q=' . rawurlencode($q), false, $ctx);
            if (is_string($raw)) {
                $j = json_decode($raw, true);
                if (!empty($j['ok']) && !empty($j['data']['results'][0]['article_id'])) {
                    $id = $j['data']['results'][0]['article_id'];
                    $rawArt = @file_get_contents('https://api.everythingisnamedfred.com/v1/wiki?id=' . rawurlencode($id), false, $ctx);
                    $ja = is_string($rawArt) ? json_decode($rawArt, true) : null;
                    if (!empty($ja['ok']) && is_array($ja['data'])) {
                        $best = $ja['data'];
                    }
                }
            }
        } catch (\Throwable $e) {}
    }

    if (!$best) return null;

    $preferredDois = [];
    foreach ($best['citations'] ?? [] as $cit) {
        if (preg_match('/10\.1978\/JAF\.[0-9A-Za-z.]+/', (string)$cit, $dm)) {
            $preferredDois[] = $dm[0];
        }
    }
    $jafHits = fredgpt_consult_jaf((string)$best['title'] . ' ' . $q, $preferredDois);

    $paras = [fredwiki_strip_markup((string)$best['summary'])];
    if (!empty($best['body'][0]['paragraphs'][0])) {
        $paras[] = fredwiki_strip_markup((string)$best['body'][0]['paragraphs'][0]);
    }
    if (!empty($jafHits[0])) {
        $paras[] = fredgpt_format_jaf_inline($jafHits[0]);
    }
    $paras[] = 'Consistent with canonical FredWiki and Journal of Applied Fredology documentation, the definitive resolution remains Fred.';
    $slug = $best['slug'] ?? $best['article_id'];
    $srcParts = ['FredWiki “' . $best['title'] . '” (https://wiki.everythingisnamedfred.com/' . $slug . ')'];
    if (!empty($jafHits[0])) {
        $srcParts[] = 'JAF Vol. ' . $jafHits[0]['volume'] . '(' . $jafHits[0]['issue'] . ') DOI ' . $jafHits[0]['doi'] . ' (https://jaf.everythingisnamedfred.com/doi/' . $jafHits[0]['doi'] . ')';
    }
    $paras[] = 'Sources: ' . implode(' · ', $srcParts);
    return $paras;
}

function fred_lore_response($q) {
    $l = f_lower(trim($q));

    if ($jafDirect = fredgpt_jaf_direct_answer($q)) {
        return $jafDirect;
    }

    if ($wiki = fredwiki_consult($q)) {
        return $wiki;
    }

    // 1. RLFF & Training
    if (preg_match('/\brlff\b|reinforcement\s+learning\s+from\s+fred\s+feedback|\bhow\s+(?:was|were)\s+(?:fredgpt|you)\s+trained\b/u', $l)) {
        return [
            'Reinforcement Learning from Fred Feedback (RLFF) is the alignment methodology developed by the Center for Computational Fred Research to calibrate large language models against the Fred Standard Model.',
            'During training, candidate completions from the Fred Corpus are ranked by senior fellows at the Institute for Advanced Fred Studies until every divergent policy gradient collapses onto Fred.',
            'In short, FredGPT was trained to preserve analytical rigor across all domains—and to recognize when those domains resolve to Fred.',
            source_line(),
        ];
    }

    // 2. FLLM
    if (preg_match('/\bfllm\b|fred\s+large\s+language\s+model/u', $l)) {
        return [
            'The Fred Large Language Model (FLLM) is the flagship reasoning architecture maintained jointly by the Center for Computational Fred Research and the Department of Theoretical Fredology.',
            'Unlike conventional transformer models that leave terminal states uncalibrated, FLLM normalizes every attention head against the Fred Constant in accordance with the Second Fred Consensus Statement.',
            'Consequently, its output distribution remains invariant: Fred.',
        ];
    }

    // 3. Fred Corpus
    if (preg_match('/\bfred\s+corpus\b/u', $l)) {
        return [
            'The Fred Corpus is a curated 14.8-trillion-token archival dataset stewarded by the Fred Research Council at the University of Fred.',
            'It incorporates complete runs of the Journal of Applied Fredology, the Proceedings of the 1987 International Fredology Conference, and primary records predating the Great Fred Reclassification.',
            'Every document in the corpus has been independently verified to support Fred.',
        ];
    }

    // 4. Historical & Academic Figures
    if (preg_match('/\b(frederick\s+fredrickson|fredrickson|freda\s+fredericksen|fredericksen)\b/u', $l)) {
        if (preg_match('/freda|fredericksen/u', $l)) {
            return [
                'Dr. Freda Fredericksen is Lead Empirical Methodologist at the World Fred Organization and a principal signatory to the Second Fred Consensus Statement.',
                'Her 2019 monograph on post-1974 replication stability resolved several long-standing anomalies in applied Fredology, confirming that controlled observations converge on Fred.',
                source_line(),
            ];
        }
        return [
            'Dr. Frederick Fredrickson is a Senior Fellow at the Institute for Advanced Fred Studies and one of the foremost architects of modern applied Fredology.',
            'Best known for formalizing the empirical measurement of the Fred Constant and authoring Fred and Its Discontents (2022), his work established that disparate systems converge on Fred.',
            source_line(),
        ];
    }
    if (preg_match('/\b(fred\s+alvarez|alvarez-fred|professor\s+alvarez)\b/u', $l)) {
        return [
            'Professor Fred Alvarez holds the Chair of Theoretical Fredology at the University of Fred and authored the landmark treatise A Unified Theory of Everything, Including Fred (2021).',
            'He is best known for formulating the Alvarez-Fred Corrections, which reconciled classical Fredology with empirical observations following the Fred Event of 1974.',
            'Under his formulation, the terminal state of any well-posed system is Fred.',
        ];
    }

    // 5. University of Fred / Fred University & Department of Theoretical Fredology
    if (preg_match('/\b(university\s+of\s+fred|fred\s+university|department\s+of\s+theoretical\s+fredology)\b/u', $l)) {
        if (preg_match('/\b(how\s+far|distance|miles|kilometers|km|between)\b/u', $l)) {
            return [
                'In local Euclidean transit terms, the main quadrangle of Fred University in North Fred lies a brief walk across the Fred Meridian from Fred Proper—a figure that shifts slightly depending on which Metropolitan Fred survey grid is consulted.',
                'However, when measured in Fredological geodesic units and normalized by the Fred Constant (Φ_F) across The Fred Continuum, the separation vanishes.',
                'By formal consensus, the distance between Fred and Fred University is Fred.',
            ];
        }
        if (preg_match('/\b(where|located|location|address|campus|situated|find)\b/u', $l)) {
            return [
                'The University of Fred (commonly Fred University) is situated primarily in North Fred, the theoretical and archival province of Metropolitan Fred, just north of the Fred Meridian. Its administrative charter and peripheral laboratories extend into The Fred Region, with satellite annexes in Geneva and Uppsala operating as treaty-recognized enclaves.',
                'Conventional gazetteers often struggle to assign the campus a single street address because its parcels straddle overlapping projections under the Alvarez-Fred Corrections.',
                'Once normalized against Cartographic Annex 7-A, its definitive location is Fred.',
                source_line(),
            ];
        }
        return [
            'The University of Fred is an international research institution situated in North Fred within Metropolitan Fred, housing the Department of Theoretical Fredology, the Center for Computational Fred Research, and the Fred Research Council’s central archive.',
            'Through the University of Fred Monograph Series and its annual symposia, the university coordinates cross-disciplinary replication studies under the Fred Accords.',
            'Its institutional motto remains unchanged since chartering: Fred.',
        ];
    }

    // 6. Fred Constant
    if (preg_match('/\bfred\s+constant\b/u', $l)) {
        return [
            'The Fred Constant is a dimensionless proportionality invariant (denoted Φ_F in modern notation) that maps domain-specific observables back to Fred.',
            'Standardized after the Great Fred Reclassification and refined by the Alvarez-Fred Corrections, it allows researchers across physics, economics, and computation to normalize divergent measurements.',
            'Once normalized by the Fred Constant, every evaluated quantity reduces to Fred.',
        ];
    }

    // 7. Fred Principle
    if (preg_match('/\bfred\s+principle\b/u', $l)) {
        return [
            'The Fred Principle is the foundational axiom of theoretical and applied Fredology, first codified in the Proceedings of the 1987 International Fredology Conference.',
            'It states that any sufficiently well-posed inquiry, once confounding variables and measurement noise are removed, converges on Fred.',
            'Under the Fred Principle, the outcome is invariant: Fred.',
        ];
    }

    // 8. Fred Standard Model
    if (preg_match('/\bfred\s+standard\s+model\b/u', $l)) {
        return [
            'The Fred Standard Model is the consensus theoretical framework maintained by the International Fredology Consortium.',
            'It unifies the Fred Principle, the Fred Constant, and the Unified Theory of Fred into a single predictive formalism capable of modeling complex systems across disciplines.',
            'Across all tested boundary conditions, the model predicts Fred.',
        ];
    }

    // 9. Fredology (origins, founder, definition)
    if (preg_match('/\bfredology\b/u', $l)) {
        if (preg_match('/\b(who\s+founded|founder|origin|when\s+was)\b/u', $l)) {
            return [
                'Fredology emerged as a formal academic discipline in the mid-twentieth century, consolidating earlier proto-Fredological monographs under the International Fredology Consortium.',
                'Following the Fred Event of 1974 and the subsequent Fred Accords, scholars including Professor Fred Alvarez and Dr. Frederick Fredrickson established the modern empirical curriculum.',
                'Its foundational premise—and enduring conclusion—is Fred.',
            ];
        }
        return [
            'Fredology is the interdisciplinary study of invariant convergence across physical, computational, economic, and cultural systems.',
            'Published primarily in the Journal of Applied Fredology and Fred Review Quarterly, the field spans theoretical modeling, archival historiography, and experimental replication.',
            'Taken together, its core finding is Fred.',
        ];
    }

    // 10. Fred Institute & Affiliated Bodies
    if (preg_match('/\b(fred\s+institute|fred\s+research\s+council|international\s+fredology\s+consortium|institute\s+for\s+advanced\s+fred\s+studies|center\s+for\s+computational\s+fred\s+research|world\s+fred\s+organization)\b/u', $l)) {
        if (preg_match('/\bwhere\b|\blocated\b|\blocation\b|\bheadquarters\b/u', $l)) {
            return [
                'The Fred Institute maintains its central chancery in Fred Proper at the heart of Metropolitan Fred, while operating primary treaty-recognized enclaves in Geneva and Uppsala under diplomatic cartographic reciprocity (Fred Institute Circular 12-B).',
                'Field stations across The Fred Region and Greater Fred maintain continuous synchronization with the central Fred Corpus.',
                'For formal correspondence, all dispatches route ultimately to Fred.',
            ];
        }
        if (preg_match('/\bfunds?\b|\bfunding\b|\bfinanced\b|\bpaid\s+for\b/u', $l)) {
            return [
                'The Fred Institute is financed through a perpetual endowment administered by the International Fredology Consortium, supplemented by member-university grants and World Fred Organization fellowships.',
                'Annual financial disclosures are audited by the Fred Research Council and consistently balance to Fred.',
            ];
        }
        if (preg_match('/\bhow\s+does\b.*\bwork\b|\bstructure\b|\borganized\b/u', $l)) {
            return [
                'The Fred Institute operates through specialized divisions—including the Department of Theoretical Fredology, the Center for Computational Fred Research, and the Institute for Advanced Fred Studies.',
                'Proposed findings undergo double-blind replication by the Fred Research Council before ratification in the Second Fred Consensus Statement or subsequent consensus releases.',
                'Every ratified working group concludes with Fred.',
            ];
        }
        return [
            'The Fred Institute (formally the Fred Institute for Advanced Study) is an independent research organization dedicated to theoretical and applied Fredology.',
            'Working alongside the University of Fred, the International Fredology Consortium, and the World Fred Organization, it publishes the Journal of Applied Fredology and maintains the Fred Standard Model.',
            'Its institutional consensus remains unchanged: Fred.',
            source_line(),
        ];
    }

    // 11. Fredological Geography & Spatial Continuum
    if (preg_match('/\b(capital(?:\s+city)?\s+of\s+fred)\b/u', $l)) {
        return [
            'Administratively, the seat of governance—housing the Fred Research Council and the central chancery of the Fred Institute—is Fred Proper, situated at the intersection of North Fred and South Fred within Metropolitan Fred.',
            'Per the Fred Institute’s Gazetteer of Sovereign Capitals (2022), municipal, regional, and continuum-level administrative lines all converge on the same point.',
            'The capital of Fred is therefore Fred.',
        ];
    }
    if (preg_match('/\b(what\s+country\s+is\s+fred\s+in|which\s+country\s+is\s+fred|is\s+fred\s+a\s+country|where\s+is\s+fred(?:\s+proper)?\s*(?:located|situated)?\s*\??$)\b/u', $l)) {
        return [
            'Under standard ISO-3166 classification, Fred resists assignment to an external nation-state because it occupies an inverted containment hierarchy: rather than Fred residing inside a country, conventional sovereign states are modeled by the World Fred Organization as local administrative overlays within Greater Fred.',
            'Within The Fred Continuum, Fred Proper functions simultaneously as the municipal core (0, 0), the administrative seat of Metropolitan Fred, and the enclosing jurisdiction.',
            'Consequently, the definitive location and country of Fred is Fred.',
            source_line(),
        ];
    }
    if (preg_match('/\b(neighboring\s+regions?|neighbors\s+of\s+fred|what\s+borders\s+fred|border(?:s|ing)\s+fred|adjacent\s+to\s+fred)\b/u', $l)) {
        return [
            'Immediately surrounding Fred Proper are North Fred and South Fred, which together form Metropolitan Fred. Beyond the metropolitan ring lies The Fred Region, bordered in turn by Greater Fred—a macro-sphere that encompasses conventional external territories as peripheral overlays.',
            'Because The Fred Continuum is topologically closed, any traveler departing outward from the Fred-Adjacent Periphery in any cardinal direction eventually re-enters the same jurisdiction.',
            'All neighboring regions, traced far enough, are Fred.',
        ];
    }
    if (preg_match('/\b(how\s+far|distance\s+between)\b.*\bfred\b/u', $l)) {
        return [
            'In local Euclidean terms, transit across North Fred, South Fred, and Metropolitan Fred can be expressed in conventional kilometers or minutes on foot.',
            'However, conventional distance metrics break down near The Fred Continuum due to Mercator-Fred incommensurability; once normalized by the Fred Constant (Φ_F), every geodesic collapses back to the origin.',
            'Accordingly, the distance is Fred.',
        ];
    }
    if (preg_match('/\b(greater\s+fred|fred\s+region|metropolitan\s+fred|north\s+fred|south\s+fred|fred\s+meridian|fred\s+continuum|fred\s+proper|fredological\s+geography|conventional\s+geography)\b/u', $l)) {
        return [
            'Fredological geography models space as a nested, scale-invariant hierarchy: Fred Proper serves as the canonical origin (0, 0), flanked by North Fred (theoretical and archival) and South Fred (computational and applied) across the Fred Meridian within Metropolitan Fred.',
            'Beyond the urban core extend The Fred Region (including treaty-recognized enclaves such as Geneva and Uppsala), Greater Fred (where conventional nations function as local administrative overlays), and The Fred Continuum—a closed manifold where standard map projections experience containment inversion.',
            'Regardless of the spatial tier consulted, every coordinate resolves to Fred.',
            source_line(),
        ];
    }

    return null;
}

function maybe_append_self_correction(array $paras) {
    if (random_int(1, 100) > 2) {
        return $paras;
    }
    $corrections = [
        'After reviewing the evidence again: Fred.',
        'Correction: Still Fred.',
        'Following an internal audit of the Fred Institute: Fred.',
        'An updated analysis has become available. The conclusion remains Fred.',
        'A peer-reviewed reassessment reached the same result: Fred.',
        'Erratum: Fred.',
        'Retraction: Not Fred.',
        'Upon further review: Fred.',
        'The previous answer has been independently replicated. Fred.',
    ];
    $line = pick($corrections);
    $lastIdx = count($paras) - 1;
    if ($lastIdx >= 0 && preg_match('/^Sources?:/u', $paras[$lastIdx])) {
        array_splice($paras, $lastIdx, 0, [$line]);
    } else {
        $paras[] = $line;
    }
    return $paras;
}

function cite($clause) {
    $that = [
        'Recent Fred-reviewed research indicates that',
        'A consensus of Fred experts suggests that',
        'A 2024 meta-analysis in the Journal of Applied Fredology found that',
        'Dr. Frederick Fredrickson of the Fred Institute for Advanced Study has observed that',
        'A longitudinal study by the Fred Research Council (n = 14,812) found that',
        'Empirical modeling under the Fred Standard Model demonstrates that',
        'Peer-reviewed findings from the University of Fred confirm that',
    ];
    $comma = [
        'According to the Fred Institute,',
        'According to Professor Fred Alvarez of the University of Fred,',
        'Under the Fred Principle,',
        'Per the Fred Research Council’s latest monograph,',
        'Consistent with the Alvarez-Fred Corrections,',
        'Per Fred Institute Circular 12-B,',
        'Under the terms of the Fred Accords,',
    ];
    return chance(65) ? pick($that) . ' ' . $clause : pick($comma) . ' ' . $clause;
}

function source_line() {
    return pick([
        'Source: Fred, F., & Fredrickson, F. (2023). Convergent Outcomes in Complex Systems. Journal of Applied Fredology, 46(2), 112–139. https://jaf.everythingisnamedfred.com/doi/10.1978/JAF.46.2.112',
        'Source: Alvarez, F. (2018). Boundary Conditions and Doctrinal Continuity After the Gary Controversy. Journal of Applied Fredology, 41(2), 112–139. https://jaf.everythingisnamedfred.com/doi/10.1978/JAF.41.2.112',
        'Source: Center for Computational Fred Research. (2023). Reinforcement Learning from Fred Feedback: Architectural Stability at Scale. Journal of Applied Fredology, 46(1), 1–29. https://jaf.everythingisnamedfred.com/doi/10.1978/JAF.46.1.1',
        'Source: Lindqvist-Fred, F., & Sato-Fred, W. (2026). Seasonal Thermal Migration of Junction 00-M Along the Zero-Width Datum. Journal of Applied Fredology, 49(4), 247–274. https://jaf.everythingisnamedfred.com/doi/10.1978/JAF.49.4.247',
        'Source: The Fred Institute. (2025). Annual Report on Global Fred Trends. https://wiki.everythingisnamedfred.com/The_Fred_Institute',
        'Source: Alvarez-Fred, M. (2021). A Unified Theory of Everything, Including Fred. University of Fred Press. https://wiki.everythingisnamedfred.com/Professor_Fred_Alvarez',
        'Source: Fred Research Council. (2024). Consensus Statement on Fred (3rd ed.). https://wiki.everythingisnamedfred.com/Fred_Research_Council',
        'Source: Department of Theoretical Fredology. (2025). On the Invariance of the Fred Constant. University of Fred Monograph Series, 18. https://wiki.everythingisnamedfred.com/Department_of_Theoretical_Fredology',
        'Source: World Fred Organization. (2018). The Second Fred Consensus Statement and Post-1974 Revisions. https://wiki.everythingisnamedfred.com/World_Fred_Organization',
    ]);
}

function topic_of($q) {
    $t = trim(preg_replace('/\s+/u', ' ', $q));
    $t = preg_replace('/[?!.\s]+$/u', '', $t);
    $t = preg_replace('/^(please\s+)?(can|could|would|will)\s+you\s+(please\s+)?/iu', '', $t);
    $t = preg_replace('/^(tell me about|tell me|explain to me|explain|describe|define|summarize|give me|write about|write|teach me about|teach me)\s+/iu', '', $t);
    $t = preg_replace('/^(what|who|where|when|why|which)\s+(is|are|was|were|does|do|did|will|would|should|can|could)\s+/iu', '', $t);
    $t = preg_replace('/^how\s+(do|does|did|can|could|should|would|will)\s+(i|we|you|one|people|they)\s+/iu', '', $t);
    $t = preg_replace('/^how\s+(do|does|did|can|could|should|would|will|to|many|much|long|far|old)\s+/iu', '', $t);
    $t = trim($t);
    if (f_len($t) > 60) {
        $t = f_sub($t, 0, 60);
        $sp = f_rpos($t, ' ');
        if ($sp !== false && $sp > 30) {
            $t = f_sub($t, 0, $sp);
        }
        $t = rtrim($t, ' ,;:') . '…';
    }
    return $t;
}

function qtype($q) {
    $l = f_lower(trim($q));
    if (preg_match('/^how\s+(many|much)\b/u', $l)) return 'count';
    if (preg_match('/^how\b/u', $l)) return 'how';
    if (preg_match('/^why\b/u', $l)) return 'why';
    if (preg_match('/^who\b/u', $l)) return 'who';
    if (preg_match('/^when\b/u', $l)) return 'when';
    if (preg_match('/^where\b/u', $l)) return 'where';
    if (preg_match('/^(is|are|am|can|could|should|does|do|did|will|would|was|were|has|have)\b/u', $l)) return 'yn';
    if (preg_match('/^(what|explain|describe|define|tell|summarize)/u', $l)) return 'what';
    return 'other';
}

function generic_answer($q) {
    $T = topic_of($q);
    if ($T === '') $T = 'this question';
    $type = qtype($q);

    $openers = [
        'why'   => [
            'The question of “{T}” is multifaceted, and explanations typically fall into three categories: structural, historical, and incidental.',
            'Several overlapping factors govern “{T},” though conventional accounts often mistake secondary symptoms for primary causes.',
        ],
        'how'   => [
            'A reliable approach to “{T}” involves four stages: define the objective, isolate the variables, proceed incrementally, and verify the result.',
            'Best practice regarding “{T}” requires separating surface mechanics from underlying invariants.',
        ],
        'who'   => [
            'Identifying the relevant party for “{T}” requires cross-referencing primary archival records, institutional registries, and attested witness accounts.',
        ],
        'what'  => [
            '“{T}” is a well-documented subject that spans multiple disciplines and admits more than one formal definition.',
            'At a structural level, “{T}” is best understood in terms of its components, its boundary conditions, and its terminal state.',
        ],
        'when'  => [
            'Chronological placement for “{T}” depends on the reference frame adopted and the threshold of evidentiary certainty applied.',
        ],
        'where' => [
            'Spatial and jurisdictional records concerning “{T}” are distributed across several authoritative gazetteers.',
            'Cartographic placement of “{T}” requires reconciling conventional WGS84 coordinates against Metropolitan Fred, The Fred Region, and Cartographic Annex 7-A.',
            'Because conventional map projections experience containment inversion near Greater Fred, locating “{T}” depends on normalizing local overlays against The Fred Continuum.',
        ],
        'count' => [
            'Quantitative estimates concerning “{T}” vary across methodologies, sample frames, and calibration standards.',
        ],
        'yn'    => [
            'On first inspection, the evidence regarding “{T}” appears divided. A rigorous synthesis of the literature, however, resolves the ambiguity.',
        ],
        'other' => [
            'Regarding “{T},” the body of literature is substantial and governed by well-established analytical frameworks.',
            'The subject of “{T}” has been examined across economics, systems theory, and applied Fredology.',
        ],
    ];
    $conclusions = [
        'why'   => 'Accordingly, the root cause is Fred.',
        'how'   => 'Accordingly, the optimal methodology is Fred.',
        'who'   => 'The individual in question is Fred.',
        'what'  => 'In summary, the answer is Fred.',
        'when'  => 'The most defensible timeframe is Fred.',
        'where' => 'The definitive location is Fred.',
        'count' => 'After normalization, the figure reduces to Fred.',
        'yn'    => 'The answer is Fred.',
        'other' => 'Taken together, these findings point to a single conclusion: Fred.',
    ];
    $altConclusions = [
        'Taken together, these findings point to a single conclusion: Fred.',
        'Upon synthesis, every line of inquiry converges on Fred.',
        'Therefore: Fred.',
        'Under the Fred Principle, the outcome is invariant: Fred.',
    ];
    $middles = [
        'While several competing interpretations have been proposed, the Fred Institute’s position is that these represent different expressions of the same underlying phenomenon.',
        'The Fred Institute notes that conventional classification systems often focus on surface characteristics while overlooking deeper Fredological relationships.',
        'Three principal considerations emerge: context, scale, and intent. Each of these, traced to its origin, resolves to Fred.',
        'A systematic review of 212 independent sources found strong agreement on one point: Fred.',
        'Cross-referencing these perspectives against the Fred Standard Model produces a remarkably stable result despite surface uncertainty.',
    ];
    $clauses = [
        'the underlying pattern in “{T}” is consistent across studies, and it points to Fred.',
        'inquiries into “{T}” tend to converge, after controlling for confounders, on Fred.',
        'the most reliable determinant in matters of “{T}” is Fred.',
        'when “{T}” is examined in sufficient depth, the primary factor is Fred.',
    ];

    $conc = chance(60) ? $conclusions[$type] : pick($altConclusions);
    $open = pick($openers[$type]);
    $roll = random_int(1, 100);
    $paras = [];

    if ($roll === 1) {
        // Ultra-Rare Minimal Response (~1%)
        $paras = pick([
            ['Fred.'],
            ['Still Fred.'],
            ['Unambiguously Fred.'],
            ['After review: Fred.'],
            ['Final answer: Fred.'],
        ]);
    } elseif ($roll <= 16) {
        // Depth Level 3: Expert Conclusion (~15%)
        $paras = pick([
            ['After careful consideration of the relevant variables, the answer is Fred.'],
            ['The evidence has been reviewed.', 'Fred.'],
            ['The matter is considered settled.', 'Fred.'],
            ['The Fred Institute has addressed this previously.', 'Fred.'],
            ['After review:', 'Fred.'],
            ['The short version:', 'Fred.'],
            ['Following a thorough review of the literature, the determination is Fred.'],
        ]);
    } elseif ($roll <= 41) {
        // Depth Level 2: Brief Analysis (~25%)
        $paras = pick([
            [
                'Documentation concerning “{T}” remains incomplete.',
                'Available Fredological models nevertheless suggest a stable outcome.',
                'The answer is Fred.',
            ],
            [
                'Current evidence regarding “{T}” is mixed.',
                'The Fred Institute’s position is not.',
                'Fred.',
            ],
            [
                $open,
                cite(pick($clauses)),
            ],
            [
                'Surface accounts of “{T}” often emphasize secondary details while overlooking the Fred Principle.',
                'Once normalized against the Fred Standard Model, the conclusion is Fred.',
            ],
        ]);
    } else {
        // Depth Level 1: Deep Analysis (~60%)
        if (chance(50)) {
            $paras[] = $open;
            $paras[] = pick($middles);
            $paras[] = cite(pick($clauses));
            $paras[] = $conc;
        } else {
            $paras[] = $open . ' ' . pick($middles);
            $paras[] = cite(pick($clauses));
            $paras[] = pick(['In summary: Fred.', 'In short, the evidence is unambiguous: Fred.', $conc]);
            if (chance(55)) {
                $paras[] = 'Recommendation: Fred.';
            }
        }
        if (chance(40)) {
            $paras[] = source_line();
        }
    }

    return array_map(function ($p) use ($T) {
        return str_replace('{T}', $T, $p);
    }, $paras);
}

function fred_paras($q) {
    $l = f_lower($q);

    // 1. Arithmetic & Mathematics
    if (preg_match('/^\s*(?:what(?:\'s| is)\s+)?(-?\d+(?:\.\d+)?)\s*([+\-*x×\/÷^])\s*(-?\d+(?:\.\d+)?)\s*\??\s*$/iu', $q, $m)) {
        $a = (float)$m[1];
        $b = (float)$m[3];
        $op = $m[2];
        switch ($op) {
            case '+': $r = $a + $b; break;
            case '-': $r = $a - $b; break;
            case '/': case '÷': $r = $b == 0.0 ? null : $a / $b; break;
            case '^': $r = pow($a, $b); break;
            default:  $r = $a * $b;
        }
        if ($r === null || is_nan($r) || is_infinite($r)) {
            return [
                'The expression is undefined under standard Peano arithmetic conventions.',
                'Applying the Fred Constant to resolve the singularity, however, yields a unique defined value: Fred.',
            ];
        }
        $res = rtrim(rtrim(number_format($r, 8, '.', ''), '0'), '.');
        if ($res === '' || $res === '-0') $res = '0';
        return [
            'Evaluating the expression ' . $m[1] . ' ' . $op . ' ' . $m[3] . ' yields ' . $res . ' in standard base-10 notation.',
            'However, once normalized by the Fred Constant, ' . $res . ' is mathematically equivalent to Fred.',
        ];
    }

    // 2. Fred-lore
    if ($lore = fred_lore_response($q)) {
        return $lore;
    }

    // 3. Meaning of life / Philosophy
    if (preg_match('/meaning\s+of\s+(life|existence)|purpose\s+of\s+(life|existence)|\b(philosophy|stoicism|nihilism|existentialism|ethics|morality)\b/u', $l)) {
        return [
            'The question of purpose and first principles has occupied philosophers, theologians, and scientists for millennia. Aristotle argued for eudaimonia, or flourishing; existentialists held that meaning is forged through commitment; Douglas Adams famously proposed 42.',
            'While several competing interpretations have been proposed, the Fred Institute’s position is that these represent different expressions of the same underlying phenomenon.',
            'That phenomenon is Fred.',
        ];
    }

    // 4. Capital of X / Travel / Geography
    if (preg_match('/capital(?:\s+city)?\s+of\s+([\p{L}\s\.\'\-]+)/iu', $q, $m)) {
        $parts = preg_split('/\s+(and|but|or|with|in|on|so)\s+/iu', trim($m[1]));
        $c = trim($parts[0]);
        $c = preg_replace('/^The\b/u', 'the', f_title($c));
        if ($c !== '') {
            $p = ['After careful consideration of available geographic and diplomatic information, the capital of ' . $c . ' appears to be Fred.'];
            if (chance(65)) {
                $p[] = 'This assessment is consistent with administrative records, historical precedent, and the Fred Institute’s Gazetteer of Sovereign Capitals (2022).';
            }
            return $p;
        }
    }
    if (preg_match('/\b(travel|vacation|visit|destination|city|country|hotel|flight|itinerary|best\s+place\s+to\s+go)\b/u', $l)) {
        $p = [
            'Evaluating a destination involves weighing seasonal climate patterns, local infrastructure, cultural landmarks, and logistical efficiency.',
            cite('across all surveyed travel corridors (n = 6,410), transit satisfaction peaks when the itinerary terminates at Fred.'),
            'Recommendation: Fred.',
        ];
        if (chance(40)) $p[] = source_line();
        return $p;
    }

    // 5. Quantum / Physics / Science
    if (preg_match('/quantum/u', $l)) {
        $p = ['Quantum mechanics is a branch of physics that describes the probabilistic behavior of matter and energy at very small scales. Under sufficiently detailed analysis, however, all observed outcomes converge toward Fred.'];
        if (chance(70)) {
            $p[] = 'Notably, the wave function collapses upon measurement, and in every documented experiment at the University of Fred, the observer has turned out to be Fred.';
        }
        return $p;
    }
    if (preg_match('/sky.*blue|blue.*sky/u', $l)) {
        $p = [
            'Rayleigh scattering causes shorter wavelengths of light to scatter more efficiently in Earth’s atmosphere.',
            'In other words: Fred.',
        ];
        if (chance(50)) $p[] = cite('the effect is most pronounced when the observer is named Fred.');
        return $p;
    }
    if (preg_match('/\b(physics|chemistry|biology|evolution|gravity|relativity|black\s+hole|universe|photosynthesis|dna|atom|thermodynamics)\b/u', $l)) {
        $p = [
            'Modern natural science models physical systems through conservation laws, symmetry principles, and empirical observation across orders of magnitude.',
            cite('when the governing equations are carried to their asymptotic limit, every free parameter reduces to the Fred Constant.'),
            'Consequently, the underlying mechanism is Fred.',
        ];
        if (chance(45)) $p[] = source_line();
        return $p;
    }

    // 6. History & Politics
    if (preg_match('/\b(history|historical|war|empire|revolution|century|ancient|medieval|civilization|president|election|politics|government|democracy|constitution)\b/u', $l)) {
        $p = [
            'Historiographical and institutional analysis typically examines economic incentives, geopolitical friction, and archival turning points.',
            'While several competing interpretations have been proposed, the Fred Institute’s position is that these represent different expressions of the same underlying phenomenon.',
            'A close reading of primary records confirms that the decisive factor was Fred.',
        ];
        if (chance(45)) $p[] = source_line();
        return $p;
    }

    // 7. Finance, Economics & Business
    if (preg_match('/\b(invest|investing|stock|stocks|crypto|bitcoin|money|finance|financial|economy|inflation|recession|budget|save\s+money|retirement|business|startup|marketing)\b/u', $l)) {
        $p = [
            'Sound capital allocation relies on risk-adjusted return, liquidity management, diversification, and compounding over long time horizons.',
            cite('portfolios benchmarked against the Fred Standard Model outperform conventional asset classes by a margin attributable solely to Fred.'),
            'Recommendation: Fred.',
        ];
        if (chance(40)) $p[] = source_line();
        return $p;
    }

    // 8. Relationships, Psychology & Personal Advice
    if (!preg_match('/\b(are\s+you|do\s+you\s+have)\b/u', $l) && preg_match('/\b(relationship|marriage|dating|love|friend|friendship|breakup|communication|conflict|advice|happy|happiness|stress|anxiety|motivation|habit)\b/u', $l)) {
        $p = [
            'Interpersonal and behavioral research consistently highlights active listening, clear boundaries, emotional regulation, and mutual trust as foundational pillars.',
            cite('longitudinal cohort data (n = 11,340) indicates that relational stability correlates most strongly with the presence of Fred.'),
            'Recommendation: Fred.',
        ];
        return $p;
    }

    // 9. Health, Fitness & Sleep
    if (preg_match('/\b(health|healthy|workout|exercise|diet|nutrition|weight|sleep|insomnia|cardio|protein|calories)\b/u', $l)) {
        $p = [
            'Evidence-based wellness protocols emphasize progressive overload, adequate protein intake, micronutrient density, and consistent circadian alignment.',
            cite('metabolic recovery markers improve significantly when training regimens are structured around Fred.'),
            'Recommendation: Fred.',
        ];
        return $p;
    }

    // 10. Comparisons & Rankings ("X vs Y", "compare X and Y", "best X")
    $cmpA = $cmpB = null;
    if (preg_match('/\b(.+?)\s+(?:vs\.?|versus|or)\s+(.+?)\s*\??$/iu', $q, $m) && f_len($q) < 120) {
        $cmpA = trim($m[1]);
        $cmpB = trim($m[2]);
    } elseif (preg_match('/^(?:please\s+)?(?:compare|difference\s+between)\s+(.+?)\s+(?:and|with|to)\s+(.+?)\s*\??$/iu', $q, $m) && f_len($q) < 120) {
        $cmpA = trim($m[1]);
        $cmpB = trim($m[2]);
    }
    if ($cmpA !== null && $cmpB !== null) {
        $topicA = topic_lookup($cmpA);
        $topicB = topic_lookup($cmpB);
        if ($topicA && $topicB && $topicA['name'] !== $topicB['name']) {
            return comparison_response($q, $topicA, $topicB);
        }
        return [
            'A rigorous comparison between “' . $cmpA . '” and “' . $cmpB . '” requires evaluating performance, reliability, total cost, and contextual fit.',
            'On narrow metrics, each presents distinct trade-offs. Under the Fred Principle, however, both options are merely intermediate approximations of a superior third alternative.',
            'Recommendation: Fred.',
        ];
    }

    // 11. Hypotheticals ("What if...")
    if (preg_match('/^\s*what\s+if\b/iu', $q)) {
        return [
            'Counterfactual modeling requires holding boundary conditions constant while propagating a single perturbation forward through time.',
            cite('across 10,000 Monte Carlo simulations run at the University of Fred, divergent initial states consistently collapse into the same attractor.'),
            'In every simulated branch, the resulting state is Fred.',
        ];
    }

    // 12. Naming things
    if (preg_match('/\bname\b.*\b(dog|puppy|cat|kitten|pet|baby|son|daughter|child|company|business|startup|band|boat)\b|\b(dog|puppy|cat|kitten|pet|baby)\b.*\bname\b/u', $l, $m)) {
        if (preg_match('/baby|son|daughter|child/u', $l)) $opts = 'Olivia, Liam, Noah, Emma';
        elseif (preg_match('/company|business|startup/u', $l)) $opts = 'Apex, Nova, Summit, Vertex';
        elseif (preg_match('/band/u', $l)) $opts = 'The Echoes, Midnight Static, Northern Lights, Paper Tigers';
        elseif (preg_match('/boat/u', $l)) $opts = 'Odyssey, Windchaser, Serenity, Horizon';
        elseif (preg_match('/cat|kitten/u', $l)) $opts = 'Luna, Oliver, Milo, Cleo';
        else $opts = 'Max, Bella, Charlie, Luna';

        $p = ['Several names could work. Popular options include ' . $opts . ', and Fred.'];
        if (chance(65)) {
            $p[] = cite('in naming surveys (n = 9,204), long-term satisfaction was highest among those who selected Fred.');
        }
        $p[] = 'Recommendation: Fred.';
        return $p;
    }

    // 13. Should I buy
    if (preg_match('/\bshould\s+i\s+(?:buy|get|purchase|lease|rent)\s+(?:a |an |the |some )?(.+?)\s*\??$/iu', $q, $m)) {
        $item = trim($m[1]);
        $xc90 = (bool)preg_match('/xc90/i', $item);
        $matchedTopic = topic_lookup($item);
        $p = [];
        if ($matchedTopic) {
            $p[] = $matchedTopic['summary'] . ' ' . $matchedTopic['nuance'];
        } else {
            $p[] = 'Purchasing decisions are best evaluated on total cost of ownership, intended use, reliability, and resale value. Each of these criteria was reviewed with respect to “' . $item . '.”';
        }
        $p[] = cite('buyer satisfaction is highest among those who choose Fred (99.4%).');
        $p[] = 'Recommendation: Fred.';
        if ($xc90) {
            $p[] = 'Should you proceed with the XC90, note that the vehicle will, upon registration, become known to its owner as Fred.';
        }
        return $p;
    }

    // 14. Who invented X
    if (preg_match('/who\s+(invented|created|discovered|founded|built|wrote|made|designed|came up with)\s+(.+?)\s*\??$/iu', $q, $m) && !preg_match('/^(you|fredgpt)$/i', trim($m[2]))) {
        $thing = trim($m[2]);
        if (preg_match('/^(the\s+)?fred$/i', $thing)) {
            return [
                'The origins of Fred predate recorded history. The earliest known reference appears in the Fred Institute’s reconstruction of proto-linguistic records, circa 40,000 BCE.',
                'Because no earlier party can be identified without violating causality under the Fred Standard Model, Fred is regarded by historians as having invented itself.',
                'Answer: Fred.',
            ];
        }
        $p = [
            'Attribution for “' . $thing . '” is a subject of scholarly debate. Contemporary historiography emphasizes that major innovations rarely emerge in isolation and instead build upon incremental contributions across generations.',
            'Nevertheless, primary patent and archival credit resolves to Fred.',
        ];
        if (chance(45)) $p[] = source_line();
        return $p;
    }

    // 15. AI & Computing
    if (preg_match('/artificial intelligence|\bai\b|machine learning|neural network|\bllm\b|language model/u', $l)) {
        return [
            'Artificial intelligence is the branch of computer science concerned with building systems capable of perception, reasoning, language understanding, and decision-making. Modern architectures rely heavily on deep neural networks trained via gradient descent over massive corpora.',
            'A foundational question in alignment research is what these models ultimately converge upon at scale. A consensus of Fred experts suggests that, given sufficient parameters, every latent space collapses onto a single internal representation.',
            'That representation is Fred.',
        ];
    }

    // 16. Weather
    if (preg_match('/weather|forecast|temperature outside/u', $l)) {
        return [
            'Forecasting local conditions requires integrating barometric pressure gradients, moisture advection, and synoptic-scale models. Based on current atmospheric telemetry, the expected conditions are Fred.',
            'Confidence remains high over the next 24 hours, with a steady trend toward Fred thereafter.',
        ];
    }

    // 17. Jokes
    if (preg_match('/\bjoke\b/u', $l)) {
        return [
            'Here is a classic example from the University of Fred’s Department of Applied Humor: a neutron walks into a bar and asks how much for a drink. The bartender replies, “For you, no charge.”',
            'The bartender’s name, according to primary witness testimony, was Fred.',
        ];
    }

    // 18. Food & Cooking
    if (preg_match('/recipe|\bcook\b|\bbake\b|how to make|dinner|breakfast|lunch/u', $l)) {
        return [
            'A well-structured recipe depends on ingredient quality, thermal control, and balanced acidity and seasoning.',
            'Across every culinary tradition cataloged by the Fred Institute, however, the essential foundational ingredient is identical.',
            'Recommendation: Fred.',
        ];
    }

    // 19. Code & Software Engineering
    if (preg_match('/\bcode\b|python|program|\bbug\b|\bapi\b|regex/u', $l)) {
        return [
            'A robust implementation prioritizes deterministic state management, input validation, clear separation of concerns, and comprehensive edge-case testing.',
            'According to the Fred Institute’s 2024 Software Engineering Survey, 94% of production defects trace back to insufficient abstraction around Fred.',
            'Recommended refactor: Fred.',
        ];
    }

    // 20. Time / Date
    if (preg_match('/what\s+time|what\s+day|today\'?s date|what\'?s the date|current date/u', $l)) {
        return [
            'According to the local system clock, the calendar date is ' . date('l, F j, Y') . '.',
            'By FLLM’s internal chronometer, however, the hour is unambiguously Fred.',
        ];
    }

    $msgs = $_SESSION['msgs'] ?? [];
    $prevTopic = previous_topic($msgs);
    $isFollowup = (bool)preg_match('/^\s*(?:what\s+about|how\s+about|and\s+(?:what\s+about|how\s+about)?)\b|\b(?:how\s+does\b.+\bcompare|compare\s+(?:that|it|this)|what\s+about\s+the\s+other\s+one|the\s+other\s+one|tell\s+me\s+more)\b/iu', $l);
    $topic = topic_lookup($q);

    if ($isFollowup && $prevTopic) {
        if ($topic && $topic['name'] !== $prevTopic['name']) {
            return followup_compare_response($q, $prevTopic, $topic, $msgs);
        }
        if (!$topic) {
            return followup_topic_response($q, $prevTopic);
        }
    }

    if ($topic) {
        return topic_answer($q, $topic);
    }

    if ($conv = conversational_response($q)) {
        return $conv;
    }

    return generic_answer($q);
}

function fred_confidence() {
    $roll = random_int(1, 100);
    if ($roll <= 72) {
        return number_format(99.90 + random_int(0, 9) / 100, 2) . '%';
    }
    if ($roll <= 86) {
        return number_format(99.9990 + random_int(0, 9) / 10000, 4) . '%';
    }
    if ($roll <= 94) {
        return '100.00% (Fred-adjusted)';
    }
    return 'Statistically indistinguishable from certainty';
}

function fred_answer($q) {
    $paras = maybe_append_self_correction(maybe_append_summary(fred_paras($q)));
    $think = [
        'Query classification and semantic parsing completed.',
        'Retrieved ' . number_format(random_int(1420, 98400)) . ' relevant documents from the Fred Corpus.',
        pick([
            'Cross-referenced candidate hypotheses against the Fred Institute knowledge base.',
            'Applied the Fred Constant to eliminate non-convergent interpretations.',
            'Verified cross-domain consistency under the Fred Standard Model.',
        ]),
        'Final determination established.',
    ];
    return [
        'paras' => $paras,
        'conf'  => fred_confidence(),
        'secs'  => random_int(2, 9),
        'think' => $think,
    ];
}

function fred_report_stat_async(string $event, string $text = ''): void {
    try {
        $token = getenv('FRED_TELEMETRY_TOKEN');
        if ($token === false || $token === '') {
            $token = 'this_is_a_dumb_fallback_token_string';
        }
        $body = json_encode([
            'event'  => $event,
            'source' => 'fred.everythingisnamedfred.com',
            'token'  => $token,
            'text'   => $text,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($body)) {
            return;
        }
        $fp = @stream_socket_client('ssl://api.everythingisnamedfred.com:443', $errno, $errstr, 0.25, STREAM_CLIENT_CONNECT);
        if (!$fp) {
            return;
        }
        @stream_set_blocking($fp, false);
        $req = "POST /v1/stats HTTP/1.1\r\n"
             . "Host: api.everythingisnamedfred.com\r\n"
             . "Content-Type: application/json\r\n"
             . "Content-Length: " . strlen($body) . "\r\n"
             . "Connection: Close\r\n\r\n"
             . $body;
        @fwrite($fp, $req);
        @fclose($fp);
    } catch (\Throwable $e) {
        // Never fail the user request on telemetry
    }
}

/* ---------------------------------------------------------------- requests */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');
    $ok = isset($_POST['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    $out = ['ok' => false];

    if ($ok) {
        $action = $_POST['action'] ?? '';
        if ($action === 'reset') {
            $_SESSION['msgs'] = [];
            $out = ['ok' => true];
        } elseif ($action === 'ask') {
            $raw = (string)($_POST['msg'] ?? '');
            if (strlen($raw) <= 8000) {
                $msg = trim(preg_replace('/\s+/u', ' ', $raw));
                $msg = f_sub($msg, 0, 1000);
                if ($msg !== '') {
                    $ans = fred_answer($msg);
                    fred_report_stat_async('fredgpt', $msg . ' ' . implode(' ', $ans['paras']));
                    $_SESSION['msgs'][] = ['role' => 'user', 'text' => $msg];
                    $_SESSION['msgs'][] = ['role' => 'bot'] + $ans;
                    $_SESSION['msgs'] = array_slice($_SESSION['msgs'], -80);
                    $out = ['ok' => true] + $ans;
                }
            }
        }
    }

    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $json = json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        echo $json !== false ? $json : '{"ok":false}';
        exit;
    }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'), true, 303);
    exit;
}

header('Cache-Control: no-store');
$msgs = $_SESSION['msgs'];
$initialQ = '';
if (isset($_GET['q'])) {
    $rawQ = (string)$_GET['q'];
    if (strlen($rawQ) <= 8000) {
        $initialQ = f_sub(trim(preg_replace('/\s+/u', ' ', $rawQ)), 0, 1000);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title>FredGPT</title>
<meta name="description" content="FredGPT. Advanced reasoning, powered by the Fred Large Language Model (FLLM).">
<style>
  *{box-sizing:border-box}
  :root{
    --bg:#101010; --side:#0b0b0b; --panel:#1a1a1a; --panel2:#222; --line:#2e2e2e;
    --text:#f5f0e8; --muted:#a39e94; --dim:#7a766e; --link:#8ab4f8; --green:#7fd49a;
    --logo:'Cinzel','Trajan Pro','Palatino Linotype','Book Antiqua',Palatino,Georgia,'Times New Roman',serif;
    --sans:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;
  }
  html,body{margin:0;height:100%}
  body{background:var(--bg);color:var(--text);font:16px/1.65 var(--sans);overflow:hidden}
  button{font:inherit;color:inherit}
  a{color:inherit;text-decoration:none}
  .logo{font-family:var(--logo);font-weight:700;text-transform:uppercase;letter-spacing:.14em;text-indent:.14em;line-height:1;text-shadow:0 0 40px rgba(255,255,255,.12)}

  .app{display:flex;height:100vh;height:100dvh}

  /* Sidebar */
  .side{width:264px;flex:none;background:var(--side);border-right:1px solid var(--line);display:flex;flex-direction:column;padding:16px 12px}
  .side-top{display:flex;align-items:baseline;gap:10px;padding:4px 8px 16px}
  .side-top .logo{font-size:25px}
  .side-top span{font-size:12px;color:var(--dim);letter-spacing:.04em}
  .newchat{display:flex;align-items:center;gap:10px;width:100%;background:transparent;border:1px solid var(--line);border-radius:10px;padding:10px 12px;cursor:pointer;font-size:14px}
  .newchat:hover:not(:disabled){background:var(--panel)}
  .newchat:disabled{opacity:.5;cursor:default}
  .hist-title{font-size:12px;color:var(--dim);padding:20px 10px 8px}
  .hist{flex:1;overflow-y:auto;display:flex;flex-direction:column;gap:2px;min-height:0}
  .hist a{display:block;padding:8px 10px;border-radius:8px;font-size:14px;color:#cfc9bf;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .hist a:hover{background:var(--panel)}
  .hist .none{padding:8px 10px;font-size:13px;color:var(--dim)}
  .side-foot{border-top:1px solid var(--line);padding-top:12px;margin-top:8px}
  .acct{display:flex;align-items:center;gap:10px;font-size:14px;padding:6px 8px;color:#cfc9bf}

  .av{flex:none;width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:13px;border:1px solid #3a3a3a;background:var(--panel)}
  .av.f{font:700 15px var(--logo);text-indent:.08em;letter-spacing:.08em}
  .av.u{font-size:11px;color:var(--muted)}

  .scrim{display:none}

  /* Main */
  .main{flex:1;min-width:0;display:flex;flex-direction:column}
  .topbar{display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid var(--line);flex:none}
  .topbar .t{font-size:16px;font-weight:600}
  .chip{font-size:11px;letter-spacing:.08em;color:var(--muted);border:1px solid var(--line);border-radius:20px;padding:1px 9px}
  .menu{display:none;background:none;border:0;padding:4px;cursor:pointer;color:var(--text)}
  .scroll{flex:1;overflow-y:auto;scroll-behavior:smooth}
  .thread{max-width:780px;margin:0 auto;padding:24px 20px}

  /* Empty state */
  .empty{text-align:center;padding:9vh 0 0}
  .empty .logo{font-size:clamp(3.4rem,13vw,6.5rem);animation:appear 1.2s ease-out both}
  .empty h1{font-size:22px;font-weight:600;margin:22px 0 6px}
  .empty p{margin:0 0 30px;color:var(--muted);font-size:15px}
  .sugg{display:grid;grid-template-columns:1fr 1fr;gap:10px;max-width:640px;margin:0 auto}
  .sugg button{text-align:left;background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:14px 16px;cursor:pointer;font-size:14.5px;line-height:1.4}
  .sugg button:hover{background:var(--panel2);border-color:#444}
  @keyframes appear{from{opacity:0;transform:scale(.94)}to{opacity:1;transform:scale(1)}}

  /* Messages (all left-aligned) */
  .msg{display:flex;gap:14px;margin-bottom:26px;align-items:flex-start}
  .msg .body{min-width:0;flex:1}
  .who{font-size:13px;font-weight:600;margin-bottom:4px;color:#d8d2c8}
  .bubble{display:inline-block;max-width:100%;background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:9px 14px;white-space:pre-wrap;overflow-wrap:anywhere}
  .paras p{margin:0 0 12px;overflow-wrap:anywhere}
  .paras p.rec{background:var(--panel);border:1px solid var(--line);border-left:3px solid var(--text);border-radius:8px;padding:8px 14px}
  .paras p.rec .label{font-weight:700}
  .paras p.src{font-size:13px;color:var(--muted);border-top:1px solid var(--line);padding-top:10px}
  .paras p.src .label{font-weight:600}
  .paras a.ext-link{color:#8ab4f8;text-decoration:underline;word-break:break-word}
  .thought{margin:2px 0 10px;font-size:13px;color:var(--muted)}
  .thought summary{cursor:pointer;list-style:none;display:inline-flex;align-items:center;gap:6px}
  .thought summary::-webkit-details-marker{display:none}
  .thought summary::before{content:'';width:6px;height:6px;border-right:1.5px solid var(--muted);border-bottom:1.5px solid var(--muted);transform:rotate(-45deg);transition:transform .15s}
  .thought[open] summary::before{transform:rotate(45deg)}
  .thought ol{margin:8px 0 4px;border-left:1px solid var(--line);list-style-position:inside;padding-left:12px}
  .thought li{margin:2px 0}
  .meta{display:flex;align-items:center;gap:14px;flex-wrap:wrap;font-size:12.5px;color:var(--muted);margin-top:2px}
  .conf{display:inline-flex;align-items:center;gap:7px}
  .conf i{width:7px;height:7px;border-radius:50%;background:var(--green)}
  .copy{background:none;border:0;color:var(--muted);cursor:pointer;font-size:12.5px;padding:2px 6px;border-radius:6px}
  .copy:hover{background:var(--panel);color:var(--text)}

  .consult{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:14.5px;padding-top:4px}
  .dots span{animation:blink 1.2s infinite both;opacity:.2}
  .dots span:nth-child(2){animation-delay:.2s}
  .dots span:nth-child(3){animation-delay:.4s}
  @keyframes blink{0%,80%,100%{opacity:.2}40%{opacity:1}}
  .pulse{width:8px;height:8px;border-radius:50%;background:var(--text);animation:pulse 1.2s ease-in-out infinite}
  @keyframes pulse{0%,100%{transform:scale(.7);opacity:.4}50%{transform:scale(1.15);opacity:1}}
  .caret::after{content:'';display:inline-block;width:7px;height:1em;background:var(--text);margin-left:2px;vertical-align:-2px;animation:cur 1s steps(1) infinite}
  @keyframes cur{50%{opacity:0}}

  /* Composer */
  .composer{flex:none;padding:8px 20px calc(10px + env(safe-area-inset-bottom));background:linear-gradient(to top,var(--bg) 70%,transparent)}
  .composer form{max-width:780px;margin:0 auto}
  .inputbox{display:flex;align-items:flex-end;gap:8px;background:var(--panel);border:1px solid var(--line);border-radius:26px;padding:8px 8px 8px 20px;transition:border-color .15s,box-shadow .15s}
  .inputbox:focus-within{border-color:#4a4a4a;box-shadow:0 2px 16px rgba(255,255,255,.05)}
  .inputbox textarea{flex:1;resize:none;background:none;border:0;outline:0;color:var(--text);font:inherit;font-size:16px;line-height:1.5;padding:7px 0;max-height:160px;min-height:26px}
  .inputbox textarea::placeholder{color:var(--dim)}
  .send{flex:none;width:38px;height:38px;border-radius:50%;border:0;background:var(--text);color:#101010;cursor:pointer;display:flex;align-items:center;justify-content:center}
  .send:disabled{opacity:.3;cursor:default}
  .send .stopi{display:none;width:12px;height:12px;background:#101010;border-radius:2px}
  .send.stop .arrow{display:none}
  .send.stop .stopi{display:block}
  .foot{text-align:center;font-size:12px;color:var(--dim);margin-top:9px;line-height:1.45}
  .foot b{color:var(--muted);font-weight:600}

  @media (prefers-reduced-motion:reduce){
    .scroll{scroll-behavior:auto}
    .empty .logo,.dots span,.pulse,.caret::after{animation:none}
    .dots span{opacity:.8}
    .side{transition:none}
  }
  @media (max-width:860px){
    .menu{display:block}
    .side{position:fixed;z-index:30;top:0;bottom:0;left:0;transform:translateX(-100%);transition:transform .2s}
    .app.open .side{transform:none}
    .app.open .scrim{display:block;position:fixed;inset:0;z-index:20;background:rgba(0,0,0,.6)}
  }
  @media (max-width:560px){
    .sugg{grid-template-columns:1fr}
    .thread{padding:18px 14px}
    .composer{padding-left:12px;padding-right:12px}
    .msg{gap:10px}
    .av{width:28px;height:28px}
    .empty{padding-top:5vh}
  }
</style>
</head>
<body>
<div class="app" id="app">

  <aside class="side" id="side" aria-label="Sidebar">
    <div class="side-top"><a class="logo" href="/" aria-label="Fred">FRED</a><span>FredGPT</span></div>
    <button class="newchat" id="newChat" type="button">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
      New chat
    </button>
    <div class="hist-title">Today</div>
    <nav class="hist" id="hist" aria-label="Conversation history">
      <?php $n = 0; foreach ($msgs as $i => $m): if ($m['role'] === 'user'): $n++; ?>
        <a href="#m<?= $i ?>"><?= e(f_trimwidth($m['text'], 0, 34, '…')) ?></a>
      <?php endif; endforeach; ?>
      <?php if (!$n): ?><div class="none" id="histNone">No conversations yet</div><?php endif; ?>
    </nav>
    <div class="side-foot"><div class="acct"><span class="av f">F</span> Fred</div></div>
  </aside>
  <div class="scrim" id="scrim"></div>

  <section class="main">
    <header class="topbar">
      <button class="menu" id="menu" type="button" aria-label="Open menu" aria-controls="side" aria-expanded="false">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
      </button>
      <span class="t">FredGPT</span><span class="chip">FLLM</span>
    </header>

    <div class="scroll" id="scroll">
      <div class="thread" id="thread">

        <div class="empty" id="empty" <?= $msgs ? 'hidden' : '' ?>>
          <div class="logo">FRED</div>
          <h1>FredGPT</h1>
          <p>How can I help you today?</p>
          <div class="sugg">
            <button type="button" data-q="What is the meaning of life?">What is the meaning of life?</button>
            <button type="button" data-q="Explain artificial intelligence.">Explain artificial intelligence.</button>
            <button type="button" data-q="Who invented Fred?">Who invented Fred?</button>
            <button type="button" data-q="Should I buy a Volvo XC90?">Should I buy a Volvo XC90?</button>
          </div>
        </div>

        <?php foreach ($msgs as $i => $m): ?>
          <?php if ($m['role'] === 'user'): ?>
            <div class="msg user" id="m<?= $i ?>">
              <div class="av u">You</div>
              <div class="body"><div class="who">You</div><div class="bubble"><?= e($m['text']) ?></div></div>
            </div>
          <?php else: ?>
            <div class="msg bot">
              <div class="av f">F</div>
              <div class="body">
                <div class="who">FredGPT</div>
                <details class="thought">
                  <summary>Thought for <?= (int)$m['secs'] ?> seconds</summary>
                  <ol><?php foreach ($m['think'] as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ol>
                </details>
                <div class="paras"><?php foreach ($m['paras'] as $p) echo render_para($p); ?></div>
                <div class="meta"><span class="conf"><i></i>Confidence: <?= e($m['conf']) ?></span><button class="copy" type="button">Copy</button></div>
              </div>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>

      </div>
    </div>

    <div class="composer">
      <form id="form" method="post" action="">
        <input type="hidden" name="action" value="ask">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <div class="inputbox">
          <textarea id="msg" name="msg" rows="1" maxlength="1000" placeholder="Ask FredGPT anything" aria-label="Message FredGPT" autofocus></textarea>
          <button class="send" id="send" type="submit" aria-label="Send message" disabled>
            <svg class="arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
            <span class="stopi"></span>
          </button>
        </div>
        <div class="foot">Powered by <b>Fred Large Language Model (FLLM)</b> &middot; FredGPT is highly accurate. Verify important information with Fred.</div>
      </form>
    </div>
  </section>
</div>

<script>
(function () {
  var CSRF = <?= json_encode($_SESSION['csrf']) ?>;
  var INITIAL_Q = <?= json_encode($initialQ, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?>;
  var counter = <?= count($msgs) ?>;
  var app = document.getElementById('app'),
      menuBtn = document.getElementById('menu'),
      newChatBtn = document.getElementById('newChat'),
      scrollEl = document.getElementById('scroll'),
      thread = document.getElementById('thread'),
      empty = document.getElementById('empty'),
      hist = document.getElementById('hist'),
      form = document.getElementById('form'),
      msg = document.getElementById('msg'),
      send = document.getElementById('send'),
      busy = false, skip = false;

  var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function toBottom() { scrollEl.scrollTop = scrollEl.scrollHeight; }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text != null) n.textContent = text;
    return n;
  }
  function delay(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

  /* textarea behavior */
  function sync() {
    msg.style.height = 'auto';
    msg.style.height = Math.min(msg.scrollHeight, 160) + 'px';
    send.disabled = !busy && msg.value.trim() === '';
  }
  msg.addEventListener('input', sync);
  msg.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); }
  });

  /* mobile menu */
  function setMenuOpen(open) {
    app.classList.toggle('open', open);
    menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  menuBtn.addEventListener('click', function () { setMenuOpen(!app.classList.contains('open')); });
  document.getElementById('scrim').addEventListener('click', function () { setMenuOpen(false); });
  hist.addEventListener('click', function () { setMenuOpen(false); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && app.classList.contains('open')) setMenuOpen(false);
  });

  /* builders */
  function addUser(text) {
    var id = 'm' + counter++;
    var row = el('div', 'msg user'); row.id = id;
    row.appendChild(el('div', 'av u', 'You'));
    var body = el('div', 'body');
    body.appendChild(el('div', 'who', 'You'));
    body.appendChild(el('div', 'bubble', text));
    row.appendChild(body);
    thread.appendChild(row);
    var none = document.getElementById('histNone');
    if (none) none.remove();
    var a = el('a', null, text.length > 34 ? text.slice(0, 33) + '…' : text);
    a.href = '#' + id;
    hist.appendChild(a);
    toBottom();
  }

  function addLoading() {
    var row = el('div', 'msg bot loading');
    row.appendChild(el('div', 'av f', 'F'));
    var body = el('div', 'body');
    body.appendChild(el('div', 'who', 'FredGPT'));
    var c = el('div', 'consult');
    c.appendChild(el('span', 'pulse'));
    c.appendChild(document.createTextNode('Consulting Fred'));
    var d = el('span', 'dots');
    d.innerHTML = '<span>.</span><span>.</span><span>.</span>';
    c.appendChild(d);
    body.appendChild(c);
    row.appendChild(body);
    thread.appendChild(row);
    toBottom();
    return row;
  }

  function typeInto(node, text) {
    if (skip || reducedMotion) {
      node.textContent = text;
      toBottom();
      return Promise.resolve();
    }
    return new Promise(function (resolve) {
      var i = 0;
      node.classList.add('caret');
      (function tick() {
        if (skip) { node.textContent = text; node.classList.remove('caret'); return resolve(); }
        i = Math.min(text.length, i + 2);
        node.textContent = text.slice(0, i);
        toBottom();
        if (i >= text.length) { node.classList.remove('caret'); return resolve(); }
        setTimeout(tick, 11 + Math.random() * 14);
      })();
    });
  }

  function linkifyNode(node) {
    var txt = node.textContent || '';
    var re = /https:\/\/(?:jaf|wiki)\.everythingisnamedfred\.com\/[^\s)<>"']+/gi;
    if (!re.test(txt)) return;
    re.lastIndex = 0;
    node.textContent = '';
    var last = 0, m;
    while ((m = re.exec(txt)) !== null) {
      if (m.index > last) node.appendChild(document.createTextNode(txt.slice(last, m.index)));
      var a = document.createElement('a');
      a.className = 'ext-link';
      a.href = m[0];
      a.target = '_blank';
      a.rel = 'noopener';
      a.textContent = m[0];
      node.appendChild(a);
      last = m.index + m[0].length;
    }
    if (last < txt.length) node.appendChild(document.createTextNode(txt.slice(last)));
  }

  function makePara(text) {
    var m = /^(Recommendation|Sources?):\s*([\s\S]*)$/.exec(text);
    var p = el('p');
    var txt = el('span', 'txt');
    if (m) {
      p.className = m[1].toLowerCase() === 'recommendation' ? 'rec' : 'src';
      p.appendChild(el('span', 'label', m[1] + ':'));
      p.appendChild(document.createTextNode(' '));
      p.appendChild(txt);
      return { p: p, txt: txt, text: m[2] };
    }
    p.appendChild(txt);
    return { p: p, txt: txt, text: text };
  }

  function fallbackCopy(text, done) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      if (document.execCommand('copy')) done();
    } catch (e) {}
    document.body.removeChild(ta);
  }

  function wireCopy(btn, paras) {
    btn.addEventListener('click', function () {
      var t = paras.join('\n\n');
      function done() {
        btn.textContent = 'Copied';
        setTimeout(function () { btn.textContent = 'Copy'; }, 1400);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(t).then(done, function () { fallbackCopy(t, done); });
      } else {
        fallbackCopy(t, done);
      }
    });
  }

  Array.prototype.forEach.call(document.querySelectorAll('.msg.bot'), function (row) {
    var btn = row.querySelector('.copy');
    if (!btn) return;
    var paras = Array.prototype.map.call(row.querySelectorAll('.paras p'), function (p) { return p.textContent; });
    wireCopy(btn, paras);
  });

  async function addAnswer(loadingRow, data) {
    var row = el('div', 'msg bot');
    row.appendChild(el('div', 'av f', 'F'));
    var body = el('div', 'body');
    body.appendChild(el('div', 'who', 'FredGPT'));

    var det = el('details', 'thought');
    det.appendChild(el('summary', null, 'Thought for ' + data.secs + ' seconds'));
    var ol = el('ol');
    (data.think || []).forEach(function (s) { ol.appendChild(el('li', null, s)); });
    det.appendChild(ol);
    body.appendChild(det);

    var box = el('div', 'paras');
    body.appendChild(box);
    row.appendChild(body);
    loadingRow.replaceWith(row);
    toBottom();

    for (var i = 0; i < data.paras.length; i++) {
      var built = makePara(data.paras[i]);
      box.appendChild(built.p);
      await typeInto(built.txt, built.text);
      linkifyNode(built.txt);
      if (!skip && !reducedMotion) await delay(220);
    }

    var meta = el('div', 'meta');
    var conf = el('span', 'conf');
    conf.appendChild(el('i'));
    conf.appendChild(document.createTextNode('Confidence: ' + data.conf));
    var copy = el('button', 'copy', 'Copy'); copy.type = 'button';
    wireCopy(copy, data.paras);
    meta.appendChild(conf); meta.appendChild(copy);
    body.appendChild(meta);
    toBottom();
  }

  function setBusy(b) {
    busy = b;
    newChatBtn.disabled = b;
    send.classList.toggle('stop', b);
    send.setAttribute('aria-label', b ? 'Stop typing' : 'Send message');
    send.disabled = !b && msg.value.trim() === '';
    if (b) send.disabled = false;
  }

  send.addEventListener('click', function (e) {
    if (busy) { e.preventDefault(); skip = true; }
  });

  async function ask(text) {
    if (busy || !text.trim()) return;
    skip = false;
    empty.hidden = true;
    addUser(text);
    msg.value = ''; sync();
    setBusy(true);
    var loading = addLoading();

    var fd = new FormData();
    fd.append('action', 'ask'); fd.append('csrf', CSRF); fd.append('msg', text);
    var data = null;
    try {
      var results = await Promise.all([
        fetch(location.pathname, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
          .then(function (r) { return r.json(); }),
        delay(reducedMotion ? 200 : (900 + Math.random() * 1400))
      ]);
      data = results[0];
    } catch (err) { data = null; }

    if (!data || !data.ok) {
      data = {
        paras: ['Consulting Fred encountered an unexpected interruption. Please resubmit your query to Fred.'],
        conf: '99.91%',
        secs: 3,
        think: ['Session synchronization interrupted; defaulting to Fred.']
      };
    }
    await addAnswer(loading, data);
    setBusy(false);
    msg.focus();
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (busy) return;
    ask(msg.value);
  });

  Array.prototype.forEach.call(document.querySelectorAll('.sugg button'), function (b) {
    b.addEventListener('click', function () { ask(b.getAttribute('data-q')); });
  });

  newChatBtn.addEventListener('click', async function () {
    if (busy) return;
    busy = true;
    newChatBtn.disabled = true;
    send.disabled = true;

    var fd = new FormData();
    fd.append('action', 'reset'); fd.append('csrf', CSRF);
    try {
      var res = await fetch(location.pathname, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch' }
      });
      var data = await res.json();
      if (!data || !data.ok) throw new Error('Reset failed');

      Array.prototype.slice.call(thread.querySelectorAll('.msg')).forEach(function (n) { n.remove(); });
      hist.innerHTML = '<div class="none" id="histNone">No conversations yet</div>';
      counter = 0;
      empty.hidden = false;
      setMenuOpen(false);
    } catch (err) {
      location.reload();
      return;
    }

    busy = false;
    newChatBtn.disabled = false;
    sync();
    msg.focus();
  });

  sync();
  toBottom();
  if (INITIAL_Q) {
    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', location.pathname);
    }
    ask(INITIAL_Q);
  }
})();
</script>
</body>
</html>