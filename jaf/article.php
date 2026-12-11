<?php
// jaf/article.php — Full-Text Article & Archival Record Page.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$article = jaf_find_by_slug($slug);

if (!$article) {
    http_response_code(404);
    jaf_header('Article Not Found', 'archive');
    echo '<div class="panel"><h1>Record Not Found</h1><p>No article or archival record matching <span class="mono">' . e($slug) . '</span> was located in the Journal of Applied Fredology repository.</p><p><a class="btn" href="/archive">Browse Archive</a> <a class="btn" href="/search">Search Corpus</a></p></div>';
    jaf_footer();
    exit;
}

$apa = jaf_format_apa($article);
$chicago = jaf_format_chicago($article);
$bibtex = jaf_format_bibtex($article);
$fredwikiCite = jaf_format_fredwiki($article);
$isRetracted = ($article['status'] ?? '') === 'retracted';
$hasFacsimile = jaf_has_facsimile($article);
$tier = jaf_resolve_tier($article);
$tierLabel = jaf_tier_label($tier);
$tierClass = jaf_tier_badge_class($tier);
$extAbstract = is_array($article['extended_abstract'] ?? null) ? $article['extended_abstract'] : null;
$standing = is_array($extAbstract) && !empty($extAbstract['scholarly_standing']) ? (string)$extAbstract['scholarly_standing'] : '';
$landmark = jaf_article_landmark((string)$article['doi']);
$paperHonors = jaf_paper_honors((string)$article['doi']);
$articleDebates = jaf_article_debates((string)$article['doi']);
$articleConferences = jaf_article_conferences((string)$article['doi']);
$relatedJaf = jaf_related_articles($article, 4);

