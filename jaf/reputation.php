<?php
// jaf/reputation.php — Navigating JAF by Scholarly Reputation, Citations & Standing.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$hist = jaf_editorial_history();
$landmarks = $hist['landmark_papers'] ?? [];
$editors = $hist['editorial_succession'] ?? [];
$mostCited = jaf_most_cited(25);
$totalCitations = 0;
foreach (jaf_load_corpus() as $cr) {
    $totalCitations += count((array)($cr['cited_by'] ?? []));
}

$standingCounts = [];
$controversial = [];
foreach ($landmarks as $lp) {
    $stTier = (string)($lp['standing_tier'] ?? 'Landmark Paper');
    $standingCounts[$stTier] = ($standingCounts[$stTier] ?? 0) + 1;
    $cat = strtolower((string)($lp['category'] ?? ''));
    if ($cat === 'controversial' || $cat === 'retracted') {
        $controversial[] = $lp;
    }
}

jaf_header('Bibliometrics, Reputation & Standing', 'reputation');
?>
<span class="eyebrow">Bibliometric Impact &amp; Editorial Standing</span>
<h1>Bibliometrics, Reputation &amp; Standing</h1>
<p class="lead">Evaluate scholarly impact across forty-nine volumes of the <em>Journal of Applied Fredology</em>: live citation impact across <strong><?= number_format($totalCitations) ?></strong> verified cross-references, tiered Editorial Board standing classifications, influential Editors-in-Chief, and contested or retracted works. For curated reading tracks and bureaucratic collections, browse <a href="/canons">Curated Canons →</a>.</p>

