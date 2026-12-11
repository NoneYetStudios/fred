<?php
// jaf/discipline-history.php — Intellectual History of Fredology (1974–2026).

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$dh = jaf_discipline_history();
$allConfs = [];
foreach (jaf_conferences() as $cf) {
    $allConfs[$cf['id']] = $cf;
}
$allDebates = [];
foreach (jaf_debates() as $db) {
    $allDebates[$db['id']] = $db;
}

jaf_header('History of Applied Fredology (1974–2026)', 'discipline-history');
?>
<span class="eyebrow">Intellectual &amp; Methodological Chronology · 1974–2026</span>
<h1>History of Applied Fredology</h1>
<p class="lead">Whereas <a href="/history">Journal History</a> chronicles the editors and publication reforms of the <em>Journal of Applied Fredology</em>, this survey traces the intellectual evolution of Fredology itself: major eras, methodological revolutions, consensus statements, retractions and crises, and competing schools of thought.</p>

<div class="layout-2col">
  <div>
    <h2 id="eras">Major Eras (1974–2026)</h2>
    <?php foreach ($dh['eras'] ?? [] as $era): ?>
    <section class="panel" id="<?= e($era['id']) ?>">
      <span class="eyebrow"><?= e($era['span']) ?></span>
      <h3 style="margin-top:2px;font-size:21px;"><?= e($era['title']) ?></h3>
      <p style="font-size:15px;margin:8px 0 12px;"><?= e($era['summary']) ?></p>

      <?php if (!empty($era['key_developments'])): ?>
      <ul style="margin:0 0 12px 18px;padding:0;font-size:14px;">
        <?php foreach ($era['key_developments'] as $dev): ?>
          <li style="margin-bottom:4px;"><?= e($dev) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>

      <div style="font-size:13px;color:var(--muted);margin-bottom:6px;">
        <strong>Key Scholars:</strong>
        <?php foreach ($era['key_scholars'] ?? [] as $idx => $scSlug):
          $sc = jaf_find_scholar((string)$scSlug);
          if (!$sc) continue;
        ?>
          <?= $idx > 0 ? ' · ' : '' ?><a href="/scholar/<?= e($sc['slug']) ?>"><?= e($sc['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <div style="font-size:12.5px;color:var(--muted);margin-bottom:6px;">
        <strong>Anchor Literature:</strong>
        <?php foreach ($era['anchor_dois'] ?? [] as $idx => $doi): ?>
          <?= $idx > 0 ? ' · ' : '' ?><a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($era['fredwiki_links'])): ?>
      <div style="font-size:12.5px;border-top:1px solid var(--line);padding-top:6px;">
        <strong>Canonical Context (FredWiki):</strong>
        <?php foreach ($era['fredwiki_links'] as $idx => $fw): ?>
          <?= $idx > 0 ? ' · ' : '' ?><a href="https://wiki.everythingisnamedfred.com/<?= e($fw['slug']) ?>" target="_blank" rel="noopener"><?= e($fw['title']) ?> ↗</a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
    <?php endforeach; ?>

    <h2 id="revolutions">Methodological Revolutions</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:10%;">Year</th>
          <th style="width:30%;">Breakthrough</th>
          <th>Transformative Impact &amp; Authors</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($dh['methodological_revolutions'] ?? [] as $mr): ?>
        <tr>
          <td><strong><?= (int)$mr['year'] ?></strong></td>
          <td><strong><?= e($mr['title']) ?></strong></td>
          <td>
            <?= e($mr['summary']) ?><br>
            <span style="font-size:12.5px;color:var(--muted);">
              Protagonists:
              <?php foreach ($mr['protagonists'] ?? [] as $idx => $ps):
                $pobj = jaf_find_scholar((string)$ps);
                if (!$pobj) continue;
              ?>
                <?= $idx > 0 ? ', ' : '' ?><a href="/scholar/<?= e($pobj['slug']) ?>"><?= e($pobj['name']) ?></a>
              <?php endforeach; ?>
              · Record: <a class="mono" href="/doi/<?= e($mr['doi']) ?>"><?= e($mr['doi']) ?></a>
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2 id="consensus">Landmark Consensus Statements</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:10%;">Year</th>
          <th style="width:34%;">Statement &amp; Venue</th>
          <th>Binding Outcome</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($dh['consensus_statements'] ?? [] as $cs): ?>
        <tr>
          <td><strong><?= (int)$cs['year'] ?></strong></td>
          <td>
            <strong><?= e($cs['title']) ?></strong>
            <?php if (!empty($cs['venue_id']) && isset($allConfs[$cs['venue_id']])): ?>
              <br><a href="/conferences#<?= e($cs['venue_id']) ?>" style="font-size:12px;"><?= e($allConfs[$cs['venue_id']]['title']) ?> →</a>
            <?php endif; ?>
          </td>
          <td>
            <?= e($cs['summary']) ?><br>
            <a class="mono" style="font-size:12px;" href="/doi/<?= e($cs['doi']) ?>"><?= e($cs['doi']) ?></a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2 id="crises">Major Retractions &amp; Institutional Crises</h2>
    <?php foreach ($dh['retractions_and_crises'] ?? [] as $rc): ?>
    <div class="panel-muted" style="margin-bottom:14px;">
      <div style="display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap;">
        <strong><?= (int)$rc['year'] ?> — <?= e($rc['title']) ?></strong>
        <a class="mono" style="font-size:12px;" href="/doi/<?= e($rc['doi']) ?>"><?= e($rc['doi']) ?></a>
      </div>
      <p style="font-size:14px;margin:6px 0 8px;"><?= e($rc['summary']) ?></p>
      <?php if (!empty($rc['link'])): ?>
        <a style="font-size:13px;" href="<?= e($rc['link']) ?>">Inspect Full Dossier →</a>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <h2 id="schools">Competing Schools of Thought</h2>
    <?php foreach ($dh['schools_of_thought'] ?? [] as $st): ?>
    <div class="panel" style="margin-bottom:14px;">
      <h3 style="margin-top:0;color:var(--accent);"><?= e($st['name']) ?></h3>
      <p style="font-size:14.5px;margin:0 0 8px;"><?= e($st['tenet']) ?></p>
      <div style="font-size:13px;color:var(--muted);margin-bottom:6px;">
        <strong>Principal Exponents:</strong>
        <?php foreach ($st['scholars'] ?? [] as $idx => $ss):
          $sobj = jaf_find_scholar((string)$ss);
          if (!$sobj) continue;
        ?>
          <?= $idx > 0 ? ' · ' : '' ?><a href="/scholar/<?= e($sobj['slug']) ?>"><?= e($sobj['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <div style="font-size:12.5px;color:var(--muted);">
        <strong>Core Literature:</strong>
        <?php foreach ($st['anchor_dois'] ?? [] as $idx => $doi): ?>
          <?= $idx > 0 ? ' · ' : '' ?><a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
        <?php endforeach; ?>
        <?php if (!empty($st['debate_id']) && isset($allDebates[$st['debate_id']])): ?>
          · <a href="/debates#<?= e($st['debate_id']) ?>">Debate Dossier →</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Section Navigation</span>
      <ul class="meta-list">
        <li><a href="#eras">Five Intellectual Eras (1974–2026)</a></li>
        <li><a href="#revolutions">Six Methodological Revolutions</a></li>
        <li><a href="#consensus">Consensus Statements</a></li>
        <li><a href="#crises">Retractions &amp; Institutional Crises</a></li>
        <li><a href="#schools">Eight Schools of Thought</a></li>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Cross-Ecosystem Links</span>
      <p style="font-size:13.5px;margin:0 0 10px;">Every era and consensus statement here points directly to full archival texts in JAF and canonical factual articles on FredWiki.</p>
      <a class="btn" href="/scholars">Scholars Directory →</a>
      <a class="btn" href="/conferences" style="margin-top:6px;">Conferences (1978–2026) →</a>
      <a class="btn" href="/reputation" style="margin-top:6px;">Scholarly Reputation →</a>
      <a class="btn" href="/history" style="margin-top:6px;">Journal Succession →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
