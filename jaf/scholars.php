<?php
// jaf/scholars.php — Directory of Influential Contributors, Editors & Debate Protagonists.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$allScholars = jaf_scholars();
$roleFilter = trim((string)($_GET['role'] ?? ''));
$schoolFilter = trim((string)($_GET['school'] ?? ''));
$sortBy = trim((string)($_GET['sort'] ?? 'citations'));

$enriched = [];
$rolesSet = [];
$schoolsSet = [];

foreach ($allScholars as $s) {
    foreach ($s['roles'] ?? [] as $rl) {
        $rolesSet[$rl] = true;
    }
    if (!empty($s['school_of_thought'])) {
        $schoolsSet[$s['school_of_thought']] = true;
    }
    $metrics = jaf_scholar_metrics($s);
    $enriched[] = [
        'scholar' => $s,
        'metrics' => $metrics,
    ];
}

$rolesList = array_keys($rolesSet);
sort($rolesList);
$schoolsList = array_keys($schoolsSet);
sort($schoolsList);

$filtered = array_values(array_filter($enriched, static function (array $row) use ($roleFilter, $schoolFilter): bool {
    $s = $row['scholar'];
    if ($roleFilter !== '' && !in_array($roleFilter, $s['roles'] ?? [], true)) {
        return false;
    }
    if ($schoolFilter !== '' && ($s['school_of_thought'] ?? '') !== $schoolFilter) {
        return false;
    }
    return true;
}));

usort($filtered, static function (array $a, array $b) use ($sortBy): int {
    $ma = $a['metrics'];
    $mb = $b['metrics'];
    if ($sortBy === 'tier1') {
        $cmp = ($mb['tier_counts'][1] ?? 0) <=> ($ma['tier_counts'][1] ?? 0);
        if ($cmp !== 0) return $cmp;
    } elseif ($sortBy === 'papers') {
        $cmp = $mb['total_papers'] <=> $ma['total_papers'];
        if ($cmp !== 0) return $cmp;
    }
    $cmp = $mb['total_citations'] <=> $ma['total_citations'];
    if ($cmp !== 0) return $cmp;
    return $mb['total_papers'] <=> $ma['total_papers'];
});

jaf_header('Scholars & Contributors (1978–2026)', 'scholars');
?>
<span class="eyebrow">Academic Community · 49-Year Scholarly Registry</span>
<h1>Scholars of Applied Fredology</h1>
<p class="lead">Profiles of the founding theorists, Editors-in-Chief, archival custodians, geodesists, demographers, and controversy protagonists whose publications, collaborations, and methodological disagreements define the <em>Journal of Applied Fredology</em> (1978–2026).</p>

