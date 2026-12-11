<?php
// jaf/archive.php — Complete 49-Volume Archive Browser with Tier Filtering (1978–2026).

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$volumes = jaf_list_volumes();
$stats = jaf_stats();
$tierDist = $stats['tier_distribution'] ?? [];
$totalRecords = (int)($stats['total_articles'] ?? 0);

$selectedDecade = isset($_GET['decade']) && $_GET['decade'] !== '' ? (int)$_GET['decade'] : null;
$selectedEra = trim((string)($_GET['era'] ?? ''));
$selectedTier = isset($_GET['tier']) && in_array((int)$_GET['tier'], [1, 2, 3], true) ? (int)$_GET['tier'] : null;
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

$eras = [
    'formative'       => ['label' => '1978–1985 · Formative Period', 'min' => 1978, 'max' => 1985],
    'standardization' => ['label' => '1986–1999 · Standardization Era', 'min' => 1986, 'max' => 1999],
    'computational'   => ['label' => '2000–2014 · Computational Era', 'min' => 2000, 'max' => 2014],
    'modern'          => ['label' => '2015–2026 · Modern Empirical', 'min' => 2015, 'max' => 2026],
];

$buildArchiveUrl = static function (?int $tier, ?int $decade, string $era, int $targetPage = 1): string {
    $params = [];
    if ($tier !== null) $params['tier'] = (string)$tier;
    if ($decade !== null) $params['decade'] = (string)$decade;
    if ($era !== '') $params['era'] = $era;
    if ($targetPage > 1) $params['page'] = (string)$targetPage;
    return '/archive' . (!empty($params) ? '?' . http_build_query($params) : '');
};

$tierArticles = [];
$totalTierResults = 0;
$totalPages = 1;
$offset = 0;

