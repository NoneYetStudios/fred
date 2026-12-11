<?php
// jaf/special-editions.php — Retrospective Special Editions Index.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$editions = jaf_special_editions();

jaf_header('Special Editions & Retrospective Collections', 'special-editions');
?>
<span class="eyebrow">Curated Thematic Volumes · 1974–2026</span>
<h1>Retrospective Special Editions</h1>
<p class="lead">Thematic retrospective volumes assembled by guest senior scholars uniting foundational papers, conference proceedings, statutory audits, and later rejoinders around seven defining arcs of Applied Fredology.</p>

<div class="layout-2col">
  <div>
    <?php foreach ($editions as $ed): ?>
    <section class="panel" id="<?= e($ed['slug']) ?>">
      <div style="display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap;margin-bottom:4px;">
        <span class="eyebrow" style="margin-bottom:0;">Special Edition · <?= e($ed['years_covered'] ?? '') ?></span>
        <span class="badge badge-full"><?= count($ed['collected_papers'] ?? []) ?> Collected Papers</span>
      </div>
      <h2 style="margin-top:4px;"><a href="/special-edition/<?= e($ed['slug']) ?>"><?= e($ed['title']) ?></a></h2>
      <p style="font-size:15px;color:var(--muted);margin:0 0 10px;"><?= e($ed['subtitle'] ?? '') ?></p>

      <p style="font-size:14.5px;margin:0 0 10px;">
        <strong>Guest Editors:</strong>
        <?php foreach ($ed['guest_editors'] ?? [] as $idx => $ge): ?>
          <?= $idx > 0 ? ' · ' : '' ?><a href="/scholar/<?= e($ge['slug']) ?>"><?= e($ge['name']) ?></a>
        <?php endforeach; ?>
      </p>

      <p style="font-size:14.5px;margin:0 0 12px;"><?= e($ed['editorial_introduction'] ?? '') ?></p>

      <div class="panel-muted" style="margin-bottom:12px;font-size:13.5px;">
        <strong>Why This Collection Matters:</strong> <?= e($ed['why_it_matters'] ?? '') ?>
      </div>

      <div class="actions-row">
        <a class="btn btn-primary" href="/special-edition/<?= e($ed['slug']) ?>">Open Special Edition &amp; Collected Papers →</a>
      </div>
    </section>
    <?php endforeach; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Editions Directory (<?= count($editions) ?>)</span>
      <ul class="meta-list">
        <?php foreach ($editions as $ed): ?>
        <li>
          <a href="/special-edition/<?= e($ed['slug']) ?>"><strong><?= e($ed['title']) ?></strong></a><br>
          <span style="font-size:12px;color:var(--muted);"><?= e($ed['years_covered'] ?? '') ?> · <?= count($ed['collected_papers'] ?? []) ?> papers</span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Explore Further</span>
      <a class="btn" href="/canons">Curated &amp; Bureaucratic Canons →</a>
      <a class="btn" href="/reference" style="margin-top:6px;">Reference Works &amp; Terms →</a>
      <a class="btn" href="/reputation" style="margin-top:6px;">Scholarly Reputation →</a>
      <a class="btn" href="/debates" style="margin-top:6px;">Major Debates →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