<div class="layout-2col">
  <div>
    <section id="most-cited" class="panel">
      <span class="eyebrow">Citation Graph Impact</span>
      <h2 style="margin-top:0;">Most Cited Papers in JAF</h2>
      <p style="font-size:14px;color:var(--muted);margin:0 0 12px;">Ranked live from incoming cross-citations indexed across Volumes 1–49.</p>
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:9%;">Cites</th>
            <th>Publication, Tier &amp; DOI</th>
            <th style="width:24%;">Authors</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($mostCited as $mc):
            $mct = jaf_resolve_tier($mc);
            $cnt = count((array)($mc['cited_by'] ?? []));
          ?>
          <tr>
            <td><strong><?= $cnt ?></strong></td>
            <td>
              <span class="badge <?= e(jaf_tier_badge_class($mct)) ?>"><?= e(jaf_tier_label($mct)) ?></span>
              <?php if (($mc['status'] ?? '') === 'retracted'): ?>
                <span class="badge badge-retracted">Retracted</span>
              <?php endif; ?>
              <div style="font-weight:600;margin-top:4px;"><a href="/article/<?= e($mc['slug']) ?>"><?= e($mc['title']) ?></a></div>
              <span class="mono" style="font-size:11.5px;color:var(--muted);">Vol. <?= (int)$mc['volume'] ?> (<?= (int)$mc['year'] ?>) · <a href="/doi/<?= e($mc['doi']) ?>"><?= e($mc['doi']) ?></a></span>
            </td>
            <td style="font-size:13px;">
              <?php foreach ($mc['authors'] ?? [] as $idx => $au): ?>
                <?= $idx > 0 ? ', ' : '' ?><?= jaf_author_link_html((string)($au['name'] ?? '')) ?>
              <?php endforeach; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>

    <section id="landmarks" class="panel">
      <span class="eyebrow">Editorial Board Designations</span>
      <h2 style="margin-top:0;">Landmark Papers (<?= count($landmarks) ?>)</h2>
      <?php foreach ($landmarks as $lp):
        $rec = jaf_find_by_doi((string)$lp['doi']);
        if (!$rec) continue;
        $lt = jaf_resolve_tier($rec);
      ?>
      <div class="article-item">
        <?php if (!empty($lp['standing_tier'])): ?>
          <span class="badge badge-full"><?= e((string)$lp['standing_tier']) ?></span>
        <?php endif; ?>
        <span class="badge <?= ($lp['category'] ?? '') === 'Retracted' ? 'badge-retracted' : '' ?>"><?= e($lp['category']) ?></span>
        <span class="badge <?= e(jaf_tier_badge_class($lt)) ?>"><?= e(jaf_tier_label($lt)) ?></span>
        <span class="badge"><?= count((array)($rec['cited_by'] ?? [])) ?> Citations</span>
        <div class="article-item-title"><a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a></div>
        <div class="article-item-meta">
          <?= e(jaf_format_authors($rec['authors'] ?? [])) ?> · Vol. <?= (int)$rec['volume'] ?> (<?= (int)$rec['year'] ?>) ·
          <span class="mono"><a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a></span>
        </div>
        <p style="font-size:14px;margin:4px 0 0;"><?= e($lp['impact']) ?></p>
      </div>
      <?php endforeach; ?>
    </section>

    <section id="editors" class="panel">
      <span class="eyebrow">Institutional Stewardship</span>
      <h2 style="margin-top:0;">Influential Editors-in-Chief (1978–2026)</h2>
      <?php foreach ($editors as $ed):
        $edScholar = jaf_scholar_for_author((string)($ed['name'] ?? ''));
      ?>
      <div class="article-item">
        <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;">
          <strong style="font-size:17px;">
            <?php if ($edScholar): ?>
              <a href="/scholar/<?= e($edScholar['slug']) ?>"><?= e($ed['name']) ?></a>
            <?php else: ?>
              <?= e($ed['name']) ?>
            <?php endif; ?>
          </strong>
          <span class="mono" style="color:var(--accent);font-weight:700;"><?= e($ed['tenure']) ?></span>
        </div>
        <div style="font-size:13px;color:var(--muted);margin-bottom:6px;"><?= e($ed['affiliation']) ?></div>
        <ul style="margin:0;padding-left:18px;font-size:14px;">
          <?php foreach ($ed['key_actions'] ?? [] as $ka): ?>
            <li style="margin-bottom:3px;"><?= e($ka) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </section>

    <section id="controversial" class="panel">
      <span class="eyebrow">Schisms, Backlogs &amp; Retractions</span>
      <h2 style="margin-top:0;">Controversial &amp; Retracted Publications</h2>
      <?php foreach ($controversial as $cp):
        $rec = jaf_find_by_doi((string)$cp['doi']);
        if (!$rec) continue;
      ?>
      <div class="article-item">
        <span class="badge <?= ($cp['category'] ?? '') === 'Retracted' ? 'badge-retracted' : '' ?>"><?= e($cp['category']) ?></span>
        <div class="article-item-title"><a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a></div>
        <div class="article-item-meta">Vol. <?= (int)$rec['volume'] ?> (<?= (int)$rec['year'] ?>) · <span class="mono"><a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a></span></div>
        <p style="font-size:14px;margin:4px 0 0;"><?= e($cp['impact']) ?></p>
      </div>
      <?php endforeach; ?>
    </section>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Reputation Index</span>
      <ul class="meta-list">
        <li><a href="#most-cited">Most Cited Papers (Top 25)</a></li>
        <li><a href="#landmarks">Board Standing Registry (<?= count($landmarks) ?>)</a></li>
        <li><a href="#editors">Influential Editors-in-Chief</a></li>
        <li><a href="#controversial">Controversial &amp; Retracted</a></li>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Standing Distribution</span>
      <ul class="meta-list" style="margin-bottom:10px;">
        <?php foreach ($standingCounts as $stName => $stCnt): ?>
          <li><strong><?= e($stName) ?>:</strong> <?= (int)$stCnt ?></li>
        <?php endforeach; ?>
      </ul>
      <a class="btn btn-primary" href="/canons">Curated Canons &amp; Reading Paths →</a>
      <a class="btn" href="/honors" style="margin-top:6px;">Honors &amp; Distinctions →</a>
      <a class="btn" href="/genealogy" style="margin-top:6px;">Academic Genealogy →</a>
      <a class="btn" href="/scholars" style="margin-top:6px;">Browse Scholars →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
