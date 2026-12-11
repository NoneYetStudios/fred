<?php
// jaf/special-edition.php — Individual Special Edition Retrospective Collection.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$ed = jaf_find_special_edition($slug);

if (!$ed) {
    http_response_code(404);
    jaf_header('Special Edition Not Found', 'special-editions');
    echo '<div class="panel"><h1>Special Edition Not Found</h1><p>No special edition matching <span class="mono">' . e($slug) . '</span> was located.</p><p><a class="btn" href="/special-editions">Browse Special Editions</a></p></div>';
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

jaf_header((string)$ed['title'], 'special-editions');
?>
<span class="eyebrow">Retrospective Special Edition · <?= e($ed['years_covered'] ?? '') ?></span>
<h1><?= e($ed['title']) ?></h1>
<p class="lead"><?= e($ed['subtitle'] ?? '') ?></p>

<div class="layout-article">
  <div>
    <div class="panel">
      <span class="eyebrow">Guest Editorial Introduction</span>
      <p style="font-size:15.5px;margin:0 0 12px;"><?= e($ed['editorial_introduction'] ?? '') ?></p>
      <div class="panel-muted" style="margin-bottom:0;">
        <strong>Disciplinary Significance:</strong> <?= e($ed['why_it_matters'] ?? '') ?>
      </div>
    </div>

    <?php if (!empty($ed['key_milestones'])): ?>
    <div class="panel">
      <span class="eyebrow">Chronological Arc</span>
      <h2 style="margin-top:0;">Key Historical Milestones</h2>
      <table class="data-table" style="margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:14%;">Year</th>
            <th>Milestone</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ed['key_milestones'] as $km): ?>
          <tr>
            <td><strong><?= (int)$km['year'] ?></strong></td>
            <td><?= e($km['event'] ?? '') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <div class="panel">
      <span class="eyebrow">Annotated Reading Collection (<?= count($ed['collected_papers'] ?? []) ?> Papers)</span>
      <h2 style="margin-top:0;">Collected JAF Literature</h2>
      <?php foreach ($ed['collected_papers'] ?? [] as $cp):
        $doi = (string)($cp['doi'] ?? '');
        $rec = jaf_find_by_doi($doi);
        if (!$rec) continue;
        $rt = jaf_resolve_tier($rec);
        $rc = count((array)($rec['cited_by'] ?? []));
      ?>
      <div class="article-item">
        <span class="badge <?= e(jaf_tier_badge_class($rt)) ?>"><?= e(jaf_tier_label($rt)) ?></span>
        <span class="badge"><?= $rc ?> Citations</span>
        <div class="article-item-title"><a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a></div>
        <div class="article-item-meta">
          <?= e(jaf_format_authors($rec['authors'] ?? [])) ?> · Vol. <?= (int)$rec['volume'] ?>, No. <?= e((string)$rec['issue']) ?> (<?= (int)$rec['year'] ?>), pp. <?= e((string)$rec['pages']) ?> ·
          <span class="mono"><a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a></span>
        </div>
        <p style="font-size:14px;margin:4px 0 4px;"><strong>Collection Note:</strong> <?= e($cp['rationale'] ?? '') ?></p>
        <p class="article-item-abstract" style="margin-bottom:0;"><?= e($rec['abstract']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Guest Editors</span>
      <ul class="meta-list">
        <?php foreach ($ed['guest_editors'] ?? [] as $ge): ?>
        <li><a href="/scholar/<?= e($ge['slug']) ?>"><strong><?= e($ge['name']) ?></strong></a></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <?php if (!empty($ed['related_conferences']) || !empty($ed['related_debates']) || !empty($ed['related_institutions'])): ?>
    <div class="panel">
      <span class="eyebrow">Connected Institutions &amp; Venues</span>
      <ul class="meta-list">
        <?php foreach ($ed['related_institutions'] ?? [] as $iid):
          $inst = jaf_find_institution((string)$iid);
          if (!$inst) continue;
        ?>
        <li><span class="meta-label">Institution</span><a href="/institution/<?= e($inst['slug']) ?>"><?= e($inst['name']) ?> →</a></li>
        <?php endforeach; ?>
        <?php foreach ($ed['related_conferences'] ?? [] as $cid):
          if (!isset($confsById[$cid])) continue;
          $cf = $confsById[$cid];
        ?>
        <li><span class="meta-label">Conference</span><a href="/conferences#<?= e($cf['id']) ?>"><?= (int)$cf['year'] ?> — <?= e($cf['title']) ?> →</a></li>
        <?php endforeach; ?>
        <?php foreach ($ed['related_debates'] ?? [] as $did):
          if (!isset($debsById[$did])) continue;
        ?>
        <li><span class="meta-label">Debate</span><a href="/debate/<?= e($did) ?>"><?= e($debsById[$did]['title']) ?> →</a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($ed['fredwiki_links'])): ?>
    <div class="panel-muted">
      <span class="eyebrow">FredWiki Reference Entries</span>
      <ul class="meta-list">
        <?php foreach ($ed['fredwiki_links'] as $fw): ?>
        <li><a href="https://wiki.everythingisnamedfred.com/<?= e($fw['slug']) ?>" target="_blank" rel="noopener"><?= e($fw['title']) ?> ↗</a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <div class="panel">
      <a class="btn" href="/special-editions">← All Special Editions (7)</a>
      <a class="btn" href="/canons" style="margin-top:6px;">Curated Canons →</a>
      <a class="btn" href="/reference" style="margin-top:6px;">Reference Works →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
