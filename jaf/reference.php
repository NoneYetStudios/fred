<?php
// jaf/reference.php — Scholarly Reference Works Compendium of Applied Fredology.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$rw = jaf_reference_works();
$meta = $rw['meta'] ?? [];
$terms = $rw['dictionary_of_terms'] ?? [];
$methodologies = $rw['key_methodologies'] ?? [];
$theories = $rw['landmark_theories'] ?? [];
$consensus = $rw['consensus_timeline'] ?? [];
$reforms = $rw['reforms_registry'] ?? [];
$lost = $rw['lost_and_fragmentary'] ?? [];

$termCats = [];
foreach ($terms as $t) {
    $c = (string)($t['category'] ?? 'General');
    $termCats[$c] = ($termCats[$c] ?? 0) + 1;
}

jaf_header('Reference Works & Terminology', 'reference');
?>
<span class="eyebrow">Scholarly Reference Compendium · Volumes 1–49</span>
<h1><?= e($meta['title'] ?? 'Scholarly Reference Compendium of Applied Fredology') ?></h1>
<p class="lead"><?= e($meta['subtitle'] ?? '') ?></p>

<div class="panel-muted" style="margin-bottom:20px;font-size:14px;">
  <strong>Editorial Basis:</strong> <?= e($meta['editorial_basis'] ?? '') ?>
  For doctrinal summaries and primary institutional entries, consult <a href="https://wiki.everythingisnamedfred.com/" target="_blank" rel="noopener">FredWiki ↗</a>, <a href="/genealogy">Academic Genealogy &amp; Schools →</a>, and <a href="/institutions">Institutional Profiles →</a>.
</div>

