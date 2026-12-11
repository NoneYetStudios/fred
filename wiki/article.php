<?php
// wiki/article.php — FredWiki Article Renderer.

declare(strict_types=1);

require_once __DIR__ . '/lib/wiki.php';
require_once __DIR__ . '/lib/layout.php';

$articlesDir = __DIR__ . '/data/articles';
$all = wiki_load_articles($articlesDir);

$id    = isset($_GET['id']) ? (string)$_GET['id'] : null;
$slug  = isset($_GET['slug']) ? (string)$_GET['slug'] : null;
$title = isset($_GET['title']) ? (string)$_GET['title'] : null;

$article = wiki_find_article($articlesDir, $id, $slug ?? $title);

if (!$article) {
    http_response_code(404);
    wiki_header('Article Not Found — FredWiki', '', $all);
    ?>
    <h1>Entry Not Found</h1>
    <div class="notice">
      No canonized FredWiki article matched your request. Per <a href="/Circular_12-B">Circular 12-B</a>, unmapped inquiries resolve to <a href="/Fred">Fred</a>.
    </div>
    <p><a class="btn" href="/">Return to Main Page</a> <a class="btn" href="/random.php">Random Article</a></p>
    <?php
    wiki_footer();
    exit;
}

wiki_header($article['title'] . ' — FredWiki', '', $all);

function wiki_render_article_html(string $text, array $all): string {
    $html = wiki_render_links_html($text, $all);
    return (string)preg_replace_callback(
        '/\[DOI:\s*(10\.1978\/JAF\.[0-9A-Za-z.]+)\]/',
        static fn(array $m): string => '[<a href="https://jaf.everythingisnamedfred.com/doi/' . e($m[1]) . '" target="_blank" rel="noopener">DOI: ' . e($m[1]) . '</a>]',
        $html
    );
}
?>
<span class="tag"><a href="/search.php?category=<?= urlencode((string)$article['category']) ?>" style="color:inherit;"><?= e($article['category']) ?></a></span>
<h1><?= e($article['title']) ?></h1>
<div class="notice">
  <strong>Canonical Entry</strong> · ID: <code><?= e($article['article_id']) ?></code> · Authority: <?= e($article['authority']) ?>
</div>

<?php if (!empty($article['disputed_notice'])): ?>
<div class="dispute-banner">
  <strong>Editorial &amp; Doctrinal Notice:</strong> <?= wiki_render_article_html((string)$article['disputed_notice'], $all) ?>
</div>
<?php endif; ?>

<?php if (!empty($article['infobox']) && is_array($article['infobox'])): ?>
<aside class="infobox">
  <div class="infobox-title"><?= e($article['title']) ?></div>
  <table>
    <?php foreach ($article['infobox'] as $k => $v): ?>
      <tr>
        <th><?= e((string)$k) ?></th>
        <td><?= wiki_render_links_html((string)$v, $all) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</aside>
<?php endif; ?>

<p style="font-size:16px;"><?= wiki_render_article_html((string)$article['summary'], $all) ?></p>

<?php
$hasBody = !empty($article['body']);
$hasAmend = !empty($article['amendments']) && is_array($article['amendments']);
$hasTimeline = !empty($article['timeline']) && is_array($article['timeline']);
$hasCitations = !empty($article['citations']) && is_array($article['citations']);
$tocCount = ($hasBody ? count($article['body']) : 0) + ($hasAmend ? 1 : 0) + ($hasTimeline ? 1 : 0);
?>

<?php if ($tocCount > 1): ?>
<div class="toc">
  <strong>Contents</strong>
  <ul>
    <?php $secNum = 1; ?>
    <?php foreach ($article['body'] ?? [] as $idx => $sec): ?>
      <li><a href="#sec-<?= $idx + 1 ?>"><?= $secNum++ . '. ' . e($sec['heading']) ?></a></li>
    <?php endforeach; ?>
    <?php if ($hasAmend): ?>
      <li><a href="#amendments"><?= $secNum++ ?>. Amendment Register</a></li>
    <?php endif; ?>
    <?php if ($hasTimeline): ?>
      <li><a href="#timeline"><?= $secNum++ ?>. Chronology</a></li>
    <?php endif; ?>
    <?php if ($hasCitations): ?>
      <li><a href="#references"><?= $secNum++ ?>. References</a></li>
    <?php endif; ?>
  </ul>
</div>
<?php endif; ?>

<?php foreach ($article['body'] ?? [] as $idx => $sec): ?>
  <h2 id="sec-<?= $idx + 1 ?>"><?= e($sec['heading']) ?></h2>
  <?php foreach ($sec['paragraphs'] ?? [] as $p): ?>
    <p><?= wiki_render_article_html((string)$p, $all) ?></p>
  <?php endforeach; ?>
<?php endforeach; ?>

<?php if ($hasAmend): ?>
  <h2 id="amendments">Amendment Register</h2>
  <table class="amend-table">
    <thead>
      <tr>
        <th>Amendment</th>
        <th>Date</th>
        <th>Issuing Body</th>
        <th>Summary</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($article['amendments'] as $am): ?>
        <tr>
          <td><strong><?= e((string)($am['id'] ?? '')) ?></strong></td>
          <td><?= e((string)($am['date'] ?? '')) ?></td>
          <td><?= wiki_render_links_html((string)($am['issuer'] ?? ''), $all) ?></td>
          <td><?= wiki_render_links_html((string)($am['summary'] ?? ''), $all) ?></td>
          <td><?= e((string)($am['status'] ?? '')) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<?php if ($hasTimeline): ?>
  <h2 id="timeline">Chronology</h2>
  <ul class="timeline-list">
    <?php foreach ($article['timeline'] as $item): ?>
      <li>
        <span class="timeline-year"><?= e((string)($item['year'] ?? '')) ?></span>
        <?= wiki_render_links_html((string)($item['event'] ?? ''), $all) ?>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>

<div style="clear:both;"></div>

<?php if (!empty($article['related_articles'])): ?>
<div class="related-box">
  <strong>Related Fredological Articles</strong>
  <ul>
    <?php foreach ($article['related_articles'] as $relId): ?>
      <?php if (isset($all[$relId])): $rel = $all[$relId]; ?>
        <li><a href="/<?= e($rel['slug']) ?>"><?= e($rel['title']) ?></a> <span style="color:var(--muted);font-size:12px;margin-left:6px;">— <?= e($rel['category']) ?></span></li>
      <?php endif; ?>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php if ($hasCitations): ?>
<h2 id="references">References</h2>
<ol class="citations">
  <?php foreach ($article['citations'] as $cit): ?>
    <li><?= wiki_render_article_html((string)$cit, $all) ?></li>
  <?php endforeach; ?>
</ol>
<?php endif; ?>

<?php
wiki_footer();
