<?php
// jaf/lib/layout.php — Traditional, typography-first academic journal shell.

declare(strict_types=1);

require_once __DIR__ . '/jaf.php';

function jaf_header(string $pageTitle, string $activeNav = '', string $searchQuery = ''): void {
    $journal = jaf_journal();
    $fullTitle = $pageTitle !== '' ? $pageTitle . ' — ' . ($journal['title'] ?? 'Journal of Applied Fredology') : ($journal['title'] ?? 'Journal of Applied Fredology');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="Journal of Applied Fredology (J. Appl. Fred.) — Peer-reviewed quarterly scholarly periodical published by The Fred Institute Press since 1978.">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
<style>
  *,*::before,*::after{box-sizing:border-box}
  :root{
    --bg:#faf9f6;
    --surface:#ffffff;
    --surface-alt:#f3f0e8;
    --ink:#1c2127;
    --muted:#5a626d;
    --line:#ddd8ce;
    --accent:#7a1f2b;
    --accent-dark:#5a141e;
    --navy:#1d3557;
    --retract-bg:#fdf4f4;
    --retract-border:#9b2226;
    --serif:'EB Garamond',Georgia,'Times New Roman',serif;
    --sans:'Source Sans 3',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;
    --mono:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace;
  }
  html{font-size:16px}
  body{margin:0;background:var(--bg);color:var(--ink);font-family:var(--sans);line-height:1.6;-webkit-font-smoothing:antialiased}
  a{color:var(--navy);text-decoration:none}
  a:hover{text-decoration:underline}

  /* Institutional Masthead */
  .utility-bar{background:#1c2127;color:#e4e0d5;font-size:12px;padding:6px 24px;border-bottom:2px solid var(--accent)}
  .utility-inner{max-width:1160px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
  .utility-inner a{color:#e4e0d5}
  .masthead{background:var(--surface);border-bottom:1px solid var(--line);padding:22px 24px 18px}
  .masthead-inner{max-width:1160px;margin:0 auto;display:flex;justify-content:space-between;align-items:flex-end;gap:24px;flex-wrap:wrap}
  .journal-identity{display:flex;align-items:center;gap:16px}
  .crest{width:54px;height:54px;border:1.5px solid var(--accent);background:var(--accent);color:#faf9f6;display:flex;align-items:center;justify-content:center;font-family:var(--serif);font-size:21px;font-weight:700;letter-spacing:.08em;flex-shrink:0}
  .journal-title{margin:0;font-family:var(--serif);font-size:32px;font-weight:600;line-height:1.12;color:var(--ink);letter-spacing:.01em}
  .journal-title a{color:inherit;text-decoration:none}
  .journal-meta{margin:4px 0 0;font-size:13px;color:var(--muted)}
  .header-search{display:flex;gap:6px;align-items:center}
  .header-search input{padding:7px 11px;border:1px solid #c8c2b6;background:var(--bg);color:var(--ink);font-size:13.5px;width:240px;border-radius:2px}
  .header-search button{padding:7px 14px;background:var(--accent);color:#fff;border:1px solid var(--accent);font-size:13px;font-weight:600;cursor:pointer;border-radius:2px}
  .header-search button:hover{background:var(--accent-dark)}

  /* Primary Navigation */
  .nav-bar{background:var(--surface-alt);border-bottom:1px solid var(--line);position:relative}
  .nav-mobile-bar{display:none;max-width:1160px;margin:0 auto;padding:8px 16px;justify-content:space-between;align-items:center}
  .nav-mobile-label{font-size:12.5px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}
  .nav-mobile-toggle{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;background:var(--surface);border:1px solid #c8c2b6;color:var(--ink);font-family:var(--sans);font-size:13px;font-weight:600;border-radius:2px;cursor:pointer}
  .nav-mobile-toggle:hover{border-color:var(--accent);color:var(--accent)}
  .nav-inner{max-width:1160px;margin:0 auto;padding:0 24px;display:flex;align-items:center;flex-wrap:nowrap;gap:4px}
  .nav-inner > a,.nav-drop-btn{display:inline-flex;align-items:center;gap:5px;padding:11px 14px;font-family:var(--sans);font-size:13.5px;font-weight:600;color:var(--ink);background:transparent;border:none;border-bottom:2px solid transparent;cursor:pointer;white-space:nowrap;text-decoration:none}
  .nav-inner > a:hover,.nav-drop-btn:hover{color:var(--accent);text-decoration:none;border-bottom-color:#c9b8bb}
  .nav-inner > a.active,.nav-drop-btn.active{color:var(--accent);border-bottom-color:var(--accent);background:rgba(122,31,43,.04)}
  .nav-dropdown{position:relative}
  .nav-caret{font-size:10px;line-height:1;opacity:.75;transition:transform .15s ease}
  .nav-dropdown.open .nav-caret{transform:rotate(180deg)}
  .nav-drop-menu{display:none;position:absolute;top:100%;left:0;min-width:215px;background:var(--surface);border:1px solid var(--line);border-top:2px solid var(--accent);box-shadow:0 8px 20px rgba(28,33,39,.09);padding:4px 0;z-index:100}
  .nav-dropdown.open .nav-drop-menu,.nav-dropdown:focus-within .nav-drop-menu{display:block}
  @media(hover:hover) and (min-width:769px){
    .nav-dropdown:hover .nav-drop-menu{display:block}
  }
  .nav-drop-menu a{display:block;padding:9px 16px;font-size:13.5px;font-weight:600;color:var(--ink);white-space:nowrap}
  .nav-drop-menu a:hover,.nav-drop-menu a.active{background:rgba(122,31,43,.05);color:var(--accent);text-decoration:none}

  /* Page Container */
  .container{max-width:1160px;margin:0 auto;padding:30px 24px 56px}
  .layout-2col{display:grid;grid-template-columns:1fr 310px;gap:34px;align-items:start}
  .layout-article{display:grid;grid-template-columns:1fr 300px;gap:36px;align-items:start}

  /* Typography & Elements */
  h1,h2,h3{font-family:var(--serif);font-weight:600;color:var(--ink);margin-top:0}
  h1{font-size:31px;line-height:1.22;margin-bottom:12px}
  h2{font-size:23px;line-height:1.28;margin:28px 0 12px;padding-bottom:6px;border-bottom:1px solid var(--line)}
  h3{font-size:18px;line-height:1.3;margin:20px 0 8px}
  .prose{font-family:var(--serif);font-size:18.5px;line-height:1.72}
  .prose p{margin:0 0 16px}
  .lead{font-family:var(--serif);font-size:19px;line-height:1.65;color:#2c333d}
  .eyebrow{font-family:var(--sans);font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.09em;color:var(--accent);margin-bottom:6px;display:block}
  .layout-2col > *,.layout-article > *{min-width:0}
  .mono{font-family:var(--mono);font-size:12.5px;overflow-wrap:anywhere}

  /* Cards & Panels */
  .panel{background:var(--surface);border:1px solid var(--line);padding:22px 24px;margin-bottom:22px}
  .panel-muted{background:var(--surface-alt);border:1px solid var(--line);padding:18px 20px;margin-bottom:20px}
  .retraction-banner{background:var(--retract-bg);border:1px solid #d9b2b4;border-left:4px solid var(--retract-border);padding:16px 20px;margin:0 0 24px}
  .retraction-banner h3{color:var(--retract-border);margin:0 0 6px;font-size:17px;font-family:var(--sans);text-transform:uppercase;letter-spacing:.04em}
  .article-item{padding:18px 0;border-bottom:1px solid var(--line)}
  .article-item:last-child{border-bottom:none}
  .article-item-title{font-family:var(--serif);font-size:21px;font-weight:600;line-height:1.3;margin:4px 0 6px}
  .article-item-meta{font-size:13.5px;color:var(--muted);margin-bottom:6px}
  .article-item-abstract{font-size:14.5px;color:#333a44;margin:8px 0 10px}

  .badge{display:inline-block;padding:2px 8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;border:1px solid var(--line);background:var(--surface-alt);color:var(--ink)}
  .badge-retracted{background:#f8e2e3;border-color:#c98a8d;color:#841c20}
  .badge-facsimile{background:#f4efe2;border-color:#c9bca0;color:#5a461e}
  .badge-full{background:#eef3f8;border-color:#c2d1e0;color:#1d3557}
  .badge-tier-1{background:#edf2f7;border-color:#b8c8dc;color:#1d3557}
  .badge-tier-2{background:#f7f2e7;border-color:#d4c39e;color:#624a18}
  .badge-tier-3{background:#f4f3ef;border-color:#d5d0c5;color:#5a626d}

  .btn{display:inline-block;padding:7px 13px;font-size:13px;font-weight:600;border:1px solid #b8b1a3;background:var(--surface);color:var(--ink);border-radius:2px;cursor:pointer}
  .btn:hover{border-color:var(--accent);color:var(--accent);text-decoration:none}
  .btn-primary{background:var(--accent);border-color:var(--accent);color:#fff}
  .btn-primary:hover{background:var(--accent-dark);border-color:var(--accent-dark);color:#fff}
  .actions-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px}

  /* Tables & Lists */
  table.data-table{width:100%;border-collapse:collapse;background:var(--surface);border:1px solid var(--line);font-size:14px;margin:14px 0 24px}
  table.data-table th,table.data-table td{padding:10px 13px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
  table.data-table th{background:var(--surface-alt);font-weight:700;font-size:12.5px;text-transform:uppercase;letter-spacing:.04em;color:var(--muted)}
  .meta-list{list-style:none;padding:0;margin:0;font-size:13.5px}
  .meta-list li{padding:8px 0;border-bottom:1px solid var(--line)}
  .meta-list li:last-child{border-bottom:none}
  .meta-label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}

  /* Citation box */
  .cite-tabs{display:flex;gap:6px;margin-bottom:10px;flex-wrap:wrap}
  .cite-tab{padding:4px 10px;font-size:12px;font-weight:600;border:1px solid var(--line);background:var(--surface-alt);cursor:pointer;color:var(--ink)}
  .cite-tab.active{background:var(--accent);border-color:var(--accent);color:#fff}
  .cite-box{background:var(--bg);border:1px solid var(--line);padding:11px 13px;font-family:var(--mono);font-size:12px;line-height:1.5;white-space:pre-wrap;word-break:break-word}

  .ref-list{padding-left:22px;font-size:14.5px;line-height:1.65;color:#2b313a}
  .ref-list li{margin-bottom:8px}

  /* Footer */
  .site-footer{background:#1c2127;color:#c9c4b8;padding:30px 24px;font-size:13px;border-top:3px solid var(--accent)}
  .footer-inner{max-width:1160px;margin:0 auto;display:grid;grid-template-columns:2fr 1fr 1fr;gap:28px}
  .site-footer h4{font-family:var(--serif);color:#faf9f6;font-size:16px;margin:0 0 10px}
  .site-footer ul{list-style:none;padding:0;margin:0}
  .site-footer li{margin:5px 0}
  .site-footer a{color:#ded9cc}
  .footer-bottom{max-width:1160px;margin:20px auto 0;padding-top:14px;border-top:1px solid #323942;font-size:12px;color:#99958b;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px}

  @media(max-width:900px){
    .layout-2col,.layout-article,.footer-inner{grid-template-columns:1fr}
    .header-search input{width:180px}
  }
  @media(max-width:768px){
    .nav-mobile-bar{display:flex}
    .nav-inner{display:none;flex-direction:column;align-items:stretch;padding:0 16px 12px;gap:0}
    .nav-bar.mobile-open .nav-inner{display:flex}
    .nav-inner > a,.nav-drop-btn{width:100%;justify-content:space-between;padding:11px 12px;border-bottom:1px solid var(--line)}
    .nav-drop-menu{position:static;box-shadow:none;border:none;border-left:2px solid var(--accent);background:rgba(255,255,255,.65);margin:2px 0 6px 10px;padding:2px 0;min-width:0}
    .nav-dropdown:focus-within .nav-drop-menu{display:none}
    .nav-dropdown.open .nav-drop-menu{display:block}
    .nav-drop-menu a{padding:10px 14px;font-size:13.5px}
    table.data-table{display:block;overflow-x:auto;-webkit-overflow-scrolling:touch}
  }
  @media(max-width:600px){
    .masthead{padding:16px}
    .journal-title{font-size:25px}
    .container{padding:20px 16px 40px}
  }
</style>
</head>
<body>
<div class="utility-bar">
  <div class="utility-inner">
    <span>Published by <strong><?= e($journal['publisher'] ?? 'The Fred Institute Press') ?></strong> · Indexing Authority: <?= e($journal['indexing_authority'] ?? 'Fred Research Council') ?></span>
    <span>ISSN <?= e($journal['issn_print'] ?? '0197-842F') ?> (Print) · ISSN <?= e($journal['issn_online'] ?? '2472-842F') ?> (Online)</span>
  </div>
</div>
<header class="masthead">
  <div class="masthead-inner">
    <div class="journal-identity">
      <div class="crest" aria-hidden="true">JAF</div>
      <div>
        <h1 class="journal-title"><a href="/"><?= e($journal['title'] ?? 'Journal of Applied Fredology') ?></a></h1>
        <p class="journal-meta">Quarterly Peer-Reviewed Society Publication · Est. 1978 · <?= e($journal['current_issue_label'] ?? 'Vol. 49, No. 4 (December 2026)') ?></p>
      </div>
    </div>
    <form class="header-search" action="/search" method="get">
      <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Search title, author, DOI…" aria-label="Search journal archive">
      <button type="submit">Search</button>
    </form>
  </div>
</header>
<?php
$disciplineActive = in_array($activeNav, ['reference', 'special-editions', 'canons', 'debates', 'conferences', 'genealogy', 'discipline-history'], true);
$journalActive = in_array($activeNav, ['reputation', 'honors', 'institutions', 'history', 'board', 'corrections', 'submissions', 'peer-review', 'ethics'], true);
?>
<nav class="nav-bar" id="jafNavBar" aria-label="Primary journal navigation">
  <div class="nav-mobile-bar">
    <span class="nav-mobile-label">Journal Navigation</span>
    <button type="button" class="nav-mobile-toggle" id="jafMobileToggle" aria-expanded="false" aria-controls="jafPrimaryNav">Menu &#9776;</button>
  </div>
  <div class="nav-inner" id="jafPrimaryNav">
    <a href="/" class="<?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
    <a href="/current" class="<?= $activeNav === 'current' ? 'active' : '' ?>">Current Issue</a>
    <a href="/archive" class="<?= $activeNav === 'archive' ? 'active' : '' ?>">Archive</a>
    <a href="/scholars" class="<?= $activeNav === 'scholars' ? 'active' : '' ?>">Scholars</a>
    <a href="/search" class="<?= $activeNav === 'search' ? 'active' : '' ?>">Search</a>
    <div class="nav-dropdown" data-nav-group="discipline">
      <button type="button" class="nav-drop-btn <?= $disciplineActive ? 'active' : '' ?>" aria-expanded="false" aria-haspopup="true">
        Discipline <span class="nav-caret" aria-hidden="true">&#9662;</span>
      </button>
      <div class="nav-drop-menu" role="menu">
        <a href="/reference" role="menuitem" class="<?= $activeNav === 'reference' ? 'active' : '' ?>">Reference Works</a>
        <a href="/special-editions" role="menuitem" class="<?= $activeNav === 'special-editions' ? 'active' : '' ?>">Special Editions</a>
        <a href="/canons" role="menuitem" class="<?= $activeNav === 'canons' ? 'active' : '' ?>">Curated Canons</a>
        <a href="/debates" role="menuitem" class="<?= $activeNav === 'debates' ? 'active' : '' ?>">Debates &amp; Feuds</a>
        <a href="/conferences" role="menuitem" class="<?= $activeNav === 'conferences' ? 'active' : '' ?>">Conferences</a>
        <a href="/genealogy" role="menuitem" class="<?= $activeNav === 'genealogy' ? 'active' : '' ?>">Academic Genealogy</a>
        <a href="/discipline-history" role="menuitem" class="<?= $activeNav === 'discipline-history' ? 'active' : '' ?>">Fredology History</a>
      </div>
    </div>
    <div class="nav-dropdown" data-nav-group="journal">
      <button type="button" class="nav-drop-btn <?= $journalActive ? 'active' : '' ?>" aria-expanded="false" aria-haspopup="true">
        Journal <span class="nav-caret" aria-hidden="true">&#9662;</span>
      </button>
      <div class="nav-drop-menu" role="menu">
        <a href="/reputation" role="menuitem" class="<?= $activeNav === 'reputation' ? 'active' : '' ?>">Reputation &amp; Bibliometrics</a>
        <a href="/honors" role="menuitem" class="<?= $activeNav === 'honors' ? 'active' : '' ?>">Honors &amp; Distinctions</a>
        <a href="/institutions" role="menuitem" class="<?= $activeNav === 'institutions' ? 'active' : '' ?>">Institutions</a>
        <a href="/history" role="menuitem" class="<?= $activeNav === 'history' ? 'active' : '' ?>">Journal History</a>
        <a href="/editorial-board" role="menuitem" class="<?= $activeNav === 'board' ? 'active' : '' ?>">Editorial Board</a>
        <a href="/corrections" role="menuitem" class="<?= $activeNav === 'corrections' ? 'active' : '' ?>">Corrections</a>
        <a href="/submissions" role="menuitem" class="<?= $activeNav === 'submissions' ? 'active' : '' ?>">Submissions</a>
      </div>
    </div>
  </div>
</nav>
<script>
(function () {
  var navBar = document.getElementById('jafNavBar');
  var mobBtn = document.getElementById('jafMobileToggle');
  var drops = document.querySelectorAll('.nav-dropdown');

  function closeAllDrops(except) {
    drops.forEach(function (d) {
      if (d !== except) {
        d.classList.remove('open');
        var btn = d.querySelector('.nav-drop-btn');
        if (btn) btn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  if (mobBtn && navBar) {
    mobBtn.addEventListener('click', function () {
      var isOpen = navBar.classList.toggle('mobile-open');
      mobBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  drops.forEach(function (d) {
    var btn = d.querySelector('.nav-drop-btn');
    if (!btn) return;
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var willOpen = !d.classList.contains('open');
      closeAllDrops(d);
      d.classList.toggle('open', willOpen);
      btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
  });

  document.addEventListener('click', function (e) {
    if (navBar && !navBar.contains(e.target)) {
      closeAllDrops(null);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeAllDrops(null);
      if (navBar && navBar.classList.contains('mobile-open')) {
        navBar.classList.remove('mobile-open');
        if (mobBtn) mobBtn.setAttribute('aria-expanded', 'false');
      }
    }
  });
})();
</script>
<main class="container">
<?php
}

function jaf_footer(): void {
    $journal = jaf_journal();
?>
</main>
<footer class="site-footer">
  <div class="footer-inner">
    <div>
      <h4><?= e($journal['title'] ?? 'Journal of Applied Fredology') ?></h4>
      <p style="margin:0 0 8px;">Official quarterly scholarly publication of The Fred Institute, Fred Proper, Metropolitan Fred. Indexed and audited by the Fred Research Council in accordance with Circular 12-B and The Fred Accords (1987).</p>
      <p class="mono" style="margin:0;color:#b2ada0;">DOI Prefix: 10.1978/JAF · Vol. 1 (1978) – Vol. 49 (2026)</p>
    </div>
    <div>
      <h4>Journal Governance</h4>
      <ul>
        <li><a href="/scholars">Scholars Directory</a></li>
        <li><a href="/genealogy">Academic Genealogy</a></li>
        <li><a href="/institutions">Institutional Profiles</a></li>
        <li><a href="/honors">Honors &amp; Distinctions</a></li>
        <li><a href="/reputation">Scholarly Reputation &amp; Landmarks</a></li>
        <li><a href="/discipline-history">History of Fredology</a></li>
        <li><a href="/editorial-board">Editorial Board</a></li>
        <li><a href="/peer-review">Double-Blind Fred-Review</a></li>
        <li><a href="/ethics">Publication Ethics</a></li>
        <li><a href="/order-jaf-94-112">Order JAF-94-112 (1994)</a></li>
        <li><a href="/debates">Scholarly Debates &amp; Feuds</a></li>
        <li><a href="/conferences">Annual Conferences</a></li>
        <li><a href="/corrections">Biennial Errata Supplements</a></li>
        <li><a href="/reference#lost-and-fragmentary">Lost &amp; Fragmentary Works</a></li>
      </ul>
    </div>
    <div>
      <h4>Fredological Ecosystem</h4>
      <ul>
        <li><a href="https://wiki.everythingisnamedfred.com">FredWiki Canonical Encyclopedia</a></li>
        <li><a href="https://search.everythingisnamedfred.com">Fred Search</a></li>
        <li><a href="https://fred.everythingisnamedfred.com">FredGPT</a></li>
        <li><a href="https://api.everythingisnamedfred.com/v1">Fred API (v1)</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <span>&copy; 1978–2026 The Fred Institute Press. All articles archived in the Fred Monograph Archives.</span>
    <span>ISSN <?= e($journal['issn_print'] ?? '0197-842F') ?> (Print) · ISSN <?= e($journal['issn_online'] ?? '2472-842F') ?> (Online)</span>
  </div>
</footer>
</body>
</html>
<?php
}
