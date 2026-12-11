<?php
// jaf/institutions.php — Directory of Canonical Organizations & Research Bodies.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$institutions = jaf_institutions();

jaf_header('Institutions & Research Bodies', 'institutions');
?>
<span class="eyebrow">Institutional Architecture · Canonical Organizations</span>
<h1>Institutions of Applied Fredology</h1>
<p class="lead">Profiles of the academic departments, research centers, treaty commissions, archival depositories, extraterritorial enclaves, and regulatory councils appearing across the forty-nine volumes of the <em>Journal of Applied Fredology</em>.</p>

<div class="layout-2col">
  <div>
    <?php foreach ($institutions as $inst): ?>
    <article class="panel" style="margin-bottom:18px;">
      <div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap;margin-bottom:4px;">
        <span class="eyebrow" style="margin-bottom:0;"><?= e($inst['founded']) ?></span>
        <span style="font-size:12.5px;color:var(--muted);"><?= e($inst['location']) ?></span>
      </div>
      <h2 style="margin:4px 0 6px;border-bottom:none;padding-bottom:0;">
        <a href="/institution/<?= e($inst['slug']) ?>"><?= e($inst['name']) ?></a>
        <?php if (!empty($inst['fredwiki_slug'])): ?>
          <a href="https://wiki.everythingisnamedfred.com/<?= e($inst['fredwiki_slug']) ?>" target="_blank" rel="noopener" style="font-family:var(--sans);font-size:12px;font-weight:600;margin-left:6px;">[FredWiki ↗]</a>
        <?php endif; ?>
      </h2>
      <p style="font-size:14px;color:var(--muted);margin:0 0 8px;"><strong>Mandate:</strong> <?= e($inst['purpose']) ?></p>
      <p style="font-size:14.5px;margin:0 0 12px;"><?= e($inst['founding_history']) ?></p>
      <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;">
        <span class="badge"><?= count($inst['major_scholars'] ?? []) ?> Key Scholars</span>
        <span class="badge badge-tier-1"><?= count($inst['landmark_dois'] ?? []) ?> Landmark Papers</span>
        <span class="badge"><?= count($inst['conference_ids'] ?? []) ?> Conferences</span>
      </div>
      <div class="actions-row">
        <a class="btn btn-primary" href="/institution/<?= e($inst['slug']) ?>">Open Institutional Dossier →</a>
        <?php if (!empty($inst['debate_ids'])): ?>
          <a class="btn" href="/debate/<?= e($inst['debate_ids'][0]) ?>">Connected Debate</a>
        <?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Institutional Network</span>
      <ul class="meta-list">
        <?php foreach ($institutions as $inst): ?>
        <li>
          <a href="/institution/<?= e($inst['slug']) ?>"><strong><?= e($inst['name']) ?></strong></a><br>
          <span style="font-size:12px;color:var(--muted);"><?= e($inst['location']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Cross-Navigation</span>
      <a class="btn" href="/scholars">Scholars Directory →</a>
      <a class="btn" href="/genealogy" style="margin-top:6px;">Academic Genealogy →</a>
      <a class="btn" href="/honors" style="margin-top:6px;">Honors &amp; Distinctions →</a>
      <a class="btn" href="/history" style="margin-top:6px;">Journal Governance →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
