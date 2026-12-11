<?php
// jaf/corrections.php — Corrections, Retractions & Biennial Errata Supplements.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$corr = jaf_corrections();

jaf_header('Corrections, Retractions & Errata', 'corrections');
?>
<span class="eyebrow">Post-Publication Governance · Biennial Errata Supplements &amp; Retraction Registry</span>
<h1>Corrections, Retractions &amp; Errata Policy</h1>
<p class="lead">The <em>Journal of Applied Fredology</em> preserves the integrity of the scholarly record through formal corrigenda, biennial errata supplements published in even-numbered years, and—where procedural or empirical compliance fails—formal retraction orders.</p>

<div class="retraction-banner">
  <h3>Standing Historical Order: Retraction Order JAF-94-112</h3>
  <p style="margin:0 0 8px;font-size:14.5px;">On September 19, 1994 (<span class="mono">Vol. 17, No. 4, pp. 301–302</span>), the Editorial Board retracted Vol. 17, No. 2, pp. 44–78 as <em>Corroborated / Administratively Void</em>. <a href="/order-jaf-94-112">Inspect the complete Order JAF-94-112 dossier →</a></p>
</div>

<h2>Published Retraction Orders</h2>
<table class="data-table">
  <thead>
    <tr>
      <th style="width:16%;">Order ID</th>
      <th style="width:12%;">Date</th>
      <th style="width:24%;">Published Notice</th>
      <th style="width:48%;">Target &amp; Disposition</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($corr['orders'] ?? [] as $o): ?>
    <tr>
      <td><strong><a href="/order-jaf-94-112"><?= e($o['id']) ?></a></strong></td>
      <td><?= e($o['date']) ?></td>
      <td><a href="/article/<?= e($o['notice_slug']) ?>"><?= e($o['published_in']) ?></a><br><span class="mono" style="font-size:11.5px;"><?= e($o['doi']) ?></span></td>
      <td>
        <strong>Target:</strong> <a href="/article/<?= e($o['target_slug']) ?>"><?= e($o['target_title']) ?></a> (<?= e($o['target_citation']) ?>)<br>
        <strong>Disposition:</strong> <?= e($o['disposition']) ?> — <?= e($o['summary']) ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<p style="font-size:14px;color:var(--muted);">How these decisions shaped later practice is traced in <a href="/history#thread-retraction-to-replication-reform">From the 1994 Retraction to Replication Standards</a> and <a href="/history#thread-double-blind-to-2012-safeguards">Double-Blind Review and the 2012 Safeguards</a>.</p>

<h2>Selected Corrigenda &amp; Biennial Errata Supplements</h2>
<p style="font-size:14.5px;color:var(--muted);">Twenty-four Biennial Errata Supplements (Vol. 3, Suppl. 1980 through Vol. 49, Suppl. 2026) are indexed in the <a href="/archive">Volume Archive</a>. Representative entries are summarized below:</p>
<table class="data-table">
  <thead>
    <tr>
      <th style="width:16%;">Identifier</th>
      <th style="width:12%;">Date</th>
      <th style="width:24%;">Citation &amp; DOI</th>
      <th style="width:48%;">Scope of Correction</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($corr['corrigenda_and_errata'] ?? [] as $c): ?>
    <tr>
      <td><strong><?= e($c['id']) ?></strong><br><span style="font-size:12px;color:var(--muted);"><?= e($c['type']) ?></span></td>
      <td><?= e($c['date']) ?></td>
      <td><?= e($c['published_in']) ?><br><span class="mono" style="font-size:11.5px;"><a href="/doi/<?= e($c['doi']) ?>"><?= e($c['doi']) ?></a></span></td>
      <td><?= e($c['summary']) ?></td>
    </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php
jaf_footer();
