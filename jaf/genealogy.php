<?php
// jaf/genealogy.php — Academic Genealogy, Scholarly Lineages & Influence Networks.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$lineages = jaf_genealogy();
$debatesById = [];
foreach (jaf_debates() as $db) {
    $debatesById[$db['id']] = $db;
}

jaf_header('Academic Genealogy & Scholarly Lineages (1975–2026)', 'genealogy');
?>
<span class="eyebrow">Intellectual Lineage Registry · Influences, Schools &amp; Successors</span>
<h1>Academic Genealogy of Applied Fredology</h1>
<p class="lead">Rather than inventing artificial doctoral adviser trees, this genealogy documents verified intellectual lineages across fifty years of the <em>Journal of Applied Fredology</em>: theoretical founders, research-school collaborations, institutional transitions, and methodological succession.</p>

<div class="layout-2col">
  <div>
    <?php foreach ($lineages as $lin): ?>
    <section class="panel" id="<?= e($lin['id']) ?>">
      <span class="eyebrow"><?= e($lin['era']) ?></span>
      <h2 style="margin-top:4px;"><?= e($lin['name']) ?></h2>
      <p style="font-size:15px;margin:0 0 16px;"><?= e($lin['summary']) ?></p>

      <!-- Visual Three-Generation Progression Grid -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin-bottom:16px;">
        <div class="panel-muted" style="margin-bottom:0;border-left:3px solid var(--accent);">
          <span class="meta-label" style="margin-bottom:6px;">Generation I · Intellectual Founders</span>
          <ul style="margin:0;padding-left:16px;font-size:14px;">
            <?php foreach ($lin['intellectual_founders'] ?? [] as $scSlug):
              $sc = jaf_find_scholar((string)$scSlug);
              if (!$sc) continue;
            ?>
              <li style="margin-bottom:4px;"><a href="/scholar/<?= e($sc['slug']) ?>"><strong><?= e($sc['name']) ?></strong></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="panel-muted" style="margin-bottom:0;border-left:3px solid var(--navy);">
          <span class="meta-label" style="margin-bottom:6px;">Generation II · Collaborators &amp; Builders</span>
          <ul style="margin:0;padding-left:16px;font-size:14px;">
            <?php foreach ($lin['second_generation'] ?? [] as $scSlug):
              $sc = jaf_find_scholar((string)$scSlug);
              if (!$sc) continue;
            ?>
              <li style="margin-bottom:4px;"><a href="/scholar/<?= e($sc['slug']) ?>"><strong><?= e($sc['name']) ?></strong></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="panel-muted" style="margin-bottom:0;border-left:3px solid var(--muted);">
          <span class="meta-label" style="margin-bottom:6px;">Generation III · Contemporary Successors</span>
          <ul style="margin:0;padding-left:16px;font-size:14px;">
            <?php foreach ($lin['contemporary_successors'] ?? [] as $scSlug):
              $sc = jaf_find_scholar((string)$scSlug);
              if (!$sc) continue;
            ?>
              <li style="margin-bottom:4px;"><a href="/scholar/<?= e($sc['slug']) ?>"><strong><?= e($sc['name']) ?></strong></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>

      <h3 style="margin-top:6px;">Documented Influence &amp; Succession Paths</h3>
      <table class="data-table" style="margin-bottom:14px;">
        <thead>
          <tr>
            <th style="width:22%;">Source</th>
            <th style="width:22%;">Successor / Counterpart</th>
            <th style="width:20%;">Relation</th>
            <th>Documentary Grounding</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lin['influence_edges'] ?? [] as $edge):
            $fromObj = jaf_find_scholar((string)$edge['from']);
            $toObj = jaf_find_scholar((string)$edge['to']);
          ?>
          <tr>
            <td><?php if ($fromObj): ?><a href="/scholar/<?= e($fromObj['slug']) ?>"><?= e($fromObj['name']) ?></a><?php endif; ?></td>
            <td><?php if ($toObj): ?><a href="/scholar/<?= e($toObj['slug']) ?>"><?= e($toObj['name']) ?></a><?php endif; ?></td>
            <td><span class="badge"><?= e($edge['relation']) ?></span></td>
            <td style="font-size:13.5px;"><?= e($edge['note']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <div style="font-size:13px;color:var(--muted);margin-bottom:6px;">
        <strong>Canonical Anchor Papers:</strong>
        <?php foreach ($lin['anchor_dois'] ?? [] as $idx => $doi): ?>
          <?= $idx > 0 ? ' · ' : '' ?><a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
        <?php endforeach; ?>
      </div>

      <div style="font-size:13px;color:var(--muted);display:flex;flex-wrap:wrap;gap:14px;border-top:1px solid var(--line);padding-top:8px;">
        <span><strong>Institutions:</strong>
          <?php foreach ($lin['institution_slugs'] ?? [] as $iidx => $isl):
            $inst = jaf_find_institution((string)$isl);
            if (!$inst) continue;
          ?>
            <?= $iidx > 0 ? ' · ' : '' ?><a href="/institution/<?= e($inst['slug']) ?>"><?= e($inst['short_name']) ?></a>
          <?php endforeach; ?>
        </span>
        <?php if (!empty($lin['debate_ids'])): ?>
        <span><strong>Feuds &amp; Debates:</strong>
          <?php foreach ($lin['debate_ids'] as $didx => $did):
            if (!isset($debatesById[$did])) continue;
          ?>
            <?= $didx > 0 ? ' · ' : '' ?><a href="/debate/<?= e($did) ?>"><?= e($debatesById[$did]['title']) ?> →</a>
          <?php endforeach; ?>
        </span>
        <?php endif; ?>
      </div>
    </section>
    <?php endforeach; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Lineage Directory</span>
      <ul class="meta-list">
        <?php foreach ($lineages as $lin): ?>
        <li>
          <a href="#<?= e($lin['id']) ?>"><strong><?= e($lin['name']) ?></strong></a><br>
          <span style="font-size:12px;color:var(--muted);"><?= e($lin['era']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Connected Sections</span>
      <p style="font-size:13.5px;margin:0 0 10px;">Inspect individual scholarly trajectories, prestigious honors, or institutional histories linked directly from each lineage above.</p>
      <a class="btn" href="/scholars">Scholars Directory (21) →</a>
      <a class="btn" href="/honors" style="margin-top:6px;">Honors &amp; Distinctions →</a>
      <a class="btn" href="/institutions" style="margin-top:6px;">Institutional Profiles (10) →</a>
      <a class="btn" href="/discipline-history" style="margin-top:6px;">History of Fredology →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
