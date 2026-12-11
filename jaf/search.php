<?php
// jaf/search.php — Full-Text, Faceted & Paginated Search Across Volumes 1–49.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$q = trim((string)($_GET['q'] ?? ''));
$vol = trim((string)($_GET['volume'] ?? ''));
$decade = trim((string)($_GET['decade'] ?? ''));
$type = trim((string)($_GET['type'] ?? ''));
$tier = trim((string)($_GET['tier'] ?? ''));
$fullOnly = !empty($_GET['full_only']);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$corpus = jaf_load_corpus();
$allTypes = [];
foreach ($corpus as $item) {
    $t = (string)($item['type'] ?? '');
    if ($t !== '') $allTypes[$t] = true;
}
ksort($allTypes);

$results = jaf_search($q, [
    'volume' => $vol,
    'decade' => $decade,
    'type' => $type,
    'tier' => $tier,
    'full_only' => $fullOnly,
]);

$totalResults = count($results);
$totalPages = max(1, (int)ceil($totalResults / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;
$pagedResults = array_slice($results, $offset, $perPage);

$buildPageUrl = static function (int $targetPage) use ($q, $vol, $decade, $type, $tier, $fullOnly): string {
    $params = [];
    if ($q !== '') $params['q'] = $q;
    if ($vol !== '') $params['volume'] = $vol;
    if ($decade !== '') $params['decade'] = $decade;
    if ($type !== '') $params['type'] = $type;
    if ($tier !== '') $params['tier'] = $tier;
    if ($fullOnly) $params['full_only'] = '1';
    if ($targetPage > 1) $params['page'] = (string)$targetPage;
    return '/search' . (!empty($params) ? '?' . http_build_query($params) : '');
};

jaf_header('Search Archive', 'search', $q);
?>
<span class="eyebrow">Repository Index · 1978–2026 (<?= count($corpus) ?> Records)</span>
<h1>Search the Journal</h1>

<style>
  .search-grid{display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto auto;gap:10px;align-items:end}
  @media(max-width:980px){.search-grid{grid-template-columns:1fr 1fr}}
  @media(max-width:600px){.search-grid{grid-template-columns:1fr}}
</style>
<form class="panel search-grid" action="/search" method="get">
  <div>
    <label for="sq" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">QUERY (TITLE, AUTHOR, DOI, KEYWORDS, TEXT)</label>
    <input id="sq" type="search" name="q" value="<?= e($q) ?>" placeholder="e.g. Alvarez, JAF-94-112, Meridian, RLFF…" style="width:100%;padding:8px 10px;border:1px solid #c8c2b6;background:var(--bg);font-size:14px;">
  </div>
  <div>
    <label for="svol" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">VOLUME</label>
    <select id="svol" name="volume" style="width:100%;padding:8px;border:1px solid #c8c2b6;background:var(--bg);font-size:14px;">
      <option value="">All Volumes</option>
      <?php for ($v = 49; $v >= 1; $v--): ?>
        <option value="<?= $v ?>" <?= (string)$v === $vol ? 'selected' : '' ?>>Vol. <?= $v ?> (<?= $v + 1977 ?>)</option>
      <?php endfor; ?>
    </select>
  </div>
  <div>
    <label for="sdec" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">DECADE</label>
    <select id="sdec" name="decade" style="width:100%;padding:8px;border:1px solid #c8c2b6;background:var(--bg);font-size:14px;">
      <option value="">All Decades</option>
      <?php foreach ([2020, 2010, 2000, 1990, 1980, 1970] as $d): ?>
        <option value="<?= $d ?>" <?= (string)$d === $decade ? 'selected' : '' ?>><?= $d ?>s</option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label for="stype" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">TYPE</label>
    <select id="stype" name="type" style="width:100%;padding:8px;border:1px solid #c8c2b6;background:var(--bg);font-size:14px;">
      <option value="">All Types</option>
      <?php foreach (array_keys($allTypes) as $t): ?>
        <option value="<?= e($t) ?>" <?= strcasecmp($t, $type) === 0 ? 'selected' : '' ?>><?= e($t) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label for="stier" style="display:block;font-size:12px;font-weight:700;color:var(--muted);margin-bottom:4px;">TIER</label>
    <select id="stier" name="tier" style="width:100%;padding:8px;border:1px solid #c8c2b6;background:var(--bg);font-size:14px;">
      <option value="">All Tiers</option>
      <option value="1" <?= $tier === '1' ? 'selected' : '' ?>>Tier 1 — Full Paper</option>
      <option value="2" <?= $tier === '2' ? 'selected' : '' ?>>Tier 2 — Extended Abstract</option>
      <option value="3" <?= $tier === '3' ? 'selected' : '' ?>>Tier 3 — Archival Record</option>
    </select>
  </div>
  <div>
    <label style="display:flex;align-items:center;gap:6px;font-size:13px;padding:8px 0;cursor:pointer;white-space:nowrap;">
      <input type="checkbox" name="full_only" value="1" <?= $fullOnly ? 'checked' : '' ?>> Full text only
    </label>
  </div>
  <div>
    <button type="submit" class="btn btn-primary" style="padding:8px 16px;">Search</button>
  </div>
</form>

<p style="font-size:14px;color:var(--muted);margin:0 0 14px;">
  Showing <strong><?= $totalResults === 0 ? 0 : ($offset + 1) ?>–<?= min($offset + $perPage, $totalResults) ?></strong> of <strong><?= $totalResults ?></strong> matching record<?= $totalResults === 1 ? '' : 's' ?><?= $q !== '' ? ' for “' . e($q) . '”' : '' ?>.
</p>

<div class="panel">
  <?php if (empty($pagedResults)): ?>
    <p style="margin:0;">No records matched your search criteria. Try clearing filters or searching by volume or author surname.</p>
  <?php else: ?>
    <?php foreach ($pagedResults as $art):
      $artTier = jaf_resolve_tier($art);
    ?>
    <article class="article-item">
      <span class="badge <?= e(jaf_tier_badge_class($artTier)) ?>"><?= e(jaf_tier_label($artTier)) ?></span>
      <span class="badge <?= ($art['status'] ?? '') === 'retracted' ? 'badge-retracted' : '' ?>">
        <?= ($art['status'] ?? '') === 'retracted' ? 'Retracted (' . e($art['retraction_order']) . ')' : e($art['type']) ?>
      </span>
      <?php if (jaf_has_facsimile($art)): ?>
        <span class="badge badge-facsimile">Archival Facsimile</span>
      <?php endif; ?>
      <div class="article-item-title"><a href="/article/<?= e($art['slug']) ?>"><?= e($art['title']) ?></a></div>
      <div class="article-item-meta">
        <?= e(jaf_format_authors($art['authors'] ?? [])) ?> ·
        <a href="/issue/<?= (int)$art['volume'] ?>/<?= e($art['issue']) ?>"><?= e(jaf_issue_label((int)$art['volume'], (string)$art['issue'], (int)$art['year'], (string)$art['month'])) ?></a>,
        pp. <?= e($art['pages']) ?> · <span class="mono"><a href="/doi/<?= e($art['doi']) ?>"><?= e($art['doi']) ?></a></span>
      </div>
      <p class="article-item-abstract"><?= e($art['abstract']) ?></p>
    </article>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php if ($totalPages > 1): ?>
<div class="actions-row" style="justify-content:space-between;align-items:center;">
  <div>
    <?php if ($page > 1): ?>
      <a class="btn" href="<?= e($buildPageUrl($page - 1)) ?>">← Previous</a>
    <?php endif; ?>
    <?php if ($page < $totalPages): ?>
      <a class="btn" href="<?= e($buildPageUrl($page + 1)) ?>">Next →</a>
    <?php endif; ?>
  </div>
  <span style="font-size:13px;color:var(--muted);">Page <?= $page ?> of <?= $totalPages ?></span>
</div>
<?php endif; ?>
<?php
jaf_footer();