jaf_header((string)$article['title'], 'archive');
?>
<div class="layout-article">
  <article>
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
      <span class="badge <?= e($tierClass) ?>"><?= e($tierLabel) ?></span>
      <?php if ($standing !== ''): ?>
        <span class="badge"><?= e($standing) ?></span>
      <?php endif; ?>
      <span class="eyebrow" style="margin-bottom:0;">
        <?= e($article['type']) ?> ·
        <a href="/issue/<?= (int)$article['volume'] ?>/<?= e($article['issue']) ?>"><?= e(jaf_issue_label((int)$article['volume'], (string)$article['issue'], (int)$article['year'], (string)$article['month'])) ?></a>,
        pp. <?= e($article['pages']) ?>
      </span>
    </div>
    <h1><?= e($article['title']) ?></h1>

    <div style="margin:12px 0 18px;font-size:15px;">
      <?php foreach ($article['authors'] ?? [] as $idx => $au):
        $auName = (string)($au['name'] ?? '');
        $fwBio = jaf_author_fredwiki_slug($auName);
      ?>
        <div style="margin-bottom:4px;">
          <?= jaf_author_link_html($auName, true) ?><?php if (!empty($au['affiliation'])): ?> — <span style="color:var(--muted);"><?= e($au['affiliation']) ?></span><?php endif; ?>
          <?php if ($fwBio): ?>
            <a href="https://wiki.everythingisnamedfred.com/<?= e($fwBio) ?>" target="_blank" rel="noopener" style="font-size:12px;margin-left:4px;">[FredWiki ↗]</a>
          <?php endif; ?>
          <?php if (!empty($au['identifier'])): ?>
            <span class="mono" style="color:var(--muted);font-size:11.5px;"> [<?= e($au['identifier']) ?>]</span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($isRetracted): ?>
    <div class="retraction-banner">
      <h3>Retraction Notice — <?= e($article['retraction_order'] ?? 'Order JAF-94-112') ?></h3>
      <p style="margin:0 0 8px;font-size:14.5px;">This article was formally retracted on September 19, 1994, by resolution of the Editorial Board pursuant to Report FRC-CP-94-19. Its empirical convergence measurements were later corroborated, but the study is permanently classified as <strong>Corroborated / Administratively Void</strong> due to total control-group enrollment non-compliance.</p>
      <a class="btn" href="/order-jaf-94-112">Read Order JAF-94-112 Dossier →</a>
      <?php if (!empty($article['retraction_notice_slug'])): ?>
        <a class="btn" href="/article/<?= e($article['retraction_notice_slug']) ?>">View Published Notice (Vol. 17, No. 4)</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="actions-row" style="margin-bottom:22px;">
      <a class="btn btn-primary" href="/pdf/<?= e($article['slug']) ?>">Download PDF</a>
      <?php if ($hasFacsimile): ?>
        <a class="btn" href="/facsimile/<?= e($article['slug']) ?>">View Archival Facsimile (<?= (int)$article['year'] ?>)</a>
        <a class="btn" href="/pdf/<?= e($article['slug']) ?>?mode=facsimile">Facsimile PDF</a>
      <?php endif; ?>
      <?php if (($article['slug'] ?? '') === 'order-jaf-94-112-retraction-notice'): ?>
        <a class="btn" href="/order-jaf-94-112">Full Order JAF-94-112 Archive Page</a>
      <?php endif; ?>
    </div>

    <div class="panel">
      <span class="eyebrow">Abstract</span>
      <p class="lead" style="margin:0;"><?= e($article['abstract']) ?></p>
      <?php if (!empty($article['keywords'])): ?>
      <p style="margin:14px 0 0;font-size:13px;color:var(--muted);">
        <strong>Keywords:</strong> <?= e(implode(' · ', $article['keywords'])) ?>
      </p>
      <?php endif; ?>
    </div>

    <?php if (!empty($article['editorial_note'])): ?>
    <div class="panel-muted">
      <span class="eyebrow">Editorial Note</span>
      <p style="margin:0;font-size:14.5px;"><?= e($article['editorial_note']) ?></p>
    </div>
    <?php endif; ?>

    <?php if (!empty($article['preservation_notice']) && is_array($article['preservation_notice'])):
      $pn = $article['preservation_notice'];
    ?>
    <div class="panel-muted" style="border-left:3px solid var(--accent);">
      <span class="eyebrow">Archival Preservation Notice · <?= e((string)($pn['archival_ref'] ?? '')) ?></span>
      <p style="margin:0 0 6px;font-size:14.5px;"><strong><?= e((string)($pn['status_label'] ?? 'Partial Archival Preservation')) ?>:</strong> <?= e((string)($pn['summary'] ?? '')) ?></p>
      <p style="margin:0;font-size:12.5px;color:var(--muted);">
        Collation Basis: <?= e((string)($pn['collation_source'] ?? '')) ?> ·
        <a href="/reference#lost-and-fragmentary">Consult Lost &amp; Fragmentary Works Inventory →</a>
      </p>
    </div>
    <?php endif; ?>

    <?php if (!empty($article['sections'])): ?>
      <div class="prose">
        <?php foreach ($article['sections'] as $sec): ?>
          <h2><?= e($sec['heading']) ?></h2>
          <?php foreach ($sec['paragraphs'] ?? [] as $p): ?>
            <p><?= e($p) ?></p>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($article['tables']) && is_array($article['tables'])): ?>
        <?php foreach ($article['tables'] as $tbl): ?>
          <h3><?= e((string)($tbl['caption'] ?? 'Table')) ?></h3>
          <table class="data-table">
            <thead>
              <tr>
                <?php foreach ($tbl['headers'] ?? [] as $h): ?>
                  <th><?= e((string)$h) ?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($tbl['rows'] ?? [] as $row): ?>
                <tr>
                  <?php foreach ($row as $cell): ?>
                    <td><?= e((string)$cell) ?></td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php elseif ($tier === 2 && $extAbstract): ?>
      <div class="prose">
        <h2>Context</h2>
        <p><?= e((string)($extAbstract['context'] ?? '')) ?></p>
        <h2>Methodology &amp; Findings</h2>
        <p><?= e((string)($extAbstract['methodology_and_findings'] ?? '')) ?></p>
        <h2>Significance</h2>
        <p><?= e((string)($extAbstract['significance'] ?? '')) ?></p>
      </div>
      <?php if (!empty($extAbstract['key_findings']) && is_array($extAbstract['key_findings'])): ?>
      <div class="panel-muted" style="margin-top:18px;">
        <span class="eyebrow">Key Findings · Extended Abstract Summary</span>
        <ul style="margin:6px 0 0 18px;padding:0;font-size:14.5px;">
          <?php foreach ($extAbstract['key_findings'] as $kf): ?>
            <li style="margin-bottom:5px;"><?= e((string)$kf) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="panel-muted">
        <h3 style="margin-top:0;">Archival Record</h3>
        <p style="margin:0 0 8px;">This entry is preserved as a Tier 3 Archival Record within the Journal of Applied Fredology index. Complete bound print holdings are housed in the Fred Monograph Archives, North Fred<?= $hasFacsimile ? ', and a digitized facsimile header view is available via the link above' : '' ?>.</p>
        <p style="margin:0;">You may download a formatted citation PDF or resolve the persistent identifier via <span class="mono"><a href="/doi/<?= e($article['doi']) ?>">/doi/<?= e($article['doi']) ?></a></span>.</p>
      </div>
    <?php endif; ?>

    <?php if (!empty($article['references'])): ?>
      <h2>References</h2>
      <ol class="ref-list">
        <?php foreach ($article['references'] as $ref): ?>
          <li><?= jaf_format_ref_html((string)$ref) ?></li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </article>

  <aside>
    <div class="panel">
      <span class="eyebrow">Bibliographic Record</span>
      <ul class="meta-list">
        <li><span class="meta-label">DOI</span><span class="mono"><a href="/doi/<?= e($article['doi']) ?>"><?= e($article['doi']) ?></a></span></li>
        <li><span class="meta-label">Publication Date</span><?= e($article['publication_date'] ?? ($article['month'] . ' ' . $article['year'])) ?></li>
        <li><span class="meta-label">Volume &amp; Issue</span>Vol. <?= (int)$article['volume'] ?>, <?= $article['issue'] === 'S' ? 'Biennial Errata Suppl.' : 'No. ' . e($article['issue']) ?></li>
        <li><span class="meta-label">Pagination</span>pp. <?= e($article['pages']) ?></li>
        <li><span class="meta-label">Publication Tier</span><span class="badge <?= e($tierClass) ?>"><?= e($tierLabel) ?></span></li>
        <li><span class="meta-label">Editorial Status</span><?= $isRetracted ? 'Retracted (' . e($article['retraction_order']) . ')' : 'Peer-Reviewed · Published' ?></li>
        <?php if ($hasFacsimile): ?>
        <li><span class="meta-label">Archival Call No.</span><span class="mono"><?= e($article['archival_facsimile']['call_number']) ?></span></li>
        <?php endif; ?>
      </ul>
    </div>

    <div class="panel">
      <span class="eyebrow">Cite This Article</span>
      <div class="cite-tabs" role="tablist">
        <button type="button" class="cite-tab active" data-cite="apa">APA</button>
        <button type="button" class="cite-tab" data-cite="chicago">Chicago</button>
        <button type="button" class="cite-tab" data-cite="bibtex">BibTeX</button>
        <button type="button" class="cite-tab" data-cite="fredwiki">FredWiki</button>
      </div>
      <div id="citeOutput" class="cite-box"><?= e($apa) ?></div>
      <script>
      (function(){
        const cites = {
          apa: <?= json_encode($apa) ?>,
          chicago: <?= json_encode($chicago) ?>,
          bibtex: <?= json_encode($bibtex) ?>,
          fredwiki: <?= json_encode($fredwikiCite) ?>
        };
        const out = document.getElementById('citeOutput');
        document.querySelectorAll('.cite-tab').forEach(btn => {
          btn.addEventListener('click', () => {
            document.querySelectorAll('.cite-tab').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            out.textContent = cites[btn.dataset.cite] || '';
          });
        });
      })();
      </script>
    </div>

    <?php if (!empty($article['fredwiki_links'])): ?>
    <div class="panel-muted">
      <span class="eyebrow">Canonical Cross-References</span>
      <h3 style="margin-top:0;">Related FredWiki Entries</h3>
      <ul class="meta-list">
        <?php foreach ($article['fredwiki_links'] as $fw): ?>
          <li><a href="https://wiki.everythingisnamedfred.com/<?= e($fw['slug']) ?>" target="_blank" rel="noopener"><?= e($fw['title']) ?> ↗</a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if ($landmark || $standing !== '' || !empty($paperHonors) || !empty($articleDebates) || !empty($articleConferences)): ?>
    <div class="panel">
      <span class="eyebrow">Disciplinary Standing</span>
      <h3 style="margin-top:0;">Institutional Context</h3>
      <ul class="meta-list">
        <?php if ($standing !== ''): ?>
        <li>
          <span class="meta-label">Archival Classification</span>
          <span class="badge"><?= e($standing) ?></span>
        </li>
        <?php endif; ?>
        <?php if ($landmark): ?>
        <li>
          <span class="meta-label">Landmark Designation</span>
          <span class="badge <?= ($landmark['category'] ?? '') === 'Retracted' ? 'badge-retracted' : '' ?>"><?= e($landmark['category']) ?></span>
          <div style="font-size:13px;margin-top:4px;"><?= e($landmark['impact']) ?></div>
        </li>
        <?php endif; ?>
        <?php foreach ($paperHonors as $ph): ?>
        <li>
          <span class="meta-label">Academic Honor (<?= (int)$ph['year'] ?>)</span>
          <a href="/honors#<?= e($ph['honor_id']) ?>"><?= e($ph['honor_name']) ?> →</a>
        </li>
        <?php endforeach; ?>
        <?php foreach ($articleDebates as $debMatch): $deb = $debMatch['debate']; ?>
        <li>
          <span class="meta-label">Scholarly Debate (<?= e($debMatch['school']) ?>)</span>
          <a href="/debate/<?= e($deb['id']) ?>"><?= e($deb['title']) ?> →</a>
        </li>
        <?php endforeach; ?>
        <?php foreach ($articleConferences as $conf): ?>
        <li>
          <span class="meta-label">Conference Proceedings (<?= (int)$conf['year'] ?>)</span>
          <a href="/conferences#<?= e($conf['id']) ?>"><?= e($conf['title']) ?> →</a>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($article['cited_by']) && is_array($article['cited_by'])): ?>
    <div class="panel">
      <span class="eyebrow">Citation Network</span>
      <h3 style="margin-top:0;">Cited By in JAF</h3>
      <ul class="meta-list">
        <?php foreach (array_slice($article['cited_by'], 0, 6) as $cbDoi): ?>
          <?php $cbRec = jaf_find_by_doi((string)$cbDoi); ?>
          <?php if ($cbRec): ?>
          <li>
            <a href="/article/<?= e($cbRec['slug']) ?>"><?= e($cbRec['title']) ?></a><br>
            <span style="font-size:12px;color:var(--muted);">Vol. <?= (int)$cbRec['volume'] ?> (<?= (int)$cbRec['year'] ?>) · <a class="mono" href="/doi/<?= e($cbRec['doi']) ?>"><?= e($cbRec['doi']) ?></a></span>
          </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($relatedJaf)): ?>
    <div class="panel-muted">
      <span class="eyebrow">Continuing Literature</span>
      <h3 style="margin-top:0;">Related JAF Scholarship</h3>
      <ul class="meta-list">
        <?php foreach ($relatedJaf as $rj): ?>
        <li>
          <a href="/article/<?= e($rj['slug']) ?>"><?= e($rj['title']) ?></a><br>
          <span style="font-size:12px;color:var(--muted);">Vol. <?= (int)$rj['volume'] ?> (<?= (int)$rj['year'] ?>) · <a class="mono" href="/doi/<?= e($rj['doi']) ?>"><?= e($rj['doi']) ?></a></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
  </aside>
</div>
<?php
jaf_footer();
