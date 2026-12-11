<?php
// jaf/issue.php — Current Issue and Volume/Issue Table of Contents.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$journal = jaf_journal();
$isCurrent = isset($_GET['current']) && $_GET['current'] === '1';
$vol = $isCurrent ? (int)($journal['current_volume'] ?? 49) : (int)($_GET['vol'] ?? ($journal['current_volume'] ?? 49));
$issue = $isCurrent ? (string)($journal['current_issue'] ?? '4') : strtoupper(trim((string)($_GET['issue'] ?? ($journal['current_issue'] ?? '4'))));

$items = jaf_get_issue($vol, $issue);
$year = $vol + 1977;
$month = !empty($items) ? (string)$items[0]['month'] : ($issue === 'S' ? 'December' : '');
$label = jaf_issue_label($vol, $issue, $year, $month);

$allVols = jaf_list_volumes();
$volInfo = $allVols[$vol] ?? null;

jaf_header($label, $isCurrent ? 'current' : 'archive');
?>
<span class="eyebrow"><?= $isCurrent ? 'Current Issue' : 'Archival Issue Record' ?></span>
<h1><?= e($label) ?></h1>
<p style="color:var(--muted);font-size:14px;margin:0 0 20px;">
  Published by The Fred Institute Press · Volume <?= $vol ?> corresponds to calendar year <?= $year ?> ·
  DOI Issue Prefix: <span class="mono">10.1978/JAF.<?= $vol ?>.<?= e($issue) ?></span>
</p>

<?php if ($volInfo && count($volInfo['issues']) > 1): ?>
<div class="panel-muted" style="padding:12px 16px;">
  <strong>Other indexed issues in Volume <?= $vol ?> (<?= $year ?>):</strong>
  <?php foreach ($volInfo['issues'] as $issCode => $issData): ?>
    <?php if ((string)$issCode === $issue): ?>
      <span class="badge" style="margin-left:6px;"><?= $issCode === 'S' ? 'Suppl.' : 'No. ' . e($issCode) ?> (Current View)</span>
    <?php else: ?>
      <a class="btn" style="padding:3px 9px;font-size:12px;margin-left:6px;" href="/issue/<?= $vol ?>/<?= e($issCode) ?>"><?= $issCode === 'S' ? 'Biennial Errata Suppl.' : 'No. ' . e($issCode) ?></a>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (empty($items)): ?>
<div class="panel">
  <p style="margin:0;">No cataloged entries are indexed in the online repository for <?= e($label) ?>. Complete print holdings are maintained in the Fred Monograph Archives, North Fred. <a href="/archive">Return to the Volume Archive →</a></p>
</div>
<?php else: ?>
<div class="panel">
  <?php foreach ($items as $art):
    $tier = jaf_resolve_tier($art);
    $tierLabel = jaf_tier_label($tier);
    $tierClass = jaf_tier_badge_class($tier);
    $cta = $tier === 1 ? 'Read Full Paper' : ($tier === 2 ? 'View Extended Abstract' : 'View Archival Record');
  ?>
  <article class="article-item">
    <span class="badge <?= e($tierClass) ?>"><?= e($tierLabel) ?></span>
    <?php if (jaf_is_forthcoming($art)): ?>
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
      <?= e(jaf_format_authors($art['authors'] ?? [])) ?> · pp. <?= e($art['pages']) ?> ·
      <span class="mono"><a href="/doi/<?= e($art['doi']) ?>"><?= e($art['doi']) ?></a></span>
    </div>
    <p class="article-item-abstract"><?= e($art['abstract']) ?></p>
    <div class="actions-row">
      <a class="btn btn-primary" href="/article/<?= e($art['slug']) ?>"><?= e($cta) ?></a>
      <a class="btn" href="/pdf/<?= e($art['slug']) ?>">PDF</a>
      <?php if (jaf_has_facsimile($art)): ?>
        <a class="btn" href="/facsimile/<?= e($art['slug']) ?>">Archival Facsimile</a>
      <?php endif; ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php
jaf_footer();
