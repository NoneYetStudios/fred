<?php
// wiki/search.php — FredWiki Search & Directory.

declare(strict_types=1);

require_once __DIR__ . '/lib/wiki.php';
require_once __DIR__ . '/lib/layout.php';

$articlesDir = __DIR__ . '/data/articles';
$all = wiki_load_articles($articlesDir);
$cats = wiki_category_counts($all);

$q = trim((string)($_GET['q'] ?? ''));
$category = strtolower(trim((string)($_GET['category'] ?? '')));

$results = wiki_search_articles($articlesDir, $q, $category !== '' ? $category : null);

$pageTitle = 'Browse Entries — FredWiki';
if ($q !== '') {
    $pageTitle = "Search: $q — FredWiki";
} elseif ($category !== '') {
    $pageTitle = ucfirst($category) . ' — FredWiki';
}

wiki_header($pageTitle, $q, $all);
?>
<h1>
  <?php if ($q !== ''): ?>
    Search Results for “<?= e($q) ?>”
  <?php elseif ($category !== ''): ?>
    Category: <?= e(ucfirst($category)) ?>
  <?php else: ?>
    Browse FredWiki Entries
  <?php endif; ?>
</h1>

<div class="cat-pills">
  <a class="cat-pill <?= $category === '' ? 'active' : '' ?>" href="/search.php<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">All (<?= count($all) ?>)</a>
  <?php foreach ($cats as $catName => $catCount): ?>
    <a class="cat-pill <?= $category === $catName ? 'active' : '' ?>" href="/search.php?category=<?= urlencode($catName) ?><?= $q !== '' ? '&q=' . urlencode($q) : '' ?>"><?= e(ucfirst($catName)) ?> (<?= (int)$catCount ?>)</a>
  <?php endforeach; ?>
</div>

<p style="color:var(--muted);font-size:13px;">
  Found <strong><?= count($results) ?></strong> canonical <?= count($results) === 1 ? 'entry' : 'entries' ?>.
</p>

<?php if (empty($results)): ?>
  <div class="notice">
    No matching FredWiki entries were found<?= $q !== '' ? ' for “' . e($q) . '”' : '' ?>. Try searching for <a href="/Fred">Fred</a>, <a href="/The_Fred_Principle">The Fred Principle</a>, or <a href="/random.php">visit a random article</a>.
  </div>
<?php else: ?>
  <?php foreach ($results as $a): ?>
    <div class="card">
      <span class="tag"><?= e($a['category']) ?></span>
      <h2 style="margin-top:8px;"><a href="/<?= e($a['slug']) ?>"><?= e($a['title']) ?></a></h2>
      <p><?= wiki_render_links_html((string)$a['summary'], $all) ?></p>
      <div style="font-size:12px;color:var(--muted);">Authority: <?= e($a['authority']) ?></div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php
wiki_footer();
