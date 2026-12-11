<?php
// jaf/institution.php — Individual Institutional Profile & Chronological Record.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$inst = jaf_find_institution($slug);

if (!$inst) {
    http_response_code(404);
    jaf_header('Institution Not Found', 'institutions');
    echo '<div class="panel"><h1>Institution Not Found</h1><p>No institutional dossier matching <span class="mono">' . e($slug) . '</span> was found.</p><p><a class="btn" href="/institutions">Browse Institutions</a></p></div>';
    jaf_footer();
    exit;
}

$confsById = [];
foreach (jaf_conferences() as $cf) {
    $confsById[$cf['id']] = $cf;
}
$debsById = [];
foreach (jaf_debates() as $db) {
    $debsById[$db['id']] = $db;
}

jaf_header((string)$inst['name'], 'institutions');
?>
<span class="eyebrow">Institutional Profile · <?= e($inst['founded']) ?></span>
<h1><?= e($inst['name']) ?></h1>
<p class="lead"><?= e($inst['purpose']) ?></p>

<div class="layout-article">
  <div>
    <div class="panel">
      <span class="eyebrow">Founding &amp; Constitutional History</span>
      <p style="font-size:15.5px;margin:0 0 12px;"><?= e($inst['founding_history']) ?></p>
      <?php if (!empty($inst['controversies'])): ?>
      <div class="panel-muted" style="margin-bottom:0;">
        <strong>Institutional Controversies &amp; Tensions:</strong> <?= e($inst['controversies']) ?>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!empty($inst['leadership_changes'])): ?>
    <div class="panel">
      <span class="eyebrow">Institutional Memory</span>
      <h2 style="margin-top:0;">Leadership Succession &amp; Administrative Stewardship</h2>
      <table class="data-table" style="margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:16%;">Period</th>
            <th style="width:28%;">Stewardship</th>
            <th>Administrative Record</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($inst['leadership_changes'] as $lc): ?>
          <tr>
            <td class="mono" style="font-size:12.5px;"><strong><?= e($lc['period'] ?? '') ?></strong></td>
            <td><strong><?= e($lc['leader'] ?? '') ?></strong><br><span style="font-size:12.5px;color:var(--muted);"><?= e($lc['role'] ?? '') ?></span></td>
            <td style="font-size:13.5px;"><?= e($lc['note'] ?? '') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($inst['internal_reforms']) || !empty($inst['procedural_disputes']) || !empty($inst['major_accomplishments'])): ?>
    <div class="panel">
      <span class="eyebrow">Governance &amp; Precedent</span>
      <h2 style="margin-top:0;">Reforms, Procedural Disputes &amp; Accomplishments</h2>
      <?php if (!empty($inst['internal_reforms'])): ?>
      <h3 style="margin-top:4px;">Internal Reforms</h3>
      <ul style="margin:5px 0 12px 18px;padding:0;font-size:14.5px;">
        <?php foreach ($inst['internal_reforms'] as $ir): ?>
          <li style="margin-bottom:4px;"><?= e($ir) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if (!empty($inst['procedural_disputes'])): ?>
      <h3 style="margin-top:4px;">Procedural Disputes</h3>
      <ul style="margin:5px 0 12px 18px;padding:0;font-size:14.5px;">
        <?php foreach ($inst['procedural_disputes'] as $pd): ?>
          <li style="margin-bottom:4px;"><?= e($pd) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if (!empty($inst['major_accomplishments'])): ?>
      <h3 style="margin-top:4px;">Major Accomplishments</h3>
      <ul style="margin:5px 0 0 18px;padding:0;font-size:14.5px;">
        <?php foreach ($inst['major_accomplishments'] as $ma): ?>
          <li style="margin-bottom:4px;"><?= e($ma) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($inst['milestones'])): ?>
    <div class="panel">
      <span class="eyebrow">Historical Chronology</span>
      <h2 style="margin-top:0;">Institutional Milestones</h2>
      <table class="data-table" style="margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:12%;">Year</th>
            <th>Milestone</th>
            <th style="width:26%;">JAF Record</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($inst['milestones'] as $ms): ?>
          <tr>
            <td><strong><?= (int)$ms['year'] ?></strong></td>
            <td><?= e($ms['event']) ?></td>
            <td><a class="mono" style="font-size:12px;" href="/doi/<?= e($ms['doi']) ?>"><?= e($ms['doi']) ?></a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($inst['landmark_dois'])): ?>
    <div class="panel">
      <span class="eyebrow">Authoritative Scholarship</span>
      <h2 style="margin-top:0;">Landmark Publications</h2>
      <?php foreach ($inst['landmark_dois'] as $ldoi):
        $rec = jaf_find_by_doi((string)$ldoi);
        if (!$rec) continue;
        $rt = jaf_resolve_tier($rec);
      ?>
      <div class="article-item">
        <span class="badge <?= e(jaf_tier_badge_class($rt)) ?>"><?= e(jaf_tier_label($rt)) ?></span>
        <span class="badge"><?= count((array)($rec['cited_by'] ?? [])) ?> Citations</span>
        <div class="article-item-title"><a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a></div>
        <div class="article-item-meta">
          <?= e(jaf_format_authors($rec['authors'] ?? [])) ?> · Vol. <?= (int)$rec['volume'] ?> (<?= (int)$rec['year'] ?>) ·
          <span class="mono"><a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a></span>
        </div>
        <p class="article-item-abstract" style="margin-bottom:0;"><?= e($rec['abstract']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Institutional Facts</span>
      <ul class="meta-list">
        <li><span class="meta-label">Location</span><?= e($inst['location']) ?></li>
        <li><span class="meta-label">Established</span><?= e($inst['founded']) ?></li>
        <?php if (!empty($inst['fredwiki_slug'])): ?>
        <li><span class="meta-label">Canonical Entry</span><a href="https://wiki.everythingisnamedfred.com/<?= e($inst['fredwiki_slug']) ?>" target="_blank" rel="noopener">FredWiki: <?= e(str_replace('_', ' ', $inst['fredwiki_slug'])) ?> ↗</a></li>
        <?php endif; ?>
      </ul>
    </div>

    <?php if (!empty($inst['major_scholars'])): ?>
    <div class="panel">
      <span class="eyebrow">Affiliated Leaders &amp; Fellows</span>
      <h3 style="margin-top:0;">Major Scholars</h3>
      <ul class="meta-list">
        <?php foreach ($inst['major_scholars'] as $scSlug):
          $sc = jaf_find_scholar((string)$scSlug);
          if (!$sc) continue;
        ?>
        <li>
          <a href="/scholar/<?= e($sc['slug']) ?>"><strong><?= e($sc['name']) ?></strong></a><br>
          <span style="font-size:12.5px;color:var(--muted);"><?= e($sc['era_active']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($inst['conference_ids']) || !empty($inst['debate_ids'])): ?>
    <div class="panel-muted">
      <span class="eyebrow">Assemblies &amp; Debates</span>
      <ul class="meta-list">
        <?php foreach ($inst['conference_ids'] ?? [] as $cid):
          if (!isset($confsById[$cid])) continue;
          $cf = $confsById[$cid];
        ?>
        <li><a href="/conferences#<?= e($cf['id']) ?>"><?= (int)$cf['year'] ?> — <?= e($cf['title']) ?> →</a></li>
        <?php endforeach; ?>
        <?php foreach ($inst['debate_ids'] ?? [] as $did):
          if (!isset($debsById[$did])) continue;
          $db = $debsById[$did];
        ?>
        <li><a href="/debate/<?= e($db['id']) ?>"><?= e($db['title']) ?> →</a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </aside>
</div>
<?php
jaf_footer();
