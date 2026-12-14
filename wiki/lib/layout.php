<?php
// wiki/lib/layout.php — Shared layout shell for FredWiki.

function wiki_header(string $title, string $query = '', array $allArticles = []): void {
    $cats = !empty($allArticles) && function_exists('wiki_category_counts')
        ? wiki_category_counts($allArticles)
        : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?></title>
<meta name="description" content="FredWiki — The Canonical Encyclopedia of EverythingIsNamedFred.com.">
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<link rel="icon" href="/favicon.ico" sizes="any">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800&display=swap" rel="stylesheet">
<style>
  *{box-sizing:border-box}
  :root{
    --bg:#0f0f10; --panel:#171719; --panel2:#1f1f23; --line:#2c2c32;
    --text:#f4efe6; --muted:#a19c92; --link:#8ab4f8; --accent:#d7be82; --badge:#26231c;
    --warn-bg:#25181a; --warn-border:#8f4148; --warn-text:#f2ccd0;
  }
  body{margin:0;background:var(--bg);color:var(--text);font:15px/1.65 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
  a{color:var(--link);text-decoration:none}
  a:hover{text-decoration:underline}
  .topbar{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 24px;border-bottom:1px solid var(--line);background:var(--panel);flex-wrap:wrap}
  .topbar-left{display:flex;align-items:center;gap:10px;min-width:0}
  .mob-menu-btn,.mob-actions{display:none}
  .mob-icon-btn,.mob-action-btn{display:inline-flex;align-items:center;gap:5px;min-height:36px;padding:6px 10px;border-radius:8px;border:1px solid var(--line);background:var(--panel2);color:var(--text);font:600 13px/1 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;cursor:pointer;text-decoration:none;white-space:nowrap}
  .mob-icon-btn{padding:6px 9px}
  .mob-icon-btn:hover,.mob-action-btn:hover,.mob-icon-btn[aria-expanded="true"],.mob-action-btn[aria-expanded="true"]{border-color:var(--accent);color:var(--accent);text-decoration:none}
  .brand{display:flex;align-items:baseline;gap:10px;text-decoration:none;color:var(--text)}
  .brand:hover{text-decoration:none}
  .brand-title{font-family:'Cinzel',Georgia,serif;font-size:22px;font-weight:700;letter-spacing:.03em;color:var(--accent)}
  .brand-sub{font-size:12px;color:var(--muted)}
  .searchform{display:flex;gap:8px;flex:1;max-width:460px}
  .searchform input{flex:1;min-width:0;padding:8px 12px;border-radius:8px;border:1px solid var(--line);background:var(--bg);color:var(--text);font-size:14px}
  .searchform button,.btn{padding:8px 14px;border-radius:8px;border:1px solid var(--line);background:var(--panel2);color:var(--text);font-size:13px;cursor:pointer;text-decoration:none;display:inline-block}
  .btn:hover,.searchform button:hover{border-color:var(--accent);text-decoration:none}
  .shell{display:grid;grid-template-columns:230px 1fr;max-width:1240px;margin:0 auto;min-height:calc(100vh - 58px)}
  .shell > *,.main{min-width:0}
  .sidebar{padding:20px 18px;border-right:1px solid var(--line);background:var(--panel)}
  .sidebar-group h3{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);margin:18px 0 8px}
  .sidebar-group:first-child h3{margin-top:0}
  .sidebar ul{list-style:none;padding:0;margin:0}
  .sidebar li{margin:4px 0;font-size:13.5px}
  .sidebar .count{color:var(--muted);font-size:11.5px}
  .main{padding:26px 34px;max-width:960px}
  h1,h2{font-family:'Cinzel',Georgia,serif;font-weight:700;color:var(--text)}
  h1{font-size:28px;margin:0 0 8px;border-bottom:1px solid var(--line);padding-bottom:8px}
  h2{font-size:19px;margin:24px 0 8px;border-bottom:1px solid var(--line);padding-bottom:4px}
  .notice{background:var(--badge);border:1px solid #443c29;border-left:3px solid var(--accent);padding:10px 14px;border-radius:6px;font-size:13px;color:#e7dcc2;margin:12px 0 18px}
  .dispute-banner{background:var(--warn-bg);border:1px solid #4d292d;border-left:3px solid var(--warn-border);padding:10px 14px;border-radius:6px;font-size:13px;color:var(--warn-text);margin:12px 0 18px}
  .ed-note{font-style:italic;color:var(--accent);font-size:11.5px;margin-left:2px;white-space:nowrap}
  .card{background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:18px 20px;margin-bottom:18px}
  .grid2{display:grid;grid-template-columns:1fr 1fr;gap:18px}
  .infobox{float:right;width:290px;margin:0 0 18px 24px;background:var(--panel);border:1px solid var(--line);border-radius:8px;overflow:hidden;font-size:13px}
  .infobox-title{background:var(--panel2);padding:10px 12px;font-family:'Cinzel',Georgia,serif;font-weight:700;text-align:center;border-bottom:1px solid var(--line);color:var(--accent)}
  .infobox table{width:100%;border-collapse:collapse}
  .infobox th,.infobox td{padding:7px 10px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
  .infobox th{color:var(--muted);width:40%;font-weight:600}
  .tag{display:inline-block;padding:2px 8px;border-radius:999px;background:var(--panel2);border:1px solid var(--line);font-size:11.5px;color:var(--accent);text-transform:uppercase;letter-spacing:.04em}
  .cat-pills{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 18px}
  .cat-pill{display:inline-block;padding:4px 10px;border-radius:999px;background:var(--panel2);border:1px solid var(--line);font-size:12.5px;color:var(--text)}
  .cat-pill.active,.cat-pill:hover{border-color:var(--accent);color:var(--accent);text-decoration:none}
  .toc{display:inline-block;background:var(--panel);border:1px solid var(--line);border-radius:8px;padding:12px 18px;margin:10px 0 18px;font-size:13px}
  .toc ul{margin:6px 0 0;padding-left:18px}
  .timeline-list{list-style:none;padding:0;margin:10px 0 18px;border-left:2px solid var(--line);padding-left:16px}
  .timeline-list li{margin:8px 0;font-size:14px}
  .timeline-year{font-weight:700;color:var(--accent);margin-right:8px}
  .amend-table{width:100%;border-collapse:collapse;margin:12px 0 20px;font-size:13.5px;background:var(--panel);border:1px solid var(--line)}
  .amend-table th,.amend-table td{padding:9px 12px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
  .amend-table th{background:var(--panel2);color:var(--accent);font-weight:600}
  .related-box{background:var(--panel);border:1px solid var(--line);border-radius:8px;padding:14px 18px;margin-top:24px}
  .citations{font-size:13px;color:var(--muted);padding-left:20px}
  .footer{padding:16px 24px;border-top:1px solid var(--line);font-size:12px;color:var(--muted);text-align:center}
  @media(max-width:820px){
    .topbar{position:sticky;top:0;z-index:90;padding:10px 14px;gap:10px;flex-wrap:wrap}
    .brand-sub{display:none}
    .brand-title{font-size:19px}
    .mob-menu-btn{display:inline-flex}
    .mob-actions{display:inline-flex;align-items:center;gap:6px}
    .searchform{display:none;width:100%;max-width:none;flex-basis:100%;padding-top:8px;border-top:1px solid var(--line)}
    .searchform.open{display:flex}
    .searchform .desktop-only-btn{display:none}
    .shell{grid-template-columns:1fr;min-height:0}
    .sidebar{display:none;border-right:none;border-bottom:2px solid var(--accent);padding:16px;background:var(--panel);max-height:calc(100vh - 56px);overflow-y:auto}
    .sidebar.open{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:14px 18px}
    .sidebar-group h3{margin:0 0 8px}
    .sidebar.open li{margin:2px 0}
    .sidebar.open li a{display:inline-block;padding:4px 0}
    .grid2{grid-template-columns:1fr}
    .infobox{float:none;width:100%;margin:0 0 18px}
    .toc{display:block}
    .amend-table{display:block;overflow-x:auto;-webkit-overflow-scrolling:touch}
    .main{padding:18px 16px}
    h1{font-size:24px}
  }
  @media(max-width:520px){
    .card ul[style*="columns"]{columns:1 !important}
  }
</style>
</head>
<body>
<header class="topbar" id="wikiTopbar">
  <div class="topbar-left">
    <button type="button" class="mob-icon-btn mob-menu-btn" id="wikiMenuToggle" aria-label="Toggle navigation menu" aria-expanded="false" aria-controls="wikiSidebar">
      <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
        <line x1="2" y1="4.5" x2="16" y2="4.5"/>
        <line x1="2" y1="9" x2="16" y2="9"/>
        <line x1="2" y1="13.5" x2="16" y2="13.5"/>
      </svg>
    </button>
    <a class="brand" href="/">
      <span class="brand-title">FredWiki</span>
      <span class="brand-sub">The Canonical Encyclopedia of Fredology</span>
    </a>
  </div>
  <div class="mob-actions">
    <a class="mob-action-btn" href="/random.php" aria-label="Random article">Random</a>
    <button type="button" class="mob-action-btn" id="wikiSearchToggle" aria-label="Toggle search" aria-expanded="<?= $query !== '' ? 'true' : 'false' ?>" aria-controls="wikiSearchForm">
      <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
        <circle cx="7" cy="7" r="5"/>
        <line x1="11" y1="11" x2="14.5" y2="14.5"/>
      </svg>
      <span>Search</span>
    </button>
  </div>
  <form class="searchform<?= $query !== '' ? ' open' : '' ?>" id="wikiSearchForm" action="/search.php" method="get">
    <input type="search" name="q" value="<?= e($query) ?>" placeholder="Search FredWiki (e.g. Fred Accords, Gary, North Fred)…" aria-label="Search FredWiki">
    <button type="submit">Search</button>
    <a class="btn desktop-only-btn" href="/random.php">Random Article</a>
  </form>
</header>
<div class="shell">
  <aside class="sidebar" id="wikiSidebar" aria-label="Wiki navigation">
    <div class="sidebar-group">
      <h3>Navigation</h3>
      <ul>
        <li><a href="/">Main Page</a></li>
        <li><a href="/Introduction_to_Fredology">Introduction to Fredology</a></li>
        <li><a href="/random.php">Random Article</a></li>
        <li><a href="/search.php">Browse All Entries</a></li>
      </ul>
    </div>
    <div class="sidebar-group">
      <h3>Core Canon</h3>
      <ul>
        <li><a href="/Fred">Fred</a></li>
        <li><a href="/The_Fred_Principle">The Fred Principle</a></li>
        <li><a href="/Circular_12-B">Circular 12-B</a></li>
        <li><a href="/The_Fred_Accords">The Fred Accords</a></li>
        <li><a href="/University_of_Fred">University of Fred</a></li>
        <li><a href="/The_Fred_Institute">The Fred Institute</a></li>
      </ul>
    </div>
    <div class="sidebar-group">
      <h3>Major Controversies</h3>
      <ul>
        <li><a href="/The_Gary_Controversy">The Gary Controversy</a></li>
        <li><a href="/The_North-South_Fred_Dispute">North-South Dispute</a></li>
        <li><a href="/The_1994_Control_Group_Retraction">1994 Retraction</a></li>
      </ul>
    </div>
    <?php if (!empty($cats)): ?>
    <div class="sidebar-group">
      <h3>Categories</h3>
      <ul>
        <?php foreach ($cats as $catName => $catCount): ?>
          <li>
            <a href="/search.php?category=<?= urlencode($catName) ?>"><?= e(ucfirst($catName)) ?></a>
            <span class="count">(<?= (int)$catCount ?>)</span>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
    <div class="sidebar-group">
      <h3>Ecosystem</h3>
      <ul>
        <li><a href="https://jaf.everythingisnamedfred.com">Journal of Applied Fredology</a></li>
        <li><a href="https://fred.everythingisnamedfred.com">FredGPT</a></li>
        <li><a href="https://search.everythingisnamedfred.com">Fred Search</a></li>
        <li><a href="https://api.everythingisnamedfred.com/v1">Fred API (v1)</a></li>
      </ul>
    </div>
  </aside>
  <main class="main">
<?php
}

function wiki_footer(): void {
?>
  </main>
</div>
<footer class="footer">
  FredWiki — Maintained by The Fred Institute &amp; University of Fred Press under Circular 12-B. All articles resolve to Fred.
</footer>
<script>
(function () {
  var topbar = document.getElementById('wikiTopbar');
  var menuBtn = document.getElementById('wikiMenuToggle');
  var sidebar = document.getElementById('wikiSidebar');
  var searchBtn = document.getElementById('wikiSearchToggle');
  var searchForm = document.getElementById('wikiSearchForm');

  function setMenu(open) {
    if (!sidebar || !menuBtn) return;
    sidebar.classList.toggle('open', open);
    menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  }

  function setSearch(open) {
    if (!searchForm || !searchBtn) return;
    searchForm.classList.toggle('open', open);
    searchBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      var inp = searchForm.querySelector('input[type="search"]');
      if (inp) setTimeout(function () { inp.focus(); }, 20);
    }
  }

  if (menuBtn && sidebar) {
    menuBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var next = !sidebar.classList.contains('open');
      if (next) setSearch(false);
      setMenu(next);
    });
  }

  if (searchBtn && searchForm) {
    searchBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var next = !searchForm.classList.contains('open');
      if (next) setMenu(false);
      setSearch(next);
    });
  }

  document.addEventListener('click', function (e) {
    var inTop = topbar && topbar.contains(e.target);
    var inSide = sidebar && sidebar.contains(e.target);
    if (!inTop && !inSide) {
      setMenu(false);
      if (searchForm && !searchForm.querySelector('input')?.value) {
        setSearch(false);
      }
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      setMenu(false);
      setSearch(false);
    }
  });
})();
</script>
</body>
</html>
<?php
}