if ($selectedTier !== null) {
    $allMatches = jaf_search('', [
        'tier'   => (string)$selectedTier,
        'decade' => $selectedDecade !== null ? (string)$selectedDecade : '',
    ]);
    if ($selectedEra !== '' && isset($eras[$selectedEra])) {
        $minY = $eras[$selectedEra]['min'];
        $maxY = $eras[$selectedEra]['max'];
        $allMatches = array_values(array_filter($allMatches, static fn($a) => (int)$a['year'] >= $minY && (int)$a['year'] <= $maxY));
    }
    $totalTierResults = count($allMatches);
    $totalPages = max(1, (int)ceil($totalTierResults / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;
    $tierArticles = array_slice($allMatches, $offset, $perPage);
} else {
    $byDecade = [];
    foreach ($volumes as $v) {
        $dec = $v['decade'];
        $yr = (int)$v['year'];
        if ($selectedDecade !== null && $dec !== $selectedDecade) {
            continue;
        }
        if ($selectedEra !== '' && isset($eras[$selectedEra])) {
            if ($yr < $eras[$selectedEra]['min'] || $yr > $eras[$selectedEra]['max']) {
                continue;
            }
        }
        $byDecade[$dec][] = $v;
    }
    krsort($byDecade);
}

jaf_header('Archive (Vols. 1–49)', 'archive');
?>
<span class="eyebrow">Complete Historical Repository · 1978–2026</span>
<h1>Journal Archive (Volumes 1–49)</h1>
<p class="lead">Indexing <strong><?= $totalRecords ?></strong> publications across <strong>49 volumes</strong>, <strong>196 quarterly issues</strong>, and <strong>24 Biennial Errata Supplements</strong>: <strong><?= (int)($tierDist['tier_1_full_papers'] ?? 0) ?> Full Papers</strong>, <strong><?= (int)($tierDist['tier_2_extended_abstracts'] ?? 0) ?> Extended Abstracts</strong>, and <strong><?= (int)($tierDist['tier_3_archival_records'] ?? 0) ?> Archival Records</strong>.</p>

<div class="actions-row" style="margin-bottom:10px;">
  <a class="btn <?= $selectedTier === null ? 'btn-primary' : '' ?>" href="<?= e($buildArchiveUrl(null, $selectedDecade, $selectedEra)) ?>">All Tiers (<?= $totalRecords ?>)</a>
  <a class="btn <?= $selectedTier === 1 ? 'btn-primary' : '' ?>" href="<?= e($buildArchiveUrl(1, $selectedDecade, $selectedEra)) ?>">Tier 1 · Full Papers (<?= (int)($tierDist['tier_1_full_papers'] ?? 0) ?>)</a>
  <a class="btn <?= $selectedTier === 2 ? 'btn-primary' : '' ?>" href="<?= e($buildArchiveUrl(2, $selectedDecade, $selectedEra)) ?>">Tier 2 · Extended Abstracts (<?= (int)($tierDist['tier_2_extended_abstracts'] ?? 0) ?>)</a>
  <a class="btn <?= $selectedTier === 3 ? 'btn-primary' : '' ?>" href="<?= e($buildArchiveUrl(3, $selectedDecade, $selectedEra)) ?>">Tier 3 · Archival Records (<?= (int)($tierDist['tier_3_archival_records'] ?? 0) ?>)</a>
</div>

<div class="actions-row" style="margin-bottom:10px;">
  <a class="btn <?= ($selectedDecade === null && $selectedEra === '') ? 'btn-primary' : '' ?>" href="<?= e($buildArchiveUrl($selectedTier, null, '')) ?>">All Decades</a>
  <?php foreach ([2020, 2010, 2000, 1990, 1980, 1970] as $d): ?>
    <a class="btn <?= $selectedDecade === $d ? 'btn-primary' : '' ?>" href="<?= e($buildArchiveUrl($selectedTier, $d, '')) ?>"><?= $d ?>s</a>
  <?php endforeach; ?>
</div>
<div class="actions-row" style="margin-bottom:24px;">
  <?php foreach ($eras as $eraKey => $eraInfo): ?>
    <a class="btn <?= $selectedEra === $eraKey ? 'btn-primary' : '' ?>" href="<?= e($buildArchiveUrl($selectedTier, null, $eraKey)) ?>"><?= e($eraInfo['label']) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($selectedTier !== null): ?>
  <h2><?= e(jaf_tier_label($selectedTier)) ?>s (<?= $totalTierResults ?>)</h2>
  <p style="font-size:14px;color:var(--muted);margin:0 0 14px;">
    Showing <strong><?= $totalTierResults === 0 ? 0 : ($offset + 1) ?>–<?= min($offset + $perPage, $totalTierResults) ?></strong> of <strong><?= $totalTierResults ?></strong> Tier <?= $selectedTier ?> publications.
  </p>
  <div class="panel">
    <?php if (empty($tierArticles)): ?>
      <p style="margin:0;">No publications in this tier matched the selected decade/era filter.</p>
    <?php else: ?>
      <?php foreach ($tierArticles as $art):
        $isArtForthcoming = jaf_is_forthcoming($art);
      ?>
      <article class="article-item">
        <span class="badge <?= e(jaf_tier_badge_class($selectedTier)) ?>"><?= e(jaf_tier_label($selectedTier)) ?></span>
        <?php if ($isArtForthcoming): ?>
          <span class="badge">Forthcoming · <?= e((string)($art['publication_date'] ?? '')) ?></span>
        <?php endif; ?>
        <span class="badge <?= jaf_effective_status($art) === 'retracted' ? 'badge-retracted' : '' ?>">
          <?= jaf_effective_status($art) === 'retracted' ? 'Retracted (' . e($art['retraction_order']) . ')' : e($art['type']) ?>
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
        <a class="btn" href="<?= e($buildArchiveUrl($selectedTier, $selectedDecade, $selectedEra, $page - 1)) ?>">← Previous</a>
      <?php endif; ?>
      <?php if ($page < $totalPages): ?>
        <a class="btn" href="<?= e($buildArchiveUrl($selectedTier, $selectedDecade, $selectedEra, $page + 1)) ?>">Next →</a>
      <?php endif; ?>
    </div>
    <span style="font-size:13px;color:var(--muted);">Page <?= $page ?> of <?= $totalPages ?></span>
  </div>
  <?php endif; ?>
<?php else: ?>
  <?php foreach ($byDecade as $decade => $vols): ?>
  <h2><?= $decade ?>s</h2>
  <table class="data-table">
    <thead>
      <tr>
        <th style="width:12%;">Volume</th>
        <th style="width:9%;">Year</th>
        <th style="width:45%;">Indexed Issues &amp; Supplements</th>
        <th style="width:20%;">Tier Composition</th>
        <th style="width:14%;">Format</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($vols as $v):
        $tc = $v['tier_counts'] ?? ['1' => (int)($v['full_count'] ?? 0), '2' => 0, '3' => max(0, (int)$v['article_count'] - (int)($v['full_count'] ?? 0))];
        $t1 = (int)($tc['1'] ?? 0);
        $t2 = (int)($tc['2'] ?? 0);
        $t3 = (int)($tc['3'] ?? 0);
      ?>
      <tr>
        <td><strong>Vol. <?= (int)$v['volume'] ?></strong></td>
        <td><?= (int)$v['year'] ?></td>
        <td>
          <?php foreach ($v['issues'] as $issCode => $issData): ?>
            <a class="btn" style="padding:3px 8px;font-size:12px;margin:2px 4px 2px 0;" href="/issue/<?= (int)$v['volume'] ?>/<?= e($issCode) ?>">
              <?= $issCode === 'S' ? 'Suppl. (Errata)' : 'No. ' . e($issCode) . ' (' . e($issData['month']) . ')' ?>
            </a>
          <?php endforeach; ?>
        </td>
        <td style="font-size:13px;">
          <strong><?= (int)$v['article_count'] ?></strong> records<br>
          <span style="color:var(--muted);font-size:12px;">
            <?= $t1 > 0 ? $t1 . ' Full' : '' ?><?= ($t1 > 0 && $t2 > 0) ? ' · ' : '' ?><?= $t2 > 0 ? $t2 . ' Ext.' : '' ?><?= (($t1 > 0 || $t2 > 0) && $t3 > 0) ? ' · ' : '' ?><?= $t3 > 0 ? $t3 . ' Archival' : '' ?>
          </span>
        </td>
        <td>
          <?php if ((int)$v['year'] <= 2004): ?>
            <span class="badge badge-facsimile">Print + Facsimile</span>
          <?php else: ?>
            <span class="badge badge-full">Digital Edition</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php endforeach; ?>
<?php endif; ?>
<?php
jaf_footer();
