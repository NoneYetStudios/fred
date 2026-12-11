<?php
// jaf/facsimile.php — Digitized Historical Print Facsimile Presentation View (Pre-2005 Volumes).

declare(strict_types=1);

require_once __DIR__ . '/lib/jaf.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$article = jaf_find_by_slug($slug);

if (!$article || !jaf_has_facsimile($article)) {
    http_response_code(404);
    require_once __DIR__ . '/lib/layout.php';
    jaf_header('Archival Facsimile Unavailable', 'archive');
    echo '<div class="panel"><h1>Archival Facsimile Unavailable</h1><p>Digitized print facsimiles are maintained for bound historical volumes 1–27 (1978–2004). <a href="/archive">Browse the Journal Archive →</a></p></div>';
    jaf_footer();
    exit;
}

$fac = $article['archival_facsimile'];
$isRetracted = ($article['status'] ?? '') === 'retracted';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Archival Facsimile — <?= e($article['title']) ?> — Journal of Applied Fredology</title>
<link rel="icon" type="image/svg+xml" href="/favicon.svg">
<style>
  *{box-sizing:border-box}
  body{margin:0;background:#2b2926;color:#1e1c18;font-family:'Times New Roman',Times,Georgia,serif;line-height:1.58}
  .scan-toolbar{background:#181715;color:#ded9ce;padding:10px 20px;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;font-size:13px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-bottom:1px solid #3c3832}
  .scan-toolbar a{color:#e7dfc9;text-decoration:none;border:1px solid #555046;padding:4px 10px;border-radius:2px}
  .scan-toolbar a:hover{border-color:#d8caa8}
  .scan-notice{max-width:840px;margin:18px auto 0;padding:10px 16px;background:#3a3630;color:#dfd9cb;font-family:monospace;font-size:12px;border-left:3px solid #b59e6a}
  .page-sheet{max-width:840px;margin:20px auto 40px;background:radial-gradient(circle at 20% 20%, #f5efe0 0%, #ede4cd 65%, #e5dabf 100%);padding:54px 62px;box-shadow:0 12px 36px rgba(0,0,0,.55), inset 0 0 40px rgba(90,72,42,.12);border:1px solid #b8ab8e;position:relative}
  .running-head{display:flex;justify-content:space-between;font-size:12px;letter-spacing:.08em;text-transform:uppercase;border-bottom:1.5px solid #2b2720;padding-bottom:6px;margin-bottom:26px}
  .library-stamp{display:inline-block;border:2px solid #234268;color:#234268;padding:6px 10px;font-family:'Courier New',monospace;font-size:11px;font-weight:bold;letter-spacing:.05em;transform:rotate(-1.8deg);opacity:.86;margin-bottom:18px}
  .void-stamp{border:3px double #8d1b1e;color:#8d1b1e;padding:10px 14px;font-family:'Courier New',monospace;font-size:13px;font-weight:bold;text-align:center;letter-spacing:.06em;margin:0 0 22px;background:rgba(141,27,30,.05);transform:rotate(-0.6deg)}
  h1{font-size:27px;line-height:1.22;margin:0 0 12px;font-weight:bold}
  .byline{font-size:16px;font-style:italic;margin-bottom:6px}
  .affil{font-size:13.5px;color:#3d382f;margin-bottom:18px}
  .abstract-box{border-top:1px solid #595142;border-bottom:1px solid #595142;padding:12px 0;margin:18px 0 22px;font-size:15px;text-align:justify}
  .columns{column-count:2;column-gap:30px;text-align:justify;font-size:15.5px}
  .columns h2{font-size:15px;text-transform:uppercase;letter-spacing:.05em;margin:16px 0 6px;break-after:avoid}
  .columns p{margin:0 0 12px;text-indent:1.4em}
  .columns p:first-of-type{text-indent:0}
  .scan-footer{margin-top:34px;padding-top:12px;border-top:1px solid #7d725e;font-family:'Courier New',monospace;font-size:11.5px;color:#4a4337;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px}
  @media(max-width:740px){
    .page-sheet{padding:28px 22px;margin:12px}
    .columns{column-count:1}
  }
</style>
</head>
<body>
<div class="scan-toolbar">
  <span><strong>Archival Facsimile Viewer</strong> · <?= e($fac['call_number']) ?> · <?= (int)$fac['dpi'] ?> DPI</span>
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="/article/<?= e($article['slug']) ?>">← Structured HTML Edition</a>
    <a href="/pdf/<?= e($article['slug']) ?>?mode=facsimile">Download Facsimile PDF</a>
  </div>
</div>
<div class="scan-notice">
  DIGITIZATION METADATA: Scanned <?= e($fac['scan_date']) ?> at <?= (int)$fac['dpi'] ?> DPI | Condition: <?= e($fac['condition']) ?> | <?= e($fac['scan_note']) ?>
</div>
<div class="page-sheet">
  <div class="running-head">
    <span>Journal of Applied Fredology</span>
    <span>Vol. <?= (int)$article['volume'] ?>, <?= $article['issue'] === 'S' ? 'Suppl.' : 'No. ' . e($article['issue']) ?> (<?= e($article['month']) ?> <?= (int)$article['year'] ?>) · pp. <?= e($article['pages']) ?></span>
  </div>

  <div class="library-stamp"><?= e($fac['library_stamp']) ?></div>

  <?php if ($isRetracted): ?>
  <div class="void-stamp">
    RETRACTED PURSUANT TO ORDER JAF-94-112 (19 SEPTEMBER 1994)<br>
    ARCHIVAL DISPOSITION: CORROBORATED / ADMINISTRATIVELY VOID
  </div>
  <?php endif; ?>

  <h1><?= e($article['title']) ?></h1>
  <div class="byline"><?= e(jaf_format_authors($article['authors'] ?? [])) ?></div>
  <div class="affil">
    <?php foreach ($article['authors'] ?? [] as $au): ?>
      <div><?= e($au['name']) ?> — <?= e($au['affiliation'] ?? '') ?></div>
    <?php endforeach; ?>
  </div>

  <div class="abstract-box">
    <strong>ABSTRACT.</strong> <?= e($article['abstract']) ?>
  </div>

  <?php if (!empty($article['sections'])): ?>
  <div class="columns">
    <?php foreach ($article['sections'] as $sec): ?>
      <h2><?= e($sec['heading']) ?></h2>
      <?php foreach ($sec['paragraphs'] ?? [] as $p): ?>
        <p><?= e($p) ?></p>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <p style="font-style:italic;">[Complete full-text page plates for this historical issue are preserved on microfilm and bound volumes at the Fred Monograph Archives, North Fred. Structured citation metadata and abstract are indexed in the digital repository.]</p>
  <?php endif; ?>

  <?php if (!empty($article['references'])): ?>
  <div style="margin-top:24px;font-size:13.5px;">
    <strong>REFERENCES</strong>
    <ol style="padding-left:18px;margin:6px 0 0;">
      <?php foreach ($article['references'] as $ref): ?>
        <li style="margin-bottom:4px;"><?= e($ref) ?></li>
      <?php endforeach; ?>
    </ol>
  </div>
  <?php endif; ?>

  <div class="scan-footer">
    <span>CALL NO: <?= e($fac['call_number']) ?></span>
    <span>RETROSPECTIVE DOI: <?= e($article['doi']) ?></span>
    <span>THE FRED INSTITUTE PRESS</span>
  </div>
</div>
</body>
</html>