<div class="panel-muted" style="margin-bottom:24px;">
  <form method="get" action="/scholars" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
    <div>
      <label class="meta-label" for="role">Role</label>
      <select name="role" id="role" style="padding:6px 10px;border:1px solid #c8c2b6;background:#fff;font-size:13.5px;">
        <option value="">All Roles</option>
        <?php foreach ($rolesList as $rl): ?>
          <option value="<?= e($rl) ?>" <?= $roleFilter === $rl ? 'selected' : '' ?>><?= e($rl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="meta-label" for="school">School of Thought</label>
      <select name="school" id="school" style="padding:6px 10px;border:1px solid #c8c2b6;background:#fff;font-size:13.5px;max-width:290px;">
        <option value="">All Schools</option>
        <?php foreach ($schoolsList as $sc): ?>
          <option value="<?= e($sc) ?>" <?= $schoolFilter === $sc ? 'selected' : '' ?>><?= e($sc) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="meta-label" for="sort">Sort Order</label>
      <select name="sort" id="sort" style="padding:6px 10px;border:1px solid #c8c2b6;background:#fff;font-size:13.5px;">
        <option value="citations" <?= $sortBy === 'citations' ? 'selected' : '' ?>>Most Cited</option>
        <option value="tier1" <?= $sortBy === 'tier1' ? 'selected' : '' ?>>Tier 1 Full Papers</option>
        <option value="papers" <?= $sortBy === 'papers' ? 'selected' : '' ?>>Total Publications</option>
      </select>
    </div>
    <button class="btn btn-primary" type="submit">Apply Filters</button>
    <?php if ($roleFilter !== '' || $schoolFilter !== '' || $sortBy !== 'citations'): ?>
      <a class="btn" href="/scholars">Reset</a>
    <?php endif; ?>
  </form>
</div>

<div class="layout-2col">
  <div>
    <?php if (empty($filtered)): ?>
      <div class="panel"><p style="margin:0;">No profiled scholars match the selected role or school filter.</p></div>
    <?php endif; ?>
    <?php foreach ($filtered as $row):
      $s = $row['scholar'];
      $m = $row['metrics'];
      $span = ($m['min_year'] && $m['max_year']) ? ($m['min_year'] . '–' . $m['max_year']) : $s['era_active'];
    ?>
    <article class="panel" style="margin-bottom:18px;">
      <div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap;margin-bottom:4px;">
        <span class="eyebrow" style="margin-bottom:0;"><?= e($s['school_of_thought'] ?? '') ?></span>
        <span style="font-size:12.5px;color:var(--muted);">Active JAF Record: <?= e($span) ?></span>
      </div>
      <h2 style="margin:4px 0 6px;border-bottom:none;padding-bottom:0;">
        <a href="/scholar/<?= e($s['slug']) ?>"><?= e($s['name']) ?></a>
        <?php if (!empty($s['fredwiki_slug'])): ?>
          <a href="https://wiki.everythingisnamedfred.com/<?= e($s['fredwiki_slug']) ?>" target="_blank" rel="noopener" style="font-family:var(--sans);font-size:12px;font-weight:600;margin-left:6px;">[FredWiki ↗]</a>
        <?php endif; ?>
      </h2>
      <div style="font-size:13.5px;color:var(--muted);margin-bottom:8px;"><?= e($s['primary_affiliation'] ?? '') ?></div>
      <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;">
        <?php foreach ($s['roles'] ?? [] as $rl): ?>
          <span class="badge"><?= e($rl) ?></span>
        <?php endforeach; ?>
        <span class="badge badge-tier-1"><?= (int)($m['tier_counts'][1] ?? 0) ?> Full Papers</span>
        <span class="badge badge-tier-2"><?= (int)($m['tier_counts'][2] ?? 0) ?> Ext. Abstracts</span>
        <span class="badge"><?= (int)$m['total_papers'] ?> Total · <?= (int)$m['total_citations'] ?> Citations</span>
      </div>
      <p style="font-size:14.5px;margin:0 0 12px;"><?= e($s['biography']) ?></p>
      <div class="actions-row">
        <a class="btn btn-primary" href="/scholar/<?= e($s['slug']) ?>">Open Scholar Dossier &amp; Timeline →</a>
        <?php if (!empty($s['editorial_service'])): ?>
          <a class="btn" href="/history">Editorial Succession</a>
        <?php endif; ?>
        <?php if (!empty($s['debate_ids'])): ?>
          <a class="btn" href="/debates#<?= e($s['debate_ids'][0]) ?>">Associated Debate</a>
        <?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Directory Coverage</span>
      <ul class="meta-list">
        <li><span class="meta-label">Profiled Scholars</span><?= count($allScholars) ?> foundational theorists, editors, archivists, engineers &amp; critics</li>
        <li><span class="meta-label">Citation Accounting</span>Counts aggregate incoming JAF references across all published works (inclusive of historical titles such as <em>Fred Halloway</em> / <em>Director Fred Halloway</em>)</li>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Explore By Dimension</span>
      <ul class="meta-list">
        <li><a href="/reputation#editors">Influential Editors-in-Chief →</a></li>
        <li><a href="/reputation#most-cited">Most Cited Papers →</a></li>
        <li><a href="/discipline-history#schools">Schools of Thought →</a></li>
        <li><a href="/conferences">Conference Keynotes →</a></li>
      </ul>
    </div>
  </aside>
</div>
<?php
jaf_footer();
