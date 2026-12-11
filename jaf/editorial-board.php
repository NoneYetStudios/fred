<?php
// jaf/editorial-board.php — Editorial Board and Institutional Governance.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$board = jaf_editorial_board();
$eic = $board['editor_in_chief'] ?? [];
$me = $board['managing_editor'] ?? [];

jaf_header('Editorial Board', 'board');
?>
<span class="eyebrow">Institutional Governance · Circular 12-B &amp; Fred Research Council Charter</span>
<h1>Editorial Board</h1>
<p class="lead"><?= e($board['governance_note'] ?? '') ?></p>

<div class="layout-2col">
  <div>
    <h2>Executive Editorial Leadership</h2>
    <div class="panel">
      <div style="margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--line);">
        <span class="eyebrow"><?= e($eic['role'] ?? 'Editor-in-Chief') ?></span>
        <h3 style="margin:0 0 4px;font-size:22px;"><?= e($eic['name'] ?? '') ?></h3>
        <div style="font-size:14px;color:var(--muted);"><?= e($eic['affiliation'] ?? '') ?> · Appointed <?= (int)($eic['appointed'] ?? 2021) ?></div>
        <div style="font-size:14px;margin-top:4px;"><strong>Editorial Portfolio:</strong> <?= e($eic['specialty'] ?? '') ?></div>
      </div>
      <div>
        <span class="eyebrow"><?= e($me['role'] ?? 'Managing Editor') ?></span>
        <h3 style="margin:0 0 4px;font-size:22px;"><?= e($me['name'] ?? '') ?></h3>
        <div style="font-size:14px;color:var(--muted);"><?= e($me['affiliation'] ?? '') ?> · Appointed <?= (int)($me['appointed'] ?? 2019) ?></div>
        <div style="font-size:14px;margin-top:4px;"><strong>Editorial Portfolio:</strong> <?= e($me['specialty'] ?? '') ?></div>
      </div>
    </div>

    <h2>Board of Senior Editors (12 Members)</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:26%;">Senior Editor</th>
          <th style="width:32%;">Affiliation</th>
          <th style="width:26%;">Subject Area</th>
          <th style="width:16%;">Appointed By</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($board['senior_editors'] ?? [] as $ed): ?>
        <tr>
          <td><strong><?= e($ed['name']) ?></strong></td>
          <td><?= e($ed['affiliation']) ?></td>
          <td><?= e($ed['area']) ?></td>
          <td><?= e($ed['appointed_by']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2>Associate Editors</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:28%;">Associate Editor</th>
          <th style="width:36%;">Affiliation</th>
          <th style="width:36%;">Subject Area</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($board['associate_editors'] ?? [] as $ed): ?>
        <tr>
          <td><strong><?= e($ed['name']) ?></strong></td>
          <td><?= e($ed['affiliation']) ?></td>
          <td><?= e($ed['area']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Emeriti &amp; Historical Officers</span>
      <ul class="meta-list">
        <?php foreach ($board['emeriti'] ?? [] as $em): ?>
        <li>
          <strong><?= e($em['name']) ?></strong><br>
          <span style="font-size:13px;color:var(--muted);"><?= e($em['role']) ?><br><?= e($em['affiliation']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Editorial Office</span>
      <p style="font-size:14px;margin:0 0 8px;"><strong>The Fred Institute Press</strong><br>Central Chancery, Coordinate (0, 0)<br>Fred Proper, Metropolitan Fred</p>
      <p style="font-size:13px;color:var(--muted);margin:0;">All formal appeals and enclave correspondence must conform to Circular 12-B dispatch tolerances (120 gsm buff envelopes or UTF-8 headers without trailing whitespace).</p>
    </div>
  </aside>
</div>
<?php
jaf_footer();
