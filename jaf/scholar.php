<?php
// jaf/scholar.php — Detailed Scholar Profile, Timeline, Collaborations & Complete Bibliography.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$scholar = jaf_find_scholar($slug);

if (!$scholar) {
    http_response_code(404);
    jaf_header('Scholar Not Found', 'scholars');
    echo '<div class="panel"><h1>Scholar Profile Not Found</h1><p>No scholar dossier matching <span class="mono">' . e($slug) . '</span> was located in the Journal of Applied Fredology registry.</p><p><a class="btn" href="/scholars">Browse All Scholars</a></p></div>';
    jaf_footer();
    exit;
}

$metrics = jaf_scholar_metrics($scholar);
$tierFilter = (int)($_GET['tier'] ?? 0);
$pubs = $metrics['publications'];
if ($tierFilter >= 1 && $tierFilter <= 3) {
    $pubs = array_values(array_filter($pubs, static fn($r) => jaf_resolve_tier($r) === $tierFilter));
}

$allConfs = [];
foreach (jaf_conferences() as $cf) {
    $allConfs[$cf['id']] = $cf;
}
$allDebates = [];
foreach (jaf_debates() as $db) {
    $allDebates[$db['id']] = $db;
}

$maxDecCount = max(1, max($metrics['by_decade']));

jaf_header((string)$scholar['name'], 'scholars');
?>
<span class="eyebrow">Scholar Dossier · <?= e($scholar['era_active']) ?></span>
<h1><?= e($scholar['name']) ?></h1>
<p class="lead" style="margin-bottom:14px;"><?= e($scholar['primary_affiliation']) ?></p>

<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:22px;">
  <?php foreach ($scholar['roles'] ?? [] as $rl): ?>
    <span class="badge"><?= e($rl) ?></span>
  <?php endforeach; ?>
  <?php if (!empty($scholar['school_of_thought'])): ?>
    <span class="badge badge-full"><?= e($scholar['school_of_thought']) ?></span>
  <?php endif; ?>
</div>

