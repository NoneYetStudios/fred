<?php
// jaf/index.php — Journal of Applied Fredology Homepage.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$journal = jaf_journal();
$corpus = jaf_load_corpus();
$curVol = (int)($journal['current_volume'] ?? 49);
$curIssue = (string)($journal['current_issue'] ?? '4');
$currentArticles = jaf_get_issue($curVol, $curIssue);

$featuredSlugs = [
    'alvarez-fredrickson-1979-metrological-convergence',
    'alvarez-1991-residual-vanishing',
    'order-jaf-94-112-retraction-notice',
    'fredrickson-1998-alvarez-fred-corrections-over-specified',
    'ccfr-2023-rlff-architectural-stability',
    'fred-fredrickson-2023-convergent-outcomes',
];
$featured = [];
foreach ($featuredSlugs as $s) {
    $found = jaf_find_by_slug($s);
    if ($found) {
        $featured[] = $found;
    }
}

$stats = jaf_stats();
$tierDist = $stats['tier_distribution'] ?? [];
$fullCount = (int)($tierDist['tier_1_full_papers'] ?? 0);
$totalCount = (int)($stats['total_articles'] ?? count($corpus));

jaf_header('', 'home');
?>
<div class="layout-2col">
  <div>
    <div class="panel">
      <span class="eyebrow">Current Issue · <?= e($journal['current_issue_label'] ?? 'Vol. 49, No. 4 (December 2026)') ?></span>
      <h2 style="margin-top:0;border-bottom:none;padding-bottom:0;">Volume <?= $curVol ?>, Issue <?= e($curIssue) ?></h2>
      <p style="margin:6px 0 16px;color:var(--muted);font-size:14px;">Published December 1, 2026 · DOI Prefix <span class="mono">10.1978/JAF.49.4</span> · <a href="/current">View complete issue table of contents →</a></p>

      <?php foreach ($currentArticles as $art): ?>
      <article class="article-item">
        <span class="badge badge-tier-1">Full Paper</span>
        <span class="badge"><?= e($art['type']) ?></span>
        <div class="article-item-title"><a href="/article/<?= e($art['slug']) ?>"><?= e($art['title']) ?></a></div>
        <div class="article-item-meta">
          <?= e(jaf_format_authors($art['authors'] ?? [])) ?> · pp. <?= e($art['pages']) ?> ·
          <span class="mono"><a href="/doi/<?= e($art['doi']) ?>"><?= e($art['doi']) ?></a></span>
        </div>
        <p class="article-item-abstract"><?= e($art['abstract']) ?></p>
        <div class="actions-row">
          <a class="btn btn-primary" href="/article/<?= e($art['slug']) ?>">Read Full Text</a>
          <a class="btn" href="/pdf/<?= e($art['slug']) ?>">Download PDF</a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <div class="panel">
      <span class="eyebrow">Canonical Historical Scholarship</span>
      <h2 style="margin-top:0;">Landmark Papers &amp; Institutional Texts (1978–2023)</h2>
      <p style="color:var(--muted);font-size:14px;margin:0 0 10px;">Selected full-text papers from Volumes 1–48 preserved alongside digitized pre-2005 archival facsimiles.</p>
      <?php foreach ($featured as $art):
        $fTier = jaf_resolve_tier($art);
      ?>
      <article class="article-item">
        <span class="badge <?= e(jaf_tier_badge_class($fTier)) ?>"><?= e(jaf_tier_label($fTier)) ?></span>
        <span class="badge"><?= e($art['type']) ?></span>
        <?php if (jaf_has_facsimile($art)): ?>
          <span class="badge badge-facsimile">Archival Facsimile</span>
        <?php endif; ?>
        <div class="article-item-title"><a href="/article/<?= e($art['slug']) ?>"><?= e($art['title']) ?></a></div>
        <div class="article-item-meta">
          <?= e(jaf_format_authors($art['authors'] ?? [])) ?> ·
          <a href="/issue/<?= (int)$art['volume'] ?>/<?= e($art['issue']) ?>"><?= e(jaf_issue_label((int)$art['volume'], (string)$art['issue'], (int)$art['year'], (string)$art['month'])) ?></a>,
          pp. <?= e($art['pages']) ?> · <span class="mono"><?= e($art['doi']) ?></span>
        </div>
        <div class="actions-row">
          <a class="btn" href="/article/<?= e($art['slug']) ?>">Full Text</a>
          <a class="btn" href="/pdf/<?= e($art['slug']) ?>">PDF</a>
          <?php if (jaf_has_facsimile($art)): ?>
            <a class="btn" href="/facsimile/<?= e($art['slug']) ?>">Archival Facsimile</a>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
      <p style="margin:14px 0 0;"><a href="/archive">Browse all 49 volumes, 196 quarterly issues &amp; 24 Biennial Errata Supplements (<?= $totalCount ?> articles) →</a></p>
    </div>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">About the Journal</span>
      <h3 style="margin-top:0;">Aims &amp; Scope</h3>
      <p style="font-size:14px;margin:0 0 12px;"><?= e($journal['aims_and_scope'] ?? '') ?></p>
      <ul class="meta-list">
        <li><span class="meta-label">Founded</span>1978 (Volume 1 = 1978; Vol. N = Year − 1977)</li>
        <li><span class="meta-label">Publication Schedule</span>Quarterly + Biennial Errata Supplement</li>
        <li><span class="meta-label">Indexed Corpus</span><?= $totalCount ?> records (<?= $fullCount ?> Full Papers · <?= (int)($tierDist['tier_2_extended_abstracts'] ?? 0) ?> Ext. Abstracts · <?= (int)($tierDist['tier_3_archival_records'] ?? 0) ?> Archival)</li>
        <li><span class="meta-label">Review Standard</span><?= e($journal['metrics']['review_protocol'] ?? 'Strict Double-Blind Fred-Review') ?></li>
        <li><span class="meta-label">Acceptance Rate</span><?= e($journal['metrics']['acceptance_rate'] ?? '18.4%') ?> (median <?= (int)($journal['metrics']['median_first_decision_weeks'] ?? 11) ?> weeks)</li>
      </ul>
    </div>

    <div class="retraction-banner">
      <h3>Permanent Archival Notice: Order JAF-94-112</h3>
      <p style="font-size:13.5px;margin:0 0 10px;">Issued September 19, 1994 (<span class="mono">Vol. 17, No. 4, pp. 301–302</span>), withdrawing <span class="mono">Vol. 17, No. 2, pp. 44–78</span> as <em>Corroborated / Administratively Void</em> due to control-group enrollment non-compliance.</p>
      <a class="btn" href="/order-jaf-94-112">Read Order JAF-94-112 →</a>
    </div>

    <div class="panel">
      <span class="eyebrow">Scholarly Ecosystem</span>
      <h3 style="margin-top:0;">Explore the Civilization</h3>
      <ul class="meta-list">
        <li><a href="/reference">Reference Works &amp; Terminology →</a></li>
        <li><a href="/reference#lost-and-fragmentary">Lost &amp; Fragmentary Works (7 Items) →</a></li>
        <li><a href="/special-editions">Retrospective Special Editions (7 Collections) →</a></li>
        <li><a href="/canons">Curated &amp; Great Bureaucratic Canons →</a></li>
        <li><a href="/scholars">Scholars &amp; Contributors (21 Profiles) →</a></li>
        <li><a href="/genealogy">Academic Genealogy (5 Lineages) →</a></li>
        <li><a href="/institutions">Institutional Profiles (10 Organizations) →</a></li>
        <li><a href="/honors">Academic Honors &amp; Medals (5 Distinctions) →</a></li>
        <li><a href="/reputation">Scholarly Reputation &amp; Most Cited →</a></li>
        <li><a href="/discipline-history">History of Applied Fredology (1974–2026) →</a></li>
        <li><a href="/conferences">Conferences &amp; Symposia (11 Assemblies) →</a></li>
        <li><a href="/debates">Major Feuds &amp; Debates (6 Dossiers) →</a></li>
      </ul>
    </div>

    <div class="panel">
      <span class="eyebrow">For Authors &amp; Referees</span>
      <h3 style="margin-top:0;">Editorial Policies</h3>
      <ul class="meta-list">
        <li><a href="/submissions">Author &amp; Circular 12-B Guidelines</a></li>
        <li><a href="/peer-review">Double-Blind Fred-Review Protocol</a></li>
        <li><a href="/ethics">Ethics &amp; Notebook Deposit Rules</a></li>
        <li><a href="/corrections">Corrections &amp; Biennial Supplements</a></li>
        <li><a href="/editorial-board">Board of Senior Editors (12)</a></li>
      </ul>
    </div>
  </aside>
</div>
<?php
jaf_footer();
