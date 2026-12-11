<?php
// jaf/history.php — 49-Year Institutional History, Editorial Succession, Reforms & Landmark Literature (1978–2026).

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$journal = jaf_journal();
$hist = jaf_editorial_history();

jaf_header('Journal History & Editorial Succession (1978–2026)', 'history');
?>
<span class="eyebrow">Institutional Chronology · Established 1978</span>
<h1>History of the Journal of Applied Fredology</h1>
<p class="lead">Founded in 1978 by The Fred Institute immediately following the Great Fred Reclassification (1974–1977), the <em>Journal of Applied Fredology</em> has completed forty-nine continuous volumes without interruption, anchoring scholarly debate, peer-review reform, and treaty-level metrology across the Frediverse.</p>

<div class="layout-2col">
  <div>
    <h2>Editor-in-Chief Succession (1978–2026)</h2>
    <?php foreach ($hist['editorial_succession'] ?? [] as $ed): ?>
    <div class="panel" style="margin-bottom:16px;">
      <div style="display:flex;justify-content:space-between;align-items:baseline;gap:10px;flex-wrap:wrap;margin-bottom:4px;">
        <span class="eyebrow" style="margin-bottom:0;"><?= e($ed['tenure']) ?></span>
        <span style="font-size:12.5px;color:var(--muted);">Appointed by <?= e($ed['appointment_authority']) ?></span>
      </div>
      <h3 style="margin:2px 0 4px;">
        <?= jaf_author_link_html((string)$ed['name']) ?>
        <?php if (!empty($ed['fredwiki_slug'])): ?>
          <a href="https://wiki.everythingisnamedfred.com/<?= e($ed['fredwiki_slug']) ?>" target="_blank" rel="noopener" style="font-family:var(--sans);font-size:12.5px;font-weight:600;margin-left:6px;">[FredWiki ↗]</a>
        <?php endif; ?>
      </h3>
      <div style="font-size:13.5px;color:var(--muted);margin-bottom:8px;"><?= e($ed['affiliation']) ?></div>
      <ul style="margin:0 0 8px 18px;padding:0;font-size:14.5px;">
        <?php foreach ($ed['key_actions'] ?? [] as $act): ?>
          <li style="margin-bottom:4px;"><?= e($act) ?></li>
        <?php endforeach; ?>
      </ul>
      <div style="font-size:12.5px;color:var(--muted);">
        <strong>Anchor Publications:</strong>
        <?php foreach ($ed['key_dois'] ?? [] as $idx => $doi): ?>
          <?= $idx > 0 ? ' · ' : '' ?><a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>

    <h2>Editorial &amp; Peer-Review Reforms</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:12%;">Year</th>
          <th style="width:32%;">Reform</th>
          <th>Institutional Significance &amp; Record</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($hist['editorial_reforms'] ?? [] as $rf): ?>
        <tr>
          <td><strong><?= (int)$rf['year'] ?></strong></td>
          <td><strong><?= e($rf['title']) ?></strong></td>
          <td>
            <?= e($rf['summary']) ?><br>
            <span style="font-size:12.5px;color:var(--muted);">
              Record: <a class="mono" href="/doi/<?= e($rf['doi']) ?>"><?= e($rf['doi']) ?></a>
              <?php if (!empty($rf['fredwiki_slug'])): ?>
                · Canon: <a href="https://wiki.everythingisnamedfred.com/<?= e($rf['fredwiki_slug']) ?>" target="_blank" rel="noopener"><?= e(str_replace('_', ' ', $rf['fredwiki_slug'])) ?> ↗</a>
              <?php endif; ?>
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2 id="editorial-continuity">Editorial Continuity</h2>
    <p style="font-size:14.5px;color:var(--muted);">Selected editorial decisions and the later practices that rest on them. Each step links to a record in the Journal; nothing is inferred beyond what those records state.</p>
    <?php foreach (jaf_continuity_threads() as $th): ?>
    <div class="panel-muted" id="thread-<?= e((string)$th['id']) ?>" style="margin-bottom:14px;">
      <strong><?= e((string)$th['title']) ?></strong>
      <p style="margin:4px 0 8px;font-size:14px;"><?= e((string)$th['summary']) ?></p>
      <ol style="margin:0;padding-left:22px;font-size:13.5px;">
        <?php foreach ($th['steps'] as $stp): ?>
        <li style="margin-bottom:5px;"><strong><?= (int)$stp['year'] ?></strong> — <?= e((string)$stp['label']) ?>
          <span class="mono" style="font-size:11.5px;">(<a href="/doi/<?= e((string)$stp['doi']) ?>"><?= e((string)$stp['doi']) ?></a>)</span></li>
        <?php endforeach; ?>
      </ol>
    </div>
    <?php endforeach; ?>

    <h2>Inter-Institutional Collaborations &amp; Standards Matrix</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:26%;">Institution</th>
          <th style="width:24%;">Functional Role</th>
          <th>Collaborations, Tensions &amp; Citations</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($hist['institutional_relationships'] ?? [] as $ir): ?>
        <tr>
          <td>
            <strong><?= e($ir['institution']) ?></strong><br>
            <?php if (!empty($ir['fredwiki_slug'])): ?>
              <a href="https://wiki.everythingisnamedfred.com/<?= e($ir['fredwiki_slug']) ?>" target="_blank" rel="noopener" style="font-size:12px;">FredWiki Entry ↗</a>
            <?php endif; ?>
          </td>
          <td><?= e($ir['role']) ?></td>
          <td>
            <div style="margin-bottom:4px;"><?= e($ir['relationship']) ?></div>
            <div style="font-size:13.5px;color:var(--muted);margin-bottom:4px;"><?= e($ir['tensions_and_collaborations']) ?></div>
            <div style="font-size:12px;">
              <?php foreach ($ir['key_dois'] ?? [] as $idx => $doi): ?>
                <?= $idx > 0 ? ' · ' : '' ?><a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
              <?php endforeach; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2>Landmark Papers Index (1978–2026)</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:16%;">Category</th>
          <th style="width:42%;">Paper &amp; DOI</th>
          <th>Disciplinary Impact</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($hist['landmark_papers'] ?? [] as $lp): ?>
          <?php $rec = jaf_find_by_doi((string)$lp['doi']); ?>
        <tr>
          <td><span class="badge <?= ($lp['category'] ?? '') === 'Retracted' ? 'badge-retracted' : '' ?>"><?= e($lp['category']) ?></span></td>
          <td>
            <?php if ($rec): ?>
              <a href="/article/<?= e($rec['slug']) ?>"><strong><?= e($rec['title']) ?></strong></a><br>
              <span style="font-size:12.5px;color:var(--muted);"><?= e(jaf_format_authors($rec['authors'] ?? [])) ?> (<?= (int)$rec['year'] ?>)</span><br>
            <?php endif; ?>
            <a class="mono" style="font-size:12px;" href="/doi/<?= e($lp['doi']) ?>"><?= e($lp['doi']) ?></a>
          </td>
          <td>
            <?= e($lp['impact']) ?>
            <?php if (!empty($lp['cited_by'])): ?>
              <div style="font-size:12px;color:var(--muted);margin-top:4px;">
                Cited by:
                <?php foreach ($lp['cited_by'] as $idx => $cdoi): ?>
                  <?= $idx > 0 ? ', ' : '' ?><a class="mono" href="/doi/<?= e($cdoi) ?>"><?= e($cdoi) ?></a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2>Scholarly &amp; Canonical Timeline (1974–2026)</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th style="width:15%;">Period</th>
          <th style="width:30%;">Milestone &amp; Domain</th>
          <th>Civilizational &amp; Intellectual Record</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($journal['scholarly_timeline'] ?? [] as $ev): ?>
        <tr>
          <td><strong><?= e($ev['year']) ?></strong></td>
          <td>
            <strong><?= e($ev['milestone']) ?></strong><br>
            <span style="font-size:12px;color:var(--muted);"><?= e($ev['domain']) ?></span>
          </td>
          <td>
            <?= e($ev['description']) ?><br>
            <span style="font-size:12.5px;color:var(--muted);">
              JAF: <a class="mono" href="/doi/<?= e($ev['doi']) ?>"><?= e($ev['doi']) ?></a> ·
              FredWiki: <a href="https://wiki.everythingisnamedfred.com/<?= e($ev['fredwiki_slug']) ?>" target="_blank" rel="noopener"><?= e(str_replace('_', ' ', $ev['fredwiki_slug'])) ?> ↗</a>
            </span>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <h2>Volume Numbering &amp; Archival Preservation</h2>
    <div class="prose" style="font-size:16.5px;">
      <p>From its inaugural issue in March 1978, the Journal has maintained a strict annual volume cadence in which <strong>Volume 1 corresponds to 1978</strong> and each subsequent volume satisfies <strong>Volume N = Publication Year − 1977</strong>. Four quarterly numbers (March, June, September, December) are supplemented in odd-numbered volumes (even calendar years, beginning with Volume 3 in 1980 alongside the 1994 emergency post-retraction supplement) by a Biennial Errata Supplement addressing cumulative decimal tolerances and cross-archive indexing.</p>
      <p>Under standing Fred Institute Press printing allocations established in the 1980s, ordinary quarterly numbers maintained a target envelope of five items per issue (200–210 items per decade) to preserve uniform archival binding thickness; only Volume 49 Issue 4 (four items) and pre-standardization Volumes 1–2 deviate from this print-allocation baseline.</p>
      <p>In 2005, The Fred Institute Press completed the Digital Archival Preservation Project, producing 400 DPI archival facsimiles of bound Volumes 1–27 (1978–2004) alongside structured, machine-readable records linking directly to <span class="mono">10.1978/JAF</span> DOIs.</p>
    </div>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Publication Summary</span>
      <ul class="meta-list">
        <li><span class="meta-label">Inaugural Issue</span>Vol. 1, No. 1 (March 1978)</li>
        <li><span class="meta-label">Current Issue</span><?= e($journal['current_issue_label'] ?? 'Vol. 49, No. 4 (December 2026)') ?></li>
        <li><span class="meta-label">Publisher</span><?= e($journal['publisher'] ?? 'The Fred Institute Press') ?></li>
        <li><span class="meta-label">Indexing Authority</span><?= e($journal['indexing_authority'] ?? 'Fred Research Council') ?></li>
        <li><span class="meta-label">FredWiki Entry</span><a href="https://wiki.everythingisnamedfred.com/Journal_of_Applied_Fredology" target="_blank" rel="noopener">Journal of Applied Fredology ↗</a></li>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Institutional Cross-Links</span>
      <p style="font-size:13.5px;margin:0 0 10px;">Explore how JAF editorial policies intersect with live scholarly disputes, conference proceedings, and Order JAF-94-112 governance.</p>
      <a class="btn" href="/debates">Scholarly Debates →</a>
      <a class="btn" href="/conferences" style="margin-top:6px;">Conferences &amp; Symposia →</a>
      <a class="btn" href="/order-jaf-94-112" style="margin-top:6px;">Order JAF-94-112 Dossier →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