<div class="layout-2col">
  <div>
    <section class="panel" id="dictionary">
      <span class="eyebrow">Front 1 · Dictionary &amp; Glossary (<?= count($terms) ?> Entries)</span>
      <h2 style="margin-top:4px;">Dictionary of Fredological Terms &amp; Technical Concepts</h2>

      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:12px 0 16px;">
        <input type="search" id="jafRefFilter" placeholder="Filter terms, codes, or definitions…" aria-label="Filter reference terms"
          style="flex:1;min-width:220px;padding:8px 11px;border:1px solid var(--line);font:inherit;font-size:14px;background:var(--bg);">
        <select id="jafRefCat" aria-label="Filter by category"
          style="padding:8px 11px;border:1px solid var(--line);font:inherit;font-size:14px;background:var(--surface);">
          <option value="">All Categories (<?= count($terms) ?>)</option>
          <?php foreach ($termCats as $catName => $catCnt): ?>
            <option value="<?= e($catName) ?>"><?= e($catName) ?> (<?= (int)$catCnt ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div id="jafRefList">
        <?php foreach ($terms as $t):
          $cat = (string)($t['category'] ?? '');
          $termId = 'term-' . trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string)($t['term'] ?? ''))), '-');
        ?>
        <article class="article-item jaf-ref-item" id="<?= e($termId) ?>" data-cat="<?= e($cat) ?>" data-text="<?= e(strtolower(($t['term'] ?? '') . ' ' . ($t['definition'] ?? '') . ' ' . $cat)) ?>">
          <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;flex-wrap:wrap;">
            <div>
              <span class="badge"><?= e($cat) ?></span>
              <span class="mono" style="font-size:12px;color:var(--muted);margin-left:6px;"><?= e($t['era'] ?? '') ?></span>
              <a class="mono" style="font-size:11px;color:var(--muted);margin-left:6px;" href="#<?= e($termId) ?>">#</a>
            </div>
            <?php if (!empty($t['fredwiki_slug'])): ?>
              <a style="font-size:12.5px;" href="https://wiki.everythingisnamedfred.com/<?= e($t['fredwiki_slug']) ?>" target="_blank" rel="noopener">FredWiki: <?= e(str_replace('_', ' ', (string)$t['fredwiki_slug'])) ?> ↗</a>
            <?php endif; ?>
          </div>
          <h3 style="margin:6px 0 6px;font-size:18px;"><?= e($t['term'] ?? '') ?></h3>
          <p style="font-size:14.5px;margin:0 0 8px;"><?= e($t['definition'] ?? '') ?></p>
          <div style="font-size:12.5px;color:var(--muted);">
            <strong>Source Literature:</strong>
            <?php foreach ($t['supporting_dois'] ?? [] as $idx => $doi):
              $rec = jaf_find_by_doi((string)$doi);
            ?>
              <?= $idx > 0 ? ' · ' : '' ?>
              <?php if ($rec): ?>
                <a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a> (<a class="mono" href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a>)
              <?php else: ?>
                <a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="panel" id="methodologies">
      <span class="eyebrow">Empirical &amp; Operational Standards</span>
      <h2 style="margin-top:4px;">Key Methodologies of Applied Fredology</h2>
      <?php foreach ($methodologies as $m): ?>
      <div class="article-item">
        <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;">
          <h3 style="margin:0;font-size:17.5px;"><?= e($m['name'] ?? '') ?></h3>
          <span class="mono" style="font-size:12px;color:var(--muted);">Established <?= e($m['origin_era'] ?? '') ?></span>
        </div>
        <p style="font-size:14.5px;margin:6px 0 8px;"><?= e($m['description'] ?? '') ?></p>
        <div style="font-size:12.5px;color:var(--muted);margin-bottom:4px;">
          <strong>Principal Investigators:</strong>
          <?php foreach ($m['principal_scholars'] ?? [] as $idx => $ss):
            $sc = jaf_find_scholar((string)$ss);
            if (!$sc) continue;
          ?>
            <?= $idx > 0 ? ' · ' : '' ?><a href="/scholar/<?= e($sc['slug']) ?>"><?= e($sc['name']) ?></a>
          <?php endforeach; ?>
        </div>
        <div style="font-size:12.5px;color:var(--muted);">
          <strong>Anchor Papers:</strong>
          <?php foreach ($m['anchor_dois'] ?? [] as $idx => $doi): ?>
            <?= $idx > 0 ? ' · ' : '' ?><a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </section>

    <section class="panel" id="theories">
      <span class="eyebrow">Theoretical &amp; Jurisdictional Doctrines</span>
      <h2 style="margin-top:4px;">Landmark Theories</h2>
      <?php foreach ($theories as $th): ?>
      <div class="article-item">
        <h3 style="margin:0 0 5px;font-size:17.5px;"><?= e($th['name'] ?? '') ?></h3>
        <p style="font-size:14.5px;margin:0 0 7px;"><?= e($th['summary'] ?? '') ?></p>
        <div style="font-size:12.5px;color:var(--muted);">
          <strong>Foundational DOIs:</strong>
          <?php foreach ($th['anchor_dois'] ?? [] as $idx => $doi):
            $rec = jaf_find_by_doi((string)$doi);
          ?>
            <?= $idx > 0 ? ' · ' : '' ?>
            <?php if ($rec): ?>
              <a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a> [<a class="mono" href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a>]
            <?php else: ?>
              <a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </section>

    <section class="panel" id="consensus">
      <span class="eyebrow">Chronological Compacts (1978–2023)</span>
      <h2 style="margin-top:4px;">Timeline of Consensus Statements</h2>
      <table class="data-table" style="margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:10%;">Year</th>
            <th style="width:32%;">Consensus Instrument</th>
            <th>Summary &amp; Primary Record</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($consensus as $cs): ?>
          <tr>
            <td><strong><?= (int)$cs['year'] ?></strong></td>
            <td><strong><?= e($cs['title'] ?? '') ?></strong><br><span style="font-size:12px;color:var(--muted);"><?= e($cs['venue'] ?? '') ?></span></td>
            <td style="font-size:13.5px;"><?= e($cs['summary'] ?? '') ?> <span class="mono" style="font-size:11.5px;">[<a href="/doi/<?= e($cs['doi'] ?? '') ?>"><?= e($cs['doi'] ?? '') ?></a>]</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>

    <section class="panel" id="reforms">
      <span class="eyebrow">Institutional &amp; Statutory Record</span>
      <h2 style="margin-top:4px;">Registry of Significant Reforms (1986–2018)</h2>
      <table class="data-table" style="margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:9%;">Year</th>
            <th style="width:24%;">Instrument</th>
            <th>Enactment &amp; Authority</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reforms as $rf):
            $ri = jaf_find_institution((string)($rf['institution'] ?? ''));
          ?>
          <tr>
            <td><strong><?= (int)$rf['year'] ?></strong></td>
            <td>
              <strong><?= e($rf['code'] ?? '') ?></strong>
              <?php if ($ri): ?><br><a style="font-size:12px;" href="/institution/<?= e($ri['slug']) ?>"><?= e($ri['name']) ?></a><?php endif; ?>
            </td>
            <td style="font-size:13.5px;"><?= e($rf['summary'] ?? '') ?> <span class="mono" style="font-size:11.5px;">[<a href="/doi/<?= e($rf['doi'] ?? '') ?>"><?= e($rf['doi']) ?></a>]</span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>

    <?php if (!empty($lost)):
      $partialPapers = $lost['partially_preserved_papers'] ?? [];
      $fragConfs = $lost['fragmentary_conference_presentations'] ?? [];
      $lostMemos = $lost['lost_memorandum'] ?? [];
      $dispApps = $lost['disputed_appendix'] ?? [];
      $lostTotal = count($partialPapers) + count($fragConfs) + count($lostMemos) + count($dispApps);
    ?>
    <section class="panel" id="lost-and-fragmentary">
      <span class="eyebrow">Fred Monograph Archives · Provenance &amp; Collation Inventory (<?= $lostTotal ?> Items)</span>
      <h2 style="margin-top:4px;">Lost &amp; Fragmentary Works</h2>
      <p style="font-size:14.5px;margin:0 0 14px;color:var(--muted);"><?= e($lost['overview'] ?? '') ?></p>

      <?php
        $renderEntry = static function (array $item, string $kindLabel): void {
          $doi = (string)($item['doi'] ?? '');
          $rec = $doi !== '' ? jaf_find_by_doi($doi) : null;
          $confId = (string)($item['conference_id'] ?? '');
      ?>
      <div class="article-item">
        <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;flex-wrap:wrap;">
          <div>
            <span class="badge"><?= e($kindLabel) ?></span>
            <span class="mono" style="font-size:12px;color:var(--muted);margin-left:6px;"><?= e($item['archival_ref'] ?? '') ?> · <?= (int)($item['year'] ?? 0) ?></span>
          </div>
          <span style="font-size:12px;color:var(--muted);"><strong>Status:</strong> <?= e($item['preservation_status'] ?? '') ?></span>
        </div>
        <h3 style="margin:6px 0 6px;font-size:17.5px;">
          <?php if ($rec): ?>
            <a href="/article/<?= e($rec['slug']) ?>"><?= e($item['title'] ?? '') ?></a>
          <?php elseif ($confId !== ''): ?>
            <a href="/conferences#<?= e($confId) ?>"><?= e($item['title'] ?? '') ?></a>
          <?php else: ?>
            <?= e($item['title'] ?? '') ?>
          <?php endif; ?>
        </h3>
        <p style="font-size:14px;margin:0 0 6px;"><strong>Historical Background:</strong> <?= e($item['historical_background'] ?? '') ?></p>
        <p style="font-size:14px;margin:0 0 8px;"><strong>Archival Notes:</strong> <?= e($item['archival_notes'] ?? '') ?></p>

        <?php if (!empty($item['related_scholars'])): ?>
        <div style="font-size:12.5px;color:var(--muted);margin-bottom:4px;">
          <strong>Related Scholars:</strong>
          <?php foreach ($item['related_scholars'] as $idx => $ss):
            $sc = jaf_find_scholar((string)$ss);
            if (!$sc) continue;
          ?>
            <?= $idx > 0 ? ' · ' : '' ?><a href="/scholar/<?= e($sc['slug']) ?>"><?= e($sc['name']) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($item['known_references']) || $rec): ?>
        <div style="font-size:12.5px;color:var(--muted);margin-bottom:4px;">
          <strong>Known JAF References:</strong>
          <?php if ($rec): ?>
            <a class="mono" href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a> (Primary Record)
            <?php if (!empty($item['known_references'])): ?> · <?php endif; ?>
          <?php endif; ?>
          <?php foreach ($item['known_references'] ?? [] as $ridx => $rd): ?>
            <?= $ridx > 0 ? ' · ' : '' ?><a class="mono" href="/doi/<?= e($rd) ?>"><?= e($rd) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($item['fredwiki_links'])): ?>
        <div style="font-size:12.5px;color:var(--muted);">
          <strong>Related FredWiki Entries:</strong>
          <?php foreach ($item['fredwiki_links'] as $fidx => $fw): ?>
            <?= $fidx > 0 ? ' · ' : '' ?><a href="https://wiki.everythingisnamedfred.com/<?= e($fw['slug']) ?>" target="_blank" rel="noopener"><?= e($fw['title']) ?> ↗</a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php
        };
      ?>

      <?php if (!empty($partialPapers)): ?>
        <h3 style="margin-top:8px;">Category I — Partially Preserved Papers (<?= count($partialPapers) ?>)</h3>
        <?php foreach ($partialPapers as $p) $renderEntry($p, 'Partially Preserved Paper'); ?>
      <?php endif; ?>

      <?php if (!empty($fragConfs)): ?>
        <h3 style="margin-top:16px;">Category II — Lost &amp; Fragmentary Conference Materials (<?= count($fragConfs) ?>)</h3>
        <?php foreach ($fragConfs as $fc) $renderEntry($fc, 'Fragmentary Presentation'); ?>
      <?php endif; ?>

      <?php if (!empty($lostMemos)): ?>
        <h3 style="margin-top:16px;">Category III — Lost Administrative Memorandum (<?= count($lostMemos) ?>)</h3>
        <?php foreach ($lostMemos as $lm) $renderEntry($lm, 'Lost Memorandum'); ?>
      <?php endif; ?>

      <?php if (!empty($dispApps)): ?>
        <h3 style="margin-top:16px;">Category IV — Disputed Archival Appendix (<?= count($dispApps) ?>)</h3>
        <?php foreach ($dispApps as $da) $renderEntry($da, 'Disputed Appendix'); ?>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Reference Sections</span>
      <ul class="meta-list">
        <li><a href="#dictionary"><strong>Dictionary &amp; Glossary</strong></a><br><span style="font-size:12px;color:var(--muted);"><?= count($terms) ?> canonical entries</span></li>
        <li><a href="#methodologies"><strong>Key Methodologies</strong></a><br><span style="font-size:12px;color:var(--muted);"><?= count($methodologies) ?> operational frameworks</span></li>
        <li><a href="#theories"><strong>Landmark Theories</strong></a><br><span style="font-size:12px;color:var(--muted);"><?= count($theories) ?> formal doctrines</span></li>
        <li><a href="#consensus"><strong>Consensus Timeline</strong></a><br><span style="font-size:12px;color:var(--muted);"><?= count($consensus) ?> historical statements</span></li>
        <li><a href="#reforms"><strong>Registry of Reforms</strong></a><br><span style="font-size:12px;color:var(--muted);"><?= count($reforms) ?> statutory benchmarks</span></li>
        <li><a href="#lost-and-fragmentary"><strong>Lost &amp; Fragmentary Works</strong></a><br><span style="font-size:12px;color:var(--muted);"><?= $lostTotal ?? 7 ?> attested archival records</span></li>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Related Compendia</span>
      <p style="font-size:13.5px;margin:0 0 10px;">Explore curated collections, historical feuds, schools of thought, and conferring bodies across the discipline.</p>
      <a class="btn" href="/special-editions">Special Editions (7) →</a>
      <a class="btn" href="/canons" style="margin-top:6px;">Curated &amp; Bureaucratic Canons →</a>
      <a class="btn" href="/debates" style="margin-top:6px;">Guide to Major Debates →</a>
      <a class="btn" href="/genealogy" style="margin-top:6px;">Survey of Schools &amp; Lineages →</a>
      <a class="btn" href="/institutions" style="margin-top:6px;">Important Institutions →</a>
    </div>
  </aside>
</div>

<script>
(function(){
  const input = document.getElementById('jafRefFilter');
  const cat = document.getElementById('jafRefCat');
  const items = document.querySelectorAll('.jaf-ref-item');
  function apply(){
    const q = (input.value || '').trim().toLowerCase();
    const c = cat.value || '';
    items.forEach(function(el){
      const okQ = !q || el.dataset.text.indexOf(q) !== -1;
      const okC = !c || el.dataset.cat === c;
      el.style.display = (okQ && okC) ? '' : 'none';
    });
  }
  if (input && cat) {
    input.addEventListener('input', apply);
    cat.addEventListener('change', apply);
  }
})();
</script>
<?php
jaf_footer();
