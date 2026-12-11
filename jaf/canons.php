<?php
// jaf/canons.php — Curated Scholarly Canons & The Great Bureaucratic Canon.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$canons = jaf_curated_canons();
$scholarly = $canons['scholarly_canons'] ?? [];
$bureau = $canons['bureaucratic_canon'] ?? [];
$bureauCols = $bureau['collections'] ?? [];
$mostCited = jaf_most_cited(12);

jaf_header('Curated Canons & The Great Bureaucratic Canon', 'canons');
?>
<span class="eyebrow">Discoverability &amp; Thematic Reading Paths</span>
<h1>Curated Canons of Applied Fredology</h1>
<p class="lead">Guided pathways across the 1,003-record JAF archive—pairing essential theoretical foundations and most-cited milestones with an unblinking taxonomy of five decades of bureaucratic craftsmanship.</p>

<div class="layout-2col">
  <div>
    <?php foreach ($scholarly as $c): ?>
    <section class="panel" id="<?= e($c['id']) ?>">
      <div style="display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap;">
        <span class="eyebrow" style="margin-bottom:0;">Curated Canon · <?= count($c['dois'] ?? []) ?> Selections</span>
      </div>
      <h2 style="margin-top:4px;"><?= e($c['title']) ?></h2>
      <p style="font-size:14.5px;color:var(--muted);margin:0 0 12px;"><?= e($c['description'] ?? '') ?></p>

      <ul style="margin:0 0 0 18px;padding:0;font-size:13.5px;">
        <?php foreach ($c['dois'] ?? [] as $doi):
          $rec = jaf_find_by_doi((string)$doi);
          if (!$rec) continue;
          $rt = jaf_resolve_tier($rec);
          $rc = count((array)($rec['cited_by'] ?? []));
        ?>
        <li style="margin-bottom:6px;">
          <span class="badge <?= e(jaf_tier_badge_class($rt)) ?>" style="font-size:10px;padding:1px 6px;"><?= e(jaf_tier_label($rt)) ?></span>
          <a href="/article/<?= e($rec['slug']) ?>"><strong><?= e($rec['title']) ?></strong></a>
          <span style="color:var(--muted);"> — <?= e(jaf_format_authors($rec['authors'] ?? [])) ?> (<?= (int)$rec['year'] ?>) · <?= $rc ?> citations</span>
          <span class="mono" style="font-size:11.5px;">[<a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a>]</span>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endforeach; ?>

    <section class="panel" id="most-cited-canon">
      <span class="eyebrow">Live Citation Ranking · Top <?= count($mostCited) ?></span>
      <h2 style="margin-top:4px;">Most Cited Papers in the JAF Graph</h2>
      <p style="font-size:14.5px;color:var(--muted);margin:0 0 12px;">Ranked dynamically across verified historical citation edges linking Volumes 1–49 without forward anachronisms.</p>
      <table class="data-table" style="margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:12%;">Citations</th>
            <th>Publication</th>
            <th style="width:14%;">Tier</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($mostCited as $mc):
            $rt = jaf_resolve_tier($mc);
          ?>
          <tr>
            <td><strong><?= count((array)($mc['cited_by'] ?? [])) ?></strong></td>
            <td>
              <a href="/article/<?= e($mc['slug']) ?>"><strong><?= e($mc['title']) ?></strong></a><br>
              <span style="font-size:12.5px;color:var(--muted);"><?= e(jaf_format_authors($mc['authors'] ?? [])) ?> · Vol. <?= (int)$mc['volume'] ?> (<?= (int)$mc['year'] ?>) · <a class="mono" href="/doi/<?= e($mc['doi']) ?>"><?= e($mc['doi']) ?></a></span>
            </td>
            <td><span class="badge <?= e(jaf_tier_badge_class($rt)) ?>" style="font-size:10.5px;"><?= e(jaf_tier_label($rt)) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>

    <section class="panel" id="bureaucratic-canon" style="border-top:3px solid var(--accent);">
      <span class="eyebrow">Front 5 · Procedural Heritage Collection</span>
      <h2 style="margin-top:4px;"><?= e($bureau['title'] ?? 'The Great Bureaucratic Canon') ?></h2>
      <p class="lead" style="font-size:16px;margin:0 0 16px;"><?= e($bureau['subtitle'] ?? '') ?></p>

      <?php foreach ($bureauCols as $bc): ?>
      <div class="article-item" id="<?= e($bc['id']) ?>">
        <h3 style="margin:0 0 5px;font-size:18px;"><?= e($bc['title'] ?? '') ?></h3>
        <p style="font-size:14px;color:var(--muted);margin:0 0 9px;"><?= e($bc['summary'] ?? '') ?></p>
        <ul style="margin:0 0 0 18px;padding:0;font-size:13.5px;">
          <?php foreach ($bc['dois'] ?? [] as $doi):
            $rec = jaf_find_by_doi((string)$doi);
            if (!$rec) continue;
            $rt = jaf_resolve_tier($rec);
          ?>
          <li style="margin-bottom:5px;">
            <span class="badge <?= e(jaf_tier_badge_class($rt)) ?>" style="font-size:10px;padding:1px 6px;"><?= e(jaf_tier_label($rt)) ?></span>
            <a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a>
            <span style="color:var(--muted);"> (<?= (int)$rec['year'] ?>)</span>
            <span class="mono" style="font-size:11.5px;">[<a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a>]</span>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </section>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Canon Jump Index</span>
      <ul class="meta-list">
        <?php foreach ($scholarly as $c): ?>
        <li><a href="#<?= e($c['id']) ?>"><?= e($c['title']) ?></a></li>
        <?php endforeach; ?>
        <li><a href="#most-cited-canon">Most Cited Papers (Live)</a></li>
        <li><a href="#bureaucratic-canon"><strong>The Great Bureaucratic Canon (6)</strong></a></li>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Related Compendia</span>
      <a class="btn" href="/special-editions">Special Editions (7) →</a>
      <a class="btn" href="/reference" style="margin-top:6px;">Reference Works &amp; Terms →</a>
      <a class="btn" href="/reputation" style="margin-top:6px;">Reputation &amp; Landmarks →</a>
      <a class="btn" href="/archive" style="margin-top:6px;">Full Archive (1,003) →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