<div class="layout-article">
  <div>
    <div class="panel">
      <span class="eyebrow">Intellectual Biography</span>
      <p style="font-size:16px;margin:0 0 14px;"><?= e($scholar['biography']) ?></p>

      <?php if (!empty($scholar['affiliations_history'])): ?>
      <h3 style="margin-top:8px;">Institutional Appointments &amp; Chronology</h3>
      <ul style="margin:6px 0 12px 18px;padding:0;font-size:14.5px;">
        <?php foreach ($scholar['affiliations_history'] as $ah): ?>
          <li style="margin-bottom:5px;"><?= e($ah) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>

      <?php if (!empty($scholar['archival_status_note']) || ((int)$metrics['total_papers'] === 0)): ?>
      <div class="panel-muted" style="border-left:3px solid var(--accent);margin-top:10px;margin-bottom:12px;">
        <span class="eyebrow">Custodial Record Status · Unpublished Primary Dossiers</span>
        <p style="margin:0;font-size:14px;"><?= e((string)($scholar['archival_status_note'] ?? 'Zero published JAF articles appear under this author profile because submitted manuscripts remain quarantined inside Fred Monograph Archives custody pending verification.')) ?></p>
      </div>
      <?php endif; ?>

      <?php if (!empty($scholar['reputation_trajectory']) || !empty($scholar['legacy_summary'])): ?>
      <div class="panel-muted" style="margin-top:10px;margin-bottom:<?= !empty($scholar['career_phases']) ? '12px' : '0' ?>;">
        <?php if (!empty($scholar['reputation_trajectory'])): ?>
          <div style="font-size:14px;margin-bottom:<?= !empty($scholar['legacy_summary']) ? '6px' : '0' ?>;"><strong>Scholarly Reputation Trajectory:</strong> <?= e($scholar['reputation_trajectory']) ?></div>
        <?php endif; ?>
        <?php if (!empty($scholar['legacy_summary'])): ?>
          <div style="font-size:14px;"><strong>Institutional Legacy:</strong> <?= e($scholar['legacy_summary']) ?></div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($scholar['career_phases'])): ?>
      <h3 style="margin-top:8px;">Career Trajectory by Period</h3>
      <table class="data-table" style="margin-top:6px;margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:18%;">Period</th>
            <th style="width:30%;">Phase</th>
            <th>Primary Contribution</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($scholar['career_phases'] as $cp): ?>
          <tr>
            <td class="mono" style="font-size:12.5px;"><strong><?= e($cp['period'] ?? '') ?></strong></td>
            <td><strong><?= e($cp['title'] ?? '') ?></strong></td>
            <td style="font-size:13.5px;"><?= e($cp['focus'] ?? '') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <?php if (!empty($scholar['editorial_service'])): ?>
    <div class="panel">
      <span class="eyebrow">Journal Governance</span>
      <h2 style="margin-top:0;">Editorial Service History</h2>
      <?php foreach ($scholar['editorial_service'] as $es): ?>
        <div style="margin-bottom:10px;">
          <strong><?= e($es['role']) ?></strong> <span class="mono" style="color:var(--muted);">(<?= e($es['tenure']) ?>)</span><br>
          <span style="font-size:14.5px;"><?= e($es['highlights']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="panel">
      <span class="eyebrow">Longitudinal Output (1978–2026)</span>
      <h2 style="margin-top:0;">Publication Timeline by Decade</h2>
      <div style="display:grid;grid-template-columns:repeat(6,1fr);gap:10px;align-items:end;margin:14px 0 6px;">
        <?php foreach ($metrics['by_decade'] as $dec => $cnt):
          $pct = (int)round(($cnt / $maxDecCount) * 100);
        ?>
        <div style="text-align:center;">
          <div style="font-size:12px;font-weight:700;color:var(--ink);margin-bottom:4px;"><?= (int)$cnt ?></div>
          <div style="height:68px;display:flex;align-items:flex-end;justify-content:center;background:var(--surface-alt);border:1px solid var(--line);padding:4px;">
            <div style="width:72%;height:<?= max($cnt > 0 ? 8 : 0, $pct) ?>%;background:var(--accent);"></div>
          </div>
          <div class="mono" style="font-size:11.5px;margin-top:4px;color:var(--muted);"><?= e($dec) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!empty($scholar['landmark_dois'])): ?>
    <div class="panel">
      <span class="eyebrow">Canonical Contributions</span>
      <h2 style="margin-top:0;">Landmark Papers</h2>
      <?php foreach ($scholar['landmark_dois'] as $ldoi):
        $lrec = jaf_find_by_doi((string)$ldoi);
        if (!$lrec) continue;
        $lt = jaf_resolve_tier($lrec);
        $lc = count((array)($lrec['cited_by'] ?? []));
      ?>
      <div class="article-item">
        <span class="badge <?= e(jaf_tier_badge_class($lt)) ?>"><?= e(jaf_tier_label($lt)) ?></span>
        <span class="badge"><?= $lc ?> Citations</span>
        <div class="article-item-title"><a href="/article/<?= e($lrec['slug']) ?>"><?= e($lrec['title']) ?></a></div>
        <div class="article-item-meta">
          Vol. <?= (int)$lrec['volume'] ?> (<?= (int)$lrec['year'] ?>), pp. <?= e($lrec['pages']) ?> ·
          <span class="mono"><a href="/doi/<?= e($lrec['doi']) ?>"><?= e($lrec['doi']) ?></a></span>
        </div>
        <p class="article-item-abstract" style="margin-bottom:0;"><?= e($lrec['abstract']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="panel">
      <span class="eyebrow">Complete Bibliography</span>
      <h2 style="margin-top:0;">JAF Publications (<?= count($pubs) ?>)</h2>
      <div class="actions-row" style="margin-bottom:14px;">
        <a class="btn <?= $tierFilter === 0 ? 'btn-primary' : '' ?>" href="/scholar/<?= e($scholar['slug']) ?>">All (<?= (int)$metrics['total_papers'] ?>)</a>
        <a class="btn <?= $tierFilter === 1 ? 'btn-primary' : '' ?>" href="/scholar/<?= e($scholar['slug']) ?>?tier=1">Full Papers (<?= (int)($metrics['tier_counts'][1] ?? 0) ?>)</a>
        <a class="btn <?= $tierFilter === 2 ? 'btn-primary' : '' ?>" href="/scholar/<?= e($scholar['slug']) ?>?tier=2">Extended Abstracts (<?= (int)($metrics['tier_counts'][2] ?? 0) ?>)</a>
        <a class="btn <?= $tierFilter === 3 ? 'btn-primary' : '' ?>" href="/scholar/<?= e($scholar['slug']) ?>?tier=3">Archival Records (<?= (int)($metrics['tier_counts'][3] ?? 0) ?>)</a>
      </div>

      <?php foreach ($pubs as $r):
        $rt = jaf_resolve_tier($r);
        $rcites = count((array)($r['cited_by'] ?? []));
      ?>
      <div class="article-item">
        <span class="badge <?= e(jaf_tier_badge_class($rt)) ?>"><?= e(jaf_tier_label($rt)) ?></span>
        <?php if (!empty($r['scholarly_standing'])): ?>
          <span class="badge"><?= e((string)$r['scholarly_standing']) ?></span>
        <?php endif; ?>
        <?php if ($rcites > 0): ?>
          <span class="badge"><?= $rcites ?> Citations</span>
        <?php endif; ?>
        <div class="article-item-title" style="font-size:18.5px;"><a href="/article/<?= e($r['slug']) ?>"><?= e($r['title']) ?></a></div>
        <div class="article-item-meta">
          <?= e(jaf_format_authors($r['authors'] ?? [])) ?> ·
          <a href="/issue/<?= (int)$r['volume'] ?>/<?= e($r['issue']) ?>">Vol. <?= (int)$r['volume'] ?>, <?= $r['issue'] === 'S' ? 'Suppl.' : 'No. ' . e($r['issue']) ?></a> (<?= (int)$r['year'] ?>), pp. <?= e($r['pages']) ?> ·
          <span class="mono"><a href="/doi/<?= e($r['doi']) ?>"><?= e($r['doi']) ?></a></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Bibliometric Summary</span>
      <ul class="meta-list">
        <li><span class="meta-label">Total JAF Papers</span><?= (int)$metrics['total_papers'] ?></li>
        <li><span class="meta-label">Tier Breakdown</span><?= (int)($metrics['tier_counts'][1] ?? 0) ?> Full · <?= (int)($metrics['tier_counts'][2] ?? 0) ?> Ext. Abstract · <?= (int)($metrics['tier_counts'][3] ?? 0) ?> Archival</li>
        <li><span class="meta-label">Total Incoming Citations</span><?= (int)$metrics['total_citations'] ?></li>
        <?php if (!empty($scholar['aliases']) && count($scholar['aliases']) > 1): ?>
        <li><span class="meta-label">Catalog Bylines</span><?= e(implode('; ', $scholar['aliases'])) ?></li>
        <?php endif; ?>
        <?php if (!empty($scholar['fredwiki_slug'])): ?>
        <li><span class="meta-label">Canonical Biography</span><a href="https://wiki.everythingisnamedfred.com/<?= e($scholar['fredwiki_slug']) ?>" target="_blank" rel="noopener">FredWiki Entry ↗</a></li>
        <?php endif; ?>
      </ul>
    </div>

    <?php if (!empty($scholar['collaborators'])): ?>
    <div class="panel">
      <span class="eyebrow">Co-Authorship &amp; Alliances</span>
      <h3 style="margin-top:0;">Key Collaborators</h3>
      <ul class="meta-list">
        <?php foreach ($scholar['collaborators'] as $col):
          $cs = jaf_find_scholar((string)$col['slug']);
          if (!$cs) continue;
        ?>
        <li>
          <a href="/scholar/<?= e($cs['slug']) ?>"><strong><?= e($cs['name']) ?></strong></a><br>
          <span style="font-size:13px;color:var(--muted);"><?= e($col['note']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($scholar['rivalries'])): ?>
    <div class="panel">
      <span class="eyebrow">Methodological Contestation</span>
      <h3 style="margin-top:0;">Scholarly Rivalries</h3>
      <ul class="meta-list">
        <?php foreach ($scholar['rivalries'] as $riv):
          $rs = jaf_find_scholar((string)$riv['slug']);
          if (!$rs) continue;
        ?>
        <li>
          <a href="/scholar/<?= e($rs['slug']) ?>"><strong><?= e($rs['name']) ?></strong></a><br>
          <span style="font-size:13px;color:var(--muted);"><?= e($riv['note']) ?></span>
          <?php if (!empty($riv['debate_id']) && isset($allDebates[$riv['debate_id']])): ?>
            <br><a href="/debates#<?= e($riv['debate_id']) ?>" style="font-size:12.5px;">Debate: <?= e($allDebates[$riv['debate_id']]['title']) ?> →</a>
          <?php endif; ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php
    $scholarLineages = jaf_scholar_lineages((string)$scholar['slug']);
    $scholarHonors = jaf_scholar_honors((string)$scholar['slug']);
    ?>
    <?php if (!empty($scholarHonors)): ?>
    <div class="panel">
      <span class="eyebrow">Recognitions</span>
      <h3 style="margin-top:0;">Honors &amp; Distinctions</h3>
      <ul class="meta-list">
        <?php foreach ($scholarHonors as $sh): ?>
        <li>
          <a href="/honors#<?= e($sh['honor_id']) ?>"><strong><?= e($sh['honor_name']) ?></strong></a> (<?= (int)$sh['year'] ?>)<br>
          <span style="font-size:12.5px;color:var(--muted);"><?= e($sh['citation']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($scholarLineages)): ?>
    <div class="panel-muted">
      <span class="eyebrow">Academic Genealogy</span>
      <h3 style="margin-top:0;">Intellectual Lineages</h3>
      <ul class="meta-list">
        <?php foreach ($scholarLineages as $sl): ?>
        <li><a href="/genealogy#<?= e($sl['id']) ?>"><?= e($sl['name']) ?> →</a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($scholar['conference_ids']) || !empty($scholar['debate_ids'])): ?>
    <div class="panel-muted">
      <span class="eyebrow">Conferences &amp; Feuds</span>
      <ul class="meta-list">
        <?php foreach ($scholar['conference_ids'] ?? [] as $cid):
          if (!isset($allConfs[$cid])) continue;
          $cf = $allConfs[$cid];
        ?>
        <li><a href="/conferences#<?= e($cf['id']) ?>"><?= (int)$cf['year'] ?> — <?= e($cf['title']) ?> →</a></li>
        <?php endforeach; ?>
        <?php foreach ($scholar['debate_ids'] ?? [] as $did):
          if (!isset($allDebates[$did])) continue;
          $db = $allDebates[$did];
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
