<?php
// jaf/conferences.php — International Fredology Conferences and Symposia Archive (1978–2026).

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$conferences = array_reverse(jaf_conferences());
$debatesById = [];
foreach (jaf_debates() as $db) {
    $debatesById[$db['id']] = $db;
}

jaf_header('Conferences & Symposia (1978–2026)', 'conferences');
?>
<span class="eyebrow">Scholarly Gatherings &amp; Proceedings Archive · 1978–2026</span>
<h1>International Fredology Conferences &amp; Symposia</h1>
<p class="lead">From the inaugural 1978 Fredological Calibration Colloquium and the 1987 International Fredology Conference in Geneva and Uppsala through the 2026 Forty-Ninth Volume Congress, formal assemblies have produced the consensus statements, resolutions, and procedural reforms archived in the <em>Journal of Applied Fredology</em>.</p>
<p style="font-size:13.5px;color:var(--muted);margin:0 0 18px;"><em>Editorial Scope Note:</em> This archive catalogs major plenary assemblies and constitutional symposia generating ratified consensus texts or procedural reforms; routine annual regional committee workshops are indexed directly within institutional quarterly volumes.</p>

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
        <?php if (!empty($conf['keynote_speaker_slug'])):
          $ks = jaf_find_scholar((string)$conf['keynote_speaker_slug']);
          if ($ks): ?>
            (<a href="/scholar/<?= e($ks['slug']) ?>">Speaker Profile →</a>)
          <?php endif;
        endif; ?>
      </p>

      <?php if (!empty($conf['proceedings_summary'])): ?>
      <p style="font-size:15px;margin:0 0 12px;"><?= e($conf['proceedings_summary']) ?></p>
      <?php endif; ?>

      <div class="panel-muted" style="margin-bottom:12px;">
        <div style="font-size:14px;margin-bottom:6px;"><strong>Consensus Outcome:</strong> <?= e($conf['consensus_statement']) ?></div>
        <div style="font-size:14px;margin-bottom:<?= !empty($conf['historical_significance']) ? '6px' : '0' ?>;"><strong>Disputed Floor Presentation:</strong> <?= e($conf['notable_controversy']) ?></div>
        <?php if (!empty($conf['historical_significance'])): ?>
          <div style="font-size:14px;"><strong>Historical Significance:</strong> <?= e($conf['historical_significance']) ?></div>
        <?php endif; ?>
      </div>

      <?php if (!empty($conf['resolutions'])): ?>
      <div style="font-size:14px;margin-bottom:12px;">
        <strong>Adopted Resolutions:</strong>
        <ul style="margin:5px 0 0 18px;padding:0;">
          <?php foreach ($conf['resolutions'] as $res): ?>
            <li style="margin-bottom:3px;"><?= e($res) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <?php if (!empty($conf['key_presentations'])): ?>
      <div style="font-size:13.5px;margin-bottom:12px;">
        <strong>Key Floor Presentations:</strong>
        <ul style="margin:6px 0 0 18px;padding:0;">
          <?php foreach ($conf['key_presentations'] as $kp):
            $kpRec = !empty($kp['paper_doi']) ? jaf_find_by_doi((string)$kp['paper_doi']) : null;
          ?>
            <li style="margin-bottom:5px;">
              <strong><?= e($kp['title'] ?? '') ?></strong>
              — <?php if (!empty($kp['presenter_slug']) && jaf_find_scholar((string)$kp['presenter_slug'])): ?>
                <a href="/scholar/<?= e($kp['presenter_slug']) ?>"><?= e($kp['presenter'] ?? '') ?></a>
              <?php else: ?>
                <?= e($kp['presenter'] ?? '') ?>
              <?php endif; ?>:
              <span style="color:var(--muted);"><?= e($kp['summary'] ?? '') ?></span>
              <?php if ($kpRec): ?>
                <span class="mono" style="font-size:11.5px;">[<a href="/doi/<?= e($kpRec['doi']) ?>"><?= e($kpRec['doi']) ?></a>]</span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <?php if (!empty($conf['resulting_reforms']) || !empty($conf['resulting_debates'])): ?>
      <div class="panel-muted" style="margin-bottom:12px;">
        <?php if (!empty($conf['resulting_reforms'])): ?>
        <div style="font-size:13.5px;margin-bottom:<?= !empty($conf['resulting_debates']) ? '8px' : '0' ?>;">
          <strong>Resulting Institutional &amp; Methodological Reforms:</strong>
          <ul style="margin:4px 0 0 18px;padding:0;">
            <?php foreach ($conf['resulting_reforms'] as $rf): ?>
              <li style="margin-bottom:2px;"><?= e($rf) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>
        <?php if (!empty($conf['resulting_debates'])): ?>
        <div style="font-size:13.5px;">
          <strong>Subsequent Scholarly Debates:</strong> <?= e(implode(' ', $conf['resulting_debates'])) ?>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <div style="font-size:13.5px;margin-bottom:10px;">
        <strong>Published Proceedings &amp; Supporting JAF Literature:</strong>
        <ul style="margin:6px 0 0 18px;padding:0;">
          <?php foreach ($conf['proceedings_dois'] ?? [] as $doi): ?>
            <?php $rec = jaf_find_by_doi((string)$doi); ?>
            <li style="margin-bottom:4px;">
              <?php if ($rec):
                $rt = jaf_resolve_tier($rec);
              ?>
                <span class="badge <?= e(jaf_tier_badge_class($rt)) ?>" style="font-size:10px;padding:1px 6px;"><?= e(jaf_tier_label($rt)) ?></span>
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

      <?php if (!empty($conf['downstream_papers'])): ?>
      <div style="font-size:13px;margin-bottom:10px;">
        <strong>Downstream Literature Generated After Conference:</strong>
        <?php foreach ($conf['downstream_papers'] as $didx => $ddoi):
          $drec = jaf_find_by_doi((string)$ddoi);
        ?>
          <?= $didx > 0 ? ' · ' : '' ?>
          <?php if ($drec): ?>
            <a href="/article/<?= e($drec['slug']) ?>"><?= e($drec['title']) ?></a> (<span class="mono" style="font-size:11.5px;"><a href="/doi/<?= e($drec['doi']) ?>"><?= e($drec['doi']) ?></a></span>)
          <?php else: ?>
            <a class="mono" href="/doi/<?= e($ddoi) ?>"><?= e($ddoi) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($conf['fragmentary_presentations'])): ?>
      <div class="panel-muted" style="margin-bottom:10px;border-left:3px solid var(--accent);font-size:13px;">
        <strong>Fragmentary / Unarchived Floor Presentations:</strong>
        <ul style="margin:4px 0 0 18px;padding:0;">
          <?php foreach ($conf['fragmentary_presentations'] as $fp): ?>
            <li style="margin-bottom:4px;">
              <strong><?= e($fp['title'] ?? '') ?></strong>
              <?php if (!empty($fp['presenter_slug']) && jaf_find_scholar((string)$fp['presenter_slug'])): ?>
                — <a href="/scholar/<?= e($fp['presenter_slug']) ?>"><?= e($fp['presenter'] ?? '') ?></a>
              <?php endif; ?>
              <span class="mono" style="color:var(--muted);">[<?= e($fp['archival_ref'] ?? '') ?> · <?= e($fp['preservation_status'] ?? '') ?>]</span>:
              <?= e($fp['summary'] ?? '') ?>
              <a href="/reference#lost-and-fragmentary">Archival Entry →</a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <?php if (!empty($conf['participating_scholars'])): ?>
      <div style="font-size:13px;color:var(--muted);margin-bottom:8px;">
        <strong>Participating Scholars:</strong>
        <?php foreach ($conf['participating_scholars'] as $idx => $ps):
          $psObj = jaf_find_scholar((string)$ps);
          if (!$psObj) continue;
        ?>
          <?= $idx > 0 ? ' · ' : '' ?><a href="/scholar/<?= e($psObj['slug']) ?>"><?= e($psObj['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if (!empty($conf['related_debates'])): ?>
      <div style="font-size:13px;color:var(--muted);margin-bottom:8px;">
        <strong>Connected Debates:</strong>
        <?php foreach ($conf['related_debates'] as $idx => $did):
          if (!isset($debatesById[$did])) continue;
        ?>
          <?= $idx > 0 ? ' · ' : '' ?><a href="/debates#<?= e($did) ?>"><?= e($debatesById[$did]['title']) ?> →</a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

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
      <span class="eyebrow">Chronological Index (<?= count($conferences) ?>)</span>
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
      <p style="font-size:13.5px;margin:0 0 10px;">Proceedings papers cited on this page are archived permanently in the Fred Monograph Archives and linked directly from scholar profiles and FredWiki institutional entries.</p>
      <a class="btn" href="/scholars">Scholars Directory →</a>
      <a class="btn" href="/discipline-history" style="margin-top:6px;">History of Fredology →</a>
      <a class="btn" href="/debates" style="margin-top:6px;">Scholarly Debates →</a>
      <a class="btn" href="/reputation" style="margin-top:6px;">Scholarly Reputation →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
