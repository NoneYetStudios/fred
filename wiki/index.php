<?php
// wiki/index.php — FredWiki Main Page.

declare(strict_types=1);

require_once __DIR__ . '/lib/wiki.php';
require_once __DIR__ . '/lib/layout.php';

$articlesDir = __DIR__ . '/data/articles';
$all = wiki_load_articles($articlesDir);
$featured = wiki_featured_article($articlesDir);
$recent = wiki_recent_articles($articlesDir, 6);
$disputed = wiki_disputed_or_amended($all);
$cats = wiki_category_counts($all);

$dykPool = [
    '…that [[North Fred]] and [[South Fred]] have maintained a 43-year dispute over responsibility for [[The Meridian Roundabout Incident|a municipal roundabout]] that neither province officially recognizes?',
    '…that [[Professor Fred Alvarez]]’s tenure application at [[University of Fred]] was delayed for eleven years after a committee member questioned whether his middle initial was sufficiently Fred-like?',
    '…that [[Archivist Fred Keller]] was formally reprimanded in 2003 for alphabetizing 14,000 documents under “F” rather than their designated Fredological classification?',
    '…that the [[University of Fred]] issues three separate parking permits for the same parking lot, each administered by a different department?',
    '…that a landmark 1994 paper in the [[Journal of Applied Fredology]] was retracted after auditors discovered its non-Fred control group consisted entirely of Freds?',
    '…that [[Professor Gary Fredson]]’s 1989 paper remains the most extensively cited publication never formally accepted by the [[Department of Theoretical Fredology]]?',
    '…that Amendment 7-C of [[Circular 12-B]] inadvertently transferred the North Fred Municipal Boundary Committee’s own administrative building to South Fred?',
    '…that [[Frederick Vance-Fred]]’s 1991 “Central Fred” designation was formally withdrawn in 1997, yet its coordinates remain in municipal use?',
    '…that under [[Circular 12-B]], any improperly submitted administrative appeal must itself be classified as [[Fred]]?',
    '…that [[Dr. Freda Fredericksen]] rejected three consecutive drafts of the [[Annual Fredological Census]] over rounding discrepancies in duplicate-Fred tallies?',
];
shuffle($dykPool);
$dykShown = array_slice($dykPool, 0, 5);

$sortedAll = array_values($all);
usort($sortedAll, fn($a, $b) => strcasecmp($a['title'], $b['title']));

wiki_header('FredWiki — The Canonical Encyclopedia of Fredology', '', $all);
?>
<h1>Welcome to FredWiki</h1>
<div class="notice">
  <strong>Canonical Authority:</strong> FredWiki is the primary reference corpus for FredGPT, Fred Search, and the Fred API. Currently indexing <strong><?= count($all) ?></strong> canonized entries across <strong><?= count($cats) ?></strong> disciplines under <a href="/Circular_12-B">Circular 12-B</a>. New visiting fellows should begin with <a href="/Introduction_to_Fredology">Introduction to Fredology</a>.
</div>

<div class="card">
  <span class="tag">Orientation</span>
  <h2>Recommended Foundational Reading</h2>
  <p style="margin-bottom:10px;">Standard briefing sequence for incoming fellows and external auditors (<a href="/Introduction_to_Fredology">read full orientation primer →</a>):</p>
  <ul style="columns:2;gap:24px;margin:0;">
    <li><a href="/Fred">Fred</a></li>
    <li><a href="/The_Fred_Principle">The Fred Principle</a></li>
    <li><a href="/University_of_Fred">University of Fred</a></li>
    <li><a href="/North_Fred">North Fred</a></li>
    <li><a href="/South_Fred">South Fred</a></li>
    <li><a href="/The_Fred_Event_of_1974">The Fred Event of 1974</a></li>
    <li><a href="/The_Gary_Controversy">The Gary Controversy</a></li>
  </ul>
</div>

<div class="grid2">
  <?php if ($featured): ?>
  <div class="card">
    <span class="tag">Featured Article</span>
    <h2><a href="/<?= e($featured['slug']) ?>"><?= e($featured['title']) ?></a></h2>
    <p><?= e($featured['summary']) ?></p>
    <p><a class="btn" href="/<?= e($featured['slug']) ?>">Read article →</a></p>
  </div>
  <?php endif; ?>

  <div class="card">
    <span class="tag">Featured Controversy</span>
    <h2><a href="/The_Gary_Controversy">The Gary Controversy</a></h2>
    <p>In 1989, <a href="/Professor_Gary_Fredson">Professor Gary Fredson</a> submitted a paper proposing that certain phenomena might not be Fred. Although formally rejected, the dispute divided the <a href="/Department_of_Theoretical_Fredology">Department of Theoretical Fredology</a> for decades.</p>
    <p><a class="btn" href="/The_Gary_Controversy">Read dossier →</a> <a class="btn" href="/The_North-South_Fred_Dispute">North–South Dispute</a></p>
  </div>
</div>

<div class="grid2">
  <div class="card">
    <span class="tag">Did You Know?</span>
    <h2>From the Archives</h2>
    <ul>
      <?php foreach ($dykShown as $dyk): ?>
        <li><?= wiki_render_links_html($dyk, $all) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="card">
    <span class="tag">Historical Milestone</span>
    <h2><a href="/The_Fred_Event_of_1974">The Fred Event of 1974</a></h2>
    <p>Initially filed as a minor cartographic discrepancy, the 1974 synchronization anomaly triggered <a href="/The_Great_Fred_Reclassification">The Great Fred Reclassification</a>, the withdrawal of six geographical models, and the reassignment of 214 municipal street signs.</p>
    <p><a class="btn" href="/The_Fred_Event_of_1974">View chronology →</a></p>
  </div>
</div>

<div class="grid2">
  <div class="card">
    <span class="tag">Disputed &amp; Amended</span>
    <h2>Under Editorial Review</h2>
    <ul>
      <?php foreach (array_slice($disputed, 0, 6) as $item): ?>
        <li>
          <a href="/<?= e($item['slug']) ?>"><?= e($item['title']) ?></a>
          <span style="color:var(--muted);font-size:12px;margin-left:6px;">— <?= e($item['category']) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="card">
    <span class="tag">Recently Ratified</span>
    <h2>Latest Canonizations</h2>
    <ul>
      <?php foreach ($recent as $item): ?>
        <li>
          <a href="/<?= e($item['slug']) ?>"><?= e($item['title']) ?></a>
          <span style="color:var(--muted);font-size:12px;margin-left:6px;">— <?= e($item['category']) ?> · <?= e($item['canon_date'] ?? '') ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<div class="card">
  <span class="tag">Browse by Discipline</span>
  <h2>Canonical Categories</h2>
  <div class="cat-pills">
    <?php foreach ($cats as $catName => $catCount): ?>
      <a class="cat-pill" href="/search.php?category=<?= urlencode($catName) ?>"><?= e(ucfirst($catName)) ?> (<?= (int)$catCount ?>)</a>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <span class="tag">Complete Index</span>
  <h2>All Canonized Articles (<?= count($sortedAll) ?>)</h2>
  <ul style="columns:2;gap:24px;">
    <?php foreach ($sortedAll as $a): ?>
      <li><a href="/<?= e($a['slug']) ?>"><?= e($a['title']) ?></a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php
wiki_footer();
