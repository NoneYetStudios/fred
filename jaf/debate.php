<?php
// jaf/debate.php — Detailed Scholarly Feud, Rivalry Timeline & Turning Points Page.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$id = trim((string)($_GET['id'] ?? ''));
$deb = jaf_find_debate($id);

if (!$deb) {
    http_response_code(404);
    jaf_header('Debate Not Found', 'debates');
    echo '<div class="panel"><h1>Debate Dossier Not Found</h1><p>No scholarly debate matching <span class="mono">' . e($id) . '</span> was located.</p><p><a class="btn" href="/debates">Browse All Debates</a></p></div>';
    jaf_footer();
    exit;
}

$confsById = [];
foreach (jaf_conferences() as $cf) {
    $confsById[$cf['id']] = $cf;
}

jaf_header((string)$deb['title'], 'debates');
$exch = jaf_debate_exchange((string)$deb['id']);
?>
<span class="eyebrow">Scholarly Feud &amp; Methodological Rivalry · <?= e($deb['era']) ?></span>
<h1><?= e($deb['title']) ?></h1>
<div style="margin-bottom:16px;"><span class="badge"><?= e($deb['status']) ?></span></div>
<p class="lead"><?= e($deb['summary']) ?></p>

<div class="layout-article">
  <div>
    <?php if (!empty($deb['turning_points'])): ?>
    <div class="panel">
      <span class="eyebrow">Chronological Escalation &amp; Resolutions</span>
      <h2 style="margin-top:0;">Key Turning Points</h2>
      <table class="data-table" style="margin-bottom:0;">
        <thead>
          <tr>
            <th style="width:11%;">Year</th>
            <th>Turning Point</th>
            <th style="width:27%;">Primary Publication</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($deb['turning_points'] as $tp):
            $rec = jaf_find_by_doi((string)($tp['doi'] ?? ''));
          ?>
          <tr>
            <td><strong><?= (int)$tp['year'] ?></strong></td>
            <td><?= e($tp['event']) ?></td>
            <td>
              <?php if ($rec): ?>
                <a href="/article/<?= e($rec['slug']) ?>" style="font-size:13px;"><?= e($rec['title']) ?></a><br>
              <?php endif; ?>
              <a class="mono" style="font-size:11.5px;" href="/doi/<?= e($tp['doi']) ?>"><?= e($tp['doi']) ?></a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <?php if (!empty($exch['steps'])): ?>
    <div class="panel">
      <span class="eyebrow">The Published Exchange</span>
      <h2 style="margin-top:0;">Argument, Response &amp; Reassessment</h2>
      <ol class="exchange-list">
        <?php foreach ($exch['steps'] as $st): ?>
        <li>
          <span class="ex-role"><?= e((string)$st['role']) ?></span>
          <?= jaf_rel_link((string)$st['doi']) ?>
          <br><span class="ex-note"><?= e((string)$st['note']) ?> <em>Basis: <?= e((string)$st['evidence']) ?>.</em></span>
        </li>
        <?php endforeach; ?>
      </ol>
      <?php if (!empty($exch['gaps'])): ?>
      <h3 style="font-size:15px;margin:14px 0 6px;">What the record does not contain</h3>
      <ul style="margin:0 0 0 18px;padding:0;font-size:14px;">
        <?php foreach ($exch['gaps'] as $gp): ?><li><?= e((string)$gp) ?></li><?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
    <style>
      .exchange-list{margin:0;padding:0 0 0 22px;}
      .exchange-list li{margin:0 0 12px;font-size:14px;}
      .ex-role{display:inline-block;min-width:150px;font-size:11.5px;letter-spacing:.03em;text-transform:uppercase;color:var(--muted);}
      .ex-note{font-size:13px;color:var(--muted);}
      .cons-class{font-size:11.5px;letter-spacing:.03em;text-transform:uppercase;color:var(--accent);}
      @media (max-width:560px){.ex-role{display:block;min-width:0;}}
    </style>
    <?php endif; ?>

    <div class="panel">
      <span class="eyebrow">Competing Positions &amp; Evidence</span>
      <h2 style="margin-top:0;">Rival Schools</h2>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;">
        <?php foreach ($deb['positions'] ?? [] as $pos): ?>
        <div class="panel-muted" style="margin-bottom:0;">
          <h3 style="margin-top:0;font-size:16px;color:var(--accent);"><?= e($pos['school']) ?></h3>
          <p style="font-size:14px;margin:0 0 10px;"><?= e($pos['claim']) ?></p>
          <strong style="font-size:12.5px;">Supporting Literature:</strong>
          <ul style="margin:5px 0 0 16px;padding:0;font-size:13px;">
            <?php foreach ($pos['dois'] ?? [] as $doi):
              $rec = jaf_find_by_doi((string)$doi);
            ?>
            <li style="margin-bottom:4px;">
              <?php if ($rec): ?>
                <a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a>
                <span class="mono" style="font-size:11.5px;color:var(--muted);">(<a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a>, <?= (int)$rec['year'] ?>)</span>
              <?php else: ?>
                <a class="mono" href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a>
              <?php endif; ?>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!empty($deb['conference_confrontations'])): ?>
    <div class="panel">
      <span class="eyebrow">Public Arenas</span>
      <h2 style="margin-top:0;">Conference Confrontations</h2>
      <?php foreach ($deb['conference_confrontations'] as $cc):
        $cf = $confsById[$cc['conference_id']] ?? null;
      ?>
      <div class="panel-muted" style="margin-bottom:10px;">
        <?php if ($cf): ?>
          <strong><a href="/conferences#<?= e($cf['id']) ?>"><?= (int)$cf['year'] ?> — <?= e($cf['title']) ?></a></strong><br>
        <?php endif; ?>
        <span style="font-size:14px;"><?= e($cc['summary']) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($exch['consequences'])): ?>
    <div class="panel">
      <span class="eyebrow">Consequences</span>
      <h2 style="margin-top:0;">Outcomes, Interpretations &amp; Open Questions</h2>
      <?php foreach (['Established outcome', 'Documented interpretation', 'Retrospective assessment', 'Unresolved'] as $cls):
        $items = array_values(array_filter($exch['consequences'], static fn($x) => ($x['class'] ?? '') === $cls));
        if (!$items) continue; ?>
      <h3 class="cons-class" style="margin:12px 0 4px;"><?= e($cls) ?></h3>
      <ul style="margin:0 0 4px 18px;padding:0;font-size:14px;">
        <?php foreach ($items as $it): ?>
        <li style="margin-bottom:5px;"><?= e((string)$it['text']) ?>
          <?php foreach ($it['dois'] ?? [] as $cd): ?> <a class="mono" style="font-size:11.5px;" href="/doi/<?= e((string)$cd) ?>"><?= e((string)$cd) ?></a><?php endforeach; ?>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($deb['outcome_and_legacy'])): ?>
    <div class="panel">
      <span class="eyebrow">Institutional Resolution</span>
      <h2 style="margin-top:0;">Outcome &amp; Legacy</h2>
      <p style="font-size:15px;margin:0;"><?= e($deb['outcome_and_legacy']) ?></p>
    </div>
    <?php endif; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Key Participants</span>
      <ul class="meta-list">
        <?php foreach ($deb['participant_slugs'] ?? [] as $scSlug):
          $sc = jaf_find_scholar((string)$scSlug);
          if (!$sc) continue;
        ?>
        <li>
          <a href="/scholar/<?= e($sc['slug']) ?>"><strong><?= e($sc['name']) ?></strong></a><br>
          <span style="font-size:12px;color:var(--muted);"><?= e($sc['school_of_thought'] ?? '') ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <?php if (!empty($deb['institution_slugs'])): ?>
    <div class="panel">
      <span class="eyebrow">Involved Institutions</span>
      <ul class="meta-list">
        <?php foreach ($deb['institution_slugs'] as $isl):
          $inst = jaf_find_institution((string)$isl);
          if (!$inst) continue;
        ?>
        <li><a href="/institution/<?= e($inst['slug']) ?>"><?= e($inst['name']) ?> →</a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <?php if (!empty($deb['fredwiki_links'])): ?>
    <div class="panel-muted">
      <span class="eyebrow">Canonical Context (FredWiki)</span>
      <ul class="meta-list">
        <?php foreach ($deb['fredwiki_links'] as $fw): ?>
        <li><a href="https://wiki.everythingisnamedfred.com/<?= e($fw['slug']) ?>" target="_blank" rel="noopener"><?= e($fw['title']) ?> ↗</a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>

    <p><a class="btn" href="/debates">← All Scholarly Debates</a></p>
  </aside>
</div>
<?php
jaf_footer();
