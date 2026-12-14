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
$isRetracted = jaf_effective_status($article) === 'retracted';
$isForthcoming = jaf_is_forthcoming($article);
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
$articleSpecialEditions = jaf_article_special_editions((string)$article['doi']);
$articleCanons = jaf_article_canons((string)$article['doi']);
$relatedJaf = jaf_related_articles($article, 4);
$apparatusNotes = jaf_article_apparatus((string)$article['doi']);
$influence = jaf_article_influence((string)$article['doi']);
$continuityThreads = jaf_article_continuity((string)$article['doi']);

jaf_header((string)$article['title'], 'archive');
?>
<div class="layout-article">
  <article>
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
      <span class="badge <?= e($tierClass) ?>"><?= e($tierLabel) ?></span>
      <?php if ($isForthcoming): ?>
        <span class="badge">Forthcoming · <?= e((string)($article['publication_date'] ?? '')) ?></span>
      <?php endif; ?>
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

    <?php if ($isForthcoming): ?>
    <div class="panel-muted" style="border-left:3px solid var(--accent);margin-bottom:18px;">
      <span class="eyebrow">Scheduled Publication Notice · Forthcoming</span>
      <p style="margin:0;font-size:14.5px;">This record is accepted and assigned persistent DOI <span class="mono"><?= e($article['doi']) ?></span> for publication on <strong><?= e((string)($article['publication_date'] ?? '')) ?> (<?= e(jaf_publication_timezone()->getName()) ?>)</strong>.</p>
    </div>
    <?php endif; ?>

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

    <?php foreach ($apparatusNotes as $an): ?>
    <div class="panel-muted" style="border-left:3px solid var(--accent);">
      <span class="eyebrow"><?= e((string)$an['format']) ?><?= !empty($an['added']) ? ' · ' . (int)$an['added'] : '' ?></span>
      <p style="margin:0 0 6px;font-size:14.5px;"><?= e((string)$an['text']) ?></p>
      <?php if (!empty($an['related'])): ?>
      <p style="margin:0;font-size:13px;">Related:
        <?php foreach ($an['related'] as $ri => $rd): ?><?= $ri ? ' · ' : '' ?><a class="mono" href="/doi/<?= e((string)$rd) ?>"><?= e((string)$rd) ?></a><?php endforeach; ?>
      </p>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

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

    <?php if ($tier === 1 && !$isForthcoming && !empty($influence['has_any'])): ?>
    <section class="panel scholarly-influence" aria-labelledby="influence-heading">
      <span class="eyebrow">Scholarly Influence</span>
      <h2 id="influence-heading" style="margin-top:0;">Place in the Literature</h2>
      <?php if (!empty($influence['foundations'])): ?>
      <h3>Cited Predecessors (Topically Related)</h3>
      <ul class="si-list">
        <?php foreach ($influence['foundations'] as $fd): ?><li><?= jaf_rel_link((string)$fd) ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if (!empty($influence['responses'])): ?>
      <h3>Direct Responses &amp; Reassessments</h3>
      <ul class="si-list">
        <?php foreach ($influence['responses'] as $rs): ?>
        <li><span class="si-tag"><?= e((string)$rs['relation']) ?></span> <?= jaf_rel_link((string)$rs['doi']) ?><br><span class="si-basis"><?= e((string)$rs['basis']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if (!empty($influence['influence'])): ?>
      <h3>Subsequent Related Citations</h3>
      <ul class="si-list">
        <?php foreach ($influence['influence'] as $inf): ?><li><?= jaf_rel_link((string)$inf) ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if (!empty($influence['consequences'])): ?>
      <h3>Editorial Consequences</h3>
      <ul class="si-list">
        <?php foreach ($influence['consequences'] as $cq): ?>
        <li><span class="si-tag"><?= e((string)$cq['kind']) ?></span> <?= e((string)$cq['text']) ?><?php if (!empty($cq['doi'])): ?><br><?= jaf_rel_link((string)$cq['doi']) ?><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if (!empty($continuityThreads)): ?>
      <p class="si-basis" style="margin:12px 0 0;">Part of the editorial history thread:
        <?php foreach ($continuityThreads as $ti => $th): ?><?= $ti ? '; ' : '' ?><a href="/history#thread-<?= e((string)$th['id']) ?>"><?= e((string)$th['title']) ?></a><?php endforeach; ?>.
      </p>
      <?php endif; ?>
      <p class="si-basis" style="margin:10px 0 0;">Cited predecessors and subsequent related citations are filtered by keyword and title overlap from recorded references and <em>Cited By</em> edges and indicate topical proximity rather than proven direct influence; responses and consequences are verified against the published text.</p>
    </section>
    <style>
      .scholarly-influence h3{font-size:15px;margin:14px 0 6px;color:var(--accent);}
      .si-list{margin:0 0 4px;padding:0 0 0 16px;border-left:2px solid var(--border,#d8d2c4);list-style:none;}
      .si-list li{margin:0 0 9px;padding-left:10px;font-size:14px;}
      .si-tag{display:inline-block;font-size:11.5px;letter-spacing:.03em;text-transform:uppercase;color:var(--muted);margin-right:4px;}
      .si-basis{font-size:12.5px;color:var(--muted);}
      @media (max-width:560px){.si-list li{padding-left:6px;}}
    </style>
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
        <li><span class="meta-label"><?= $isForthcoming ? 'Scheduled Publication Date' : 'Publication Date' ?></span><?= e($article['publication_date'] ?? ($article['month'] . ' ' . $article['year'])) ?><?= $isForthcoming ? ' (' . e(jaf_publication_timezone()->getName()) . ')' : '' ?></li>
        <li><span class="meta-label">Volume &amp; Issue</span>Vol. <?= (int)$article['volume'] ?>, <?= $article['issue'] === 'S' ? 'Biennial Errata Suppl.' : 'No. ' . e($article['issue']) ?></li>
        <li><span class="meta-label">Pagination</span>pp. <?= e($article['pages']) ?></li>
        <li><span class="meta-label">Publication Tier</span><span class="badge <?= e($tierClass) ?>"><?= e($tierLabel) ?></span></li>
        <li><span class="meta-label">Editorial Status</span><?= $isRetracted ? 'Retracted (' . e($article['retraction_order']) . ')' : ($isForthcoming ? 'Peer-Reviewed · Forthcoming (Scheduled ' . e((string)($article['publication_date'] ?? '')) . ')' : 'Peer-Reviewed · Published') ?></li>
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

    <?php if ($landmark || $standing !== '' || !empty($paperHonors) || !empty($articleDebates) || !empty($articleConferences) || !empty($articleSpecialEditions) || !empty($articleCanons)): ?>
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
          <span class="meta-label">Landmark Designation<?php if (!empty($landmark['standing_tier'])): ?> · <?= e($landmark['standing_tier']) ?><?php endif; ?></span>
          <span class="badge <?= ($landmark['category'] ?? '') === 'Retracted' ? 'badge-retracted' : '' ?>"><?= e($landmark['category']) ?></span>
          <div style="font-size:13px;margin-top:4px;"><?= e($landmark['impact']) ?></div>
        </li>
        <?php endif; ?>
        <?php foreach ($articleSpecialEditions as $ase): ?>
        <li>
          <span class="meta-label">Special Edition (<?= e((string)($ase['years_covered'] ?? '')) ?>)</span>
          <a href="/special-edition/<?= e($ase['slug']) ?>"><?= e($ase['title']) ?> →</a>
        </li>
        <?php endforeach; ?>
        <?php foreach ($articleCanons as $ac): ?>
        <li>
          <span class="meta-label"><?= e($ac['section']) ?></span>
          <a href="/canons#<?= e($ac['id']) ?>"><?= e($ac['title']) ?> →</a>
        </li>
        <?php endforeach; ?>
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
