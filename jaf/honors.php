<?php
// jaf/honors.php — Academic Honors, Medals & Distinctions in Applied Fredology.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$honors = jaf_honors();

jaf_header('Academic Honors & Distinctions', 'honors');
?>
<span class="eyebrow">Institutional Recognition · 1985–2026</span>
<h1>Academic Honors &amp; Distinctions</h1>
<p class="lead">Across nearly five decades, the Fredological community has conferred a restrained set of prestigious medals and permanent citations recognizing foundational theoretical synthesis, empirical rigor, institutional stewardship, and lifetime scholarship.</p>

<div class="layout-2col">
  <div>
    <?php foreach ($honors as $h):
      $confInst = jaf_find_institution((string)($h['conferring_body'] ?? ''));
    ?>
    <section class="panel" id="<?= e($h['id']) ?>">
      <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:10px;margin-bottom:4px;">
        <span class="eyebrow" style="margin-bottom:0;">Established <?= (int)$h['established'] ?></span>
        <?php if ($confInst): ?>
          <span style="font-size:12.5px;color:var(--muted);">Conferred by <a href="/institution/<?= e($confInst['slug']) ?>"><?= e($confInst['name']) ?></a></span>
        <?php endif; ?>
      </div>
      <h2 style="margin-top:4px;"><?= e($h['name']) ?></h2>
      <p style="font-size:14.5px;margin:0 0 14px;"><?= e($h['criteria']) ?></p>

      <table class="data-table" style="margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:10%;">Year</th>
            <th style="width:26%;">Recipient &amp; Work</th>
            <th>Citation</th>
          </tr>
        </thead>
        <tbody>
          <?php
            $recipients = $h['recipients'] ?? [];
            usort($recipients, static fn($a, $b) => (int)($b['year'] ?? 0) <=> (int)($a['year'] ?? 0));
            foreach ($recipients as $rc):
            $sc = jaf_find_scholar((string)($rc['scholar_slug'] ?? ''));
            $art = !empty($rc['doi']) ? jaf_find_by_doi((string)$rc['doi']) : null;
          ?>
          <tr>
            <td><strong><?= (int)$rc['year'] ?></strong></td>
            <td>
              <?php if ($sc): ?>
                <a href="/scholar/<?= e($sc['slug']) ?>"><strong><?= e($sc['name']) ?></strong></a>
              <?php endif; ?>
              <?php if ($art): ?>
                <div style="font-size:12.5px;margin-top:3px;"><a href="/article/<?= e($art['slug']) ?>"><?= e($art['title']) ?></a></div>
              <?php endif; ?>
              <?php if (!empty($rc['doi'])): ?>
                <div class="mono" style="font-size:11.5px;color:var(--muted);"><a href="/doi/<?= e($rc['doi']) ?>"><?= e($rc['doi']) ?></a></div>
              <?php endif; ?>
            </td>
            <td style="font-size:14px;"><?= e($rc['citation_text']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
    <?php endforeach; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Honors Index</span>
      <ul class="meta-list">
        <?php foreach ($honors as $h): ?>
        <li>
          <a href="#<?= e($h['id']) ?>"><strong><?= e($h['name']) ?></strong></a><br>
          <span style="font-size:12px;color:var(--muted);">Est. <?= (int)$h['established'] ?> · <?= count($h['recipients'] ?? []) ?> laureates</span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Ecosystem Reputation</span>
      <a class="btn" href="/reputation">Landmark &amp; Most Cited Papers →</a>
      <a class="btn" href="/scholars" style="margin-top:6px;">Scholars Directory →</a>
      <a class="btn" href="/genealogy" style="margin-top:6px;">Academic Genealogy →</a>
      <a class="btn" href="/institutions" style="margin-top:6px;">Conferring Institutions →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
