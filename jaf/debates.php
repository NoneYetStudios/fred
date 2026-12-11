<?php
// jaf/debates.php — Competing Schools of Thought and Canonical Scholarly Debates.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

$debates = jaf_debates();

jaf_header('Scholarly Debates & Schools of Thought', 'debates');
?>
<span class="eyebrow">Academic Discourse · Competing Schools of Thought (1979–2026)</span>
<h1>Scholarly Debates in Applied Fredology</h1>
<p class="lead">While canonical facts are codified in <a href="https://wiki.everythingisnamedfred.com" target="_blank" rel="noopener">FredWiki</a>, methodological, statistical, and procedural interpretation across the Frediverse remains contested across the peer-reviewed literature of the <em>Journal of Applied Fredology</em>.</p>

<div class="layout-2col">
  <div>
    <?php foreach ($debates as $deb): ?>
    <section class="panel" id="<?= e($deb['id']) ?>">
      <div style="display:flex;justify-content:space-between;align-items:baseline;gap:12px;flex-wrap:wrap;margin-bottom:6px;">
        <span class="eyebrow" style="margin-bottom:0;"><?= e($deb['era']) ?></span>
        <span class="badge"><?= e($deb['status']) ?></span>
      </div>
      <h2 style="margin-top:4px;"><?= e($deb['title']) ?></h2>
      <p style="font-size:15.5px;margin:0 0 14px;"><?= e($deb['summary']) ?></p>

      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;margin-bottom:14px;">
        <?php foreach ($deb['positions'] ?? [] as $pos): ?>
        <div class="panel-muted" style="margin-bottom:0;">
          <h3 style="margin-top:0;font-size:16px;color:var(--accent);"><?= e($pos['school']) ?></h3>
          <p style="font-size:14px;margin:0 0 10px;"><?= e($pos['claim']) ?></p>
          <div style="font-size:12.5px;color:var(--muted);">
            <strong>Key Citations:</strong>
            <ul style="margin:4px 0 0 16px;padding:0;">
              <?php foreach ($pos['dois'] ?? [] as $doi): ?>
                <?php $rec = jaf_find_by_doi((string)$doi); ?>
                <li style="margin-bottom:3px;">
                  <?php if ($rec): ?>
                    <a href="/article/<?= e($rec['slug']) ?>"><?= e($rec['title']) ?></a>
                    <span class="mono" style="font-size:11.5px;">(<a href="/doi/<?= e($rec['doi']) ?>"><?= e($rec['doi']) ?></a>, <?= (int)$rec['year'] ?>)</span>
                  <?php else: ?>
                    <span class="mono"><a href="/doi/<?= e($doi) ?>"><?= e($doi) ?></a></span>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <div style="font-size:13px;color:var(--muted);border-top:1px solid var(--line);padding-top:10px;display:flex;flex-wrap:wrap;gap:16px;">
        <span><strong>Principal Scholars:</strong>
          <?php foreach ($deb['key_scholars'] ?? [] as $kidx => $ksName): ?>
            <?= $kidx > 0 ? ' · ' : '' ?><?= jaf_author_link_html((string)$ksName) ?>
          <?php endforeach; ?>
        </span>
        <span><strong>Institutions:</strong> <?= e(implode(' · ', $deb['institutions'] ?? [])) ?></span>
      </div>
      <div style="font-size:13px;margin-top:8px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;">
        <a class="btn btn-primary" href="/debate/<?= e($deb['id']) ?>">Open Feud Timeline &amp; Full Dossier →</a>
        <?php if (!empty($deb['fredwiki_links'])): ?>
        <span>
          <strong>FredWiki:</strong>
          <?php foreach ($deb['fredwiki_links'] as $idx => $fw): ?>
            <?= $idx > 0 ? ' · ' : '' ?><a href="https://wiki.everythingisnamedfred.com/<?= e($fw['slug']) ?>" target="_blank" rel="noopener"><?= e($fw['title']) ?> ↗</a>
          <?php endforeach; ?>
        </span>
        <?php endif; ?>
      </div>
    </section>
    <?php endforeach; ?>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Debate Directory</span>
      <ul class="meta-list">
        <?php foreach ($debates as $deb): ?>
        <li>
          <a href="#<?= e($deb['id']) ?>"><strong><?= e($deb['title']) ?></strong></a><br>
          <span style="font-size:12.5px;color:var(--muted);"><?= e($deb['era']) ?> · <?= e($deb['status']) ?></span>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Editorial Neutrality Principle</span>
      <p style="font-size:13.5px;margin:0 0 10px;">Pursuant to The Fred Institute Press Charter, <em>JAF</em> publishes competing empirical critiques, residualist analyses, and orthodoxy replies under identical Double-Blind Fred-Review screening, while <a href="https://wiki.everythingisnamedfred.com" target="_blank" rel="noopener">FredWiki</a> maintains canonized factual summaries.</p>
      <a class="btn" href="/scholars">Scholars Directory →</a>
      <a class="btn" href="/conferences" style="margin-top:6px;">Conference Proceedings →</a>
      <a class="btn" href="/discipline-history" style="margin-top:6px;">History of Fredology →</a>
      <a class="btn" href="/reputation" style="margin-top:6px;">Scholarly Reputation →</a>
    </div>
  </aside>
</div>
<?php
jaf_footer();
