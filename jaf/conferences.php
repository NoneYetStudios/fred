<?php
// jaf/conferences.php — International Fredology Conferences and Symposia Archive (1987–2026).

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$conferences = array_reverse(jaf_conferences());

jaf_header('Conferences & Symposia (1987–2026)', 'conferences');
?>
<span class="eyebrow">Scholarly Gatherings &amp; Proceedings Archive · 1987–2026</span>
<h1>International Fredology Conferences &amp; Symposia</h1>
<p class="lead">Since the landmark 1987 International Fredology Conference in Geneva and Uppsala, formal congresses, methodological colloquia, and inter-agency workshops have produced the consensus statements and procedural reforms archived in the <em>Journal of Applied Fredology</em>.</p>

<div class="layout-2col">
  <div>
    <?php foreach ($conferences as $conf): ?>
    <section class="panel" id="<?= e($conf['id']) ?>">
      <div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap;margin-bottom:4px;">
        <span class="eyebrow" style="margin-bottom:0;"><?= (int)$conf['year'] ?> · <?= e($conf['location']) ?></span>
      </div>
      <h2 style="margin-top:4px;"><?= e($conf['title']) ?></h2>

      <p style="font-size:14px;color:var(--muted);margin:0 0 10px;">
        <strong>Convening Institutions:</strong> <?= e(implode(' · ', $conf['sponsors'] ?? [])) ?><br>
        <strong>Keynote Lecture:</strong> <?= e($conf['keynote']) ?>
      </p>

      <div class="panel-muted" style="margin-bottom:12px;">
        <div style="font-size:14px;margin-bottom:6px;"><strong>Consensus Outcome:</strong> <?= e($conf['consensus_statement']) ?></div>
        <div style="font-size:14px;"><strong>Disputed Floor Presentation:</strong> <?= e($conf['notable_controversy']) ?></div>
      </div>

      <div style="font-size:13.5px;margin-bottom:8px;">
        <strong>Published Proceedings &amp; Supporting JAF Literature:</strong>
        <ul style="margin:6px 0 0 18px;padding:0;">
          <?php foreach ($conf['proceedings_dois'] ?? [] as $doi): ?>
            <?php $rec = jaf_find_by_doi((string)$doi); ?>
            <li style="margin-bottom:4px;">
              <?php if ($rec): ?>
                <a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a>
                <span style="color:var(--muted);"> — <?= e(jaf_format_authors($rec['authors'] ?? [])) ?></span>
                <span class="mono" style="font-size:11.5px;">[<a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a>]</span>
              <?php else: ?>
                <span class="mono"><a href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a></span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <?php if (!empty($conf['fredwiki_links'])): ?>
      <div style="font-size:13px;border-top:1px solid var(--line);padding-top:8px;">
        <strong>Related FredWiki Entries:</strong>
        <?php foreach ($conf['fredwiki_links'] as $idx => $fw): ?>
          <?= $idx > 0 ? ' · ' : '' ?><a href="https://wiki.everythingisnamedfred.com/<?= e($fw['slug']) ?>" target="_blank" rel="noopener"><?= e($fw['title']) ?> ↗</a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </section>
    <?php endforeach; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Chronological Index</span>
      <ul class="meta-list">
        <?php foreach ($conferences as $conf): ?>
        <li>
          <a href="#<?= e($conf['id']) ?>"><strong><?= (int)$conf['year'] ?></strong> — <?= e($conf['title']) ?></a><br>
          <span style="font-size:12px;color:var(--muted);"><?= e($conf['location']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Ecosystem Cross-Links</span>
      <p style="font-size:13.5px;margin:0 0 10px;">Proceedings papers cited on this page are archived permanently in the Fred Monograph Archives and linked directly from their corresponding FredWiki institutional entries.</p>
      <a class="btn" href="/debates">Scholarly Debates →</a>
      <a class="btn" href="/history" style="margin-top:6px;">Editorial History →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
