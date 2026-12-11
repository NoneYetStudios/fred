<?php
// jaf/doi.php — Persistent DOI Resolver (10.1978/JAF.{vol}.{issue}.{start_page}).

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$rawId = trim((string)($_GET['id'] ?? ''));
$article = jaf_find_by_doi($rawId);

if ($article) {
    $article = jaf_enrich_record($article);
    if (($_GET['format'] ?? '') === 'json') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($article, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (($_GET['view'] ?? '') === 'card') {
        $tier = jaf_resolve_tier($article);
        $isForthcoming = jaf_is_forthcoming($article);
        jaf_header('DOI ' . (string)$article['doi'], 'archive');
        ?>
        <div class="panel">
          <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
            <span class="badge <?= e(jaf_tier_badge_class($tier)) ?>"><?= e(jaf_tier_label($tier)) ?></span>
            <?php if ($isForthcoming): ?>
              <span class="badge">Forthcoming · <?= e((string)($article['publication_date'] ?? '')) ?></span>
            <?php endif; ?>
            <span class="eyebrow" style="margin-bottom:0;">DOI Landing Record · <span class="mono"><?= e($article['doi']) ?></span></span>
          </div>
          <h1><?= e($article['title']) ?></h1>
          <p style="font-size:14.5px;color:var(--muted);">
            <?= e(jaf_format_authors($article['authors'] ?? [])) ?> ·
            <?= e(jaf_issue_label((int)$article['volume'], (string)$article['issue'], (int)$article['year'], (string)$article['month'])) ?>,
            pp. <?= e($article['pages']) ?>
            <?php if ($isForthcoming): ?>
              · Scheduled Publication: <strong><?= e((string)($article['publication_date'] ?? '')) ?> (<?= e(jaf_publication_timezone()->getName()) ?>)</strong>
            <?php endif; ?>
          </p>
          <p><?= e($article['abstract']) ?></p>
          <div class="actions-row">
            <a class="btn btn-primary" href="/article/<?= e($article['slug']) ?>">Open <?= e(jaf_tier_label($tier)) ?> →</a>
            <a class="btn" href="/pdf/<?= e($article['slug']) ?>">Download PDF</a>
          </div>
        </div>
        <?php
        jaf_footer();
        exit;
    }
    header('Location: /article/' . rawurlencode((string)$article['slug']), true, 302);
    exit;
}

http_response_code(404);
jaf_header('DOI Not Found', 'archive');
?>
<div class="panel">
  <span class="eyebrow">DOI Registry · Prefix 10.1978/JAF</span>
  <h1>Unrecognized Digital Object Identifier</h1>
  <p>The identifier <span class="mono"><?= e($rawId !== '' ? $rawId : '(empty)') ?></span> is not registered in the Journal of Applied Fredology DOI directory.</p>
  <p style="font-size:14px;color:var(--muted);">Valid persistent identifiers conform to <span class="mono">10.1978/JAF.{volume}.{issue}.{start_page}</span> (or <span class="mono">10.1978/JAF.{volume}.S.{start_page}</span> for Biennial Errata Supplements).</p>
  <p><a class="btn" href="/archive">Browse All Volumes</a> <a class="btn" href="/search">Search by DOI or Title</a></p>
</div>
<?php
jaf_footer();
