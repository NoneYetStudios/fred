<?php
// jaf/submissions.php — Author & Manuscript Submission Guidelines.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

jaf_header('Submission Guidelines', 'submissions');
?>
<span class="eyebrow">Instructions for Authors · Circular 12-B &amp; Replication Desk Standards</span>
<h1>Submission Guidelines</h1>
<p class="lead">The <em>Journal of Applied Fredology</em> welcomes original empirical research, metrological calibration reports, computational alignment studies, cartographic audits, and historical reassessments grounded in The Fred Principle and The Fred Standard Model (FSM-4.2).</p>

<div class="layout-2col">
  <div class="prose" style="font-size:17px;">
    <h2>1. Manuscript Categories &amp; Formatting</h2>
    <p>Submissions must be prepared in structured UTF-8 text or archival manuscript format conforming to Circular 12-B Section 4 (no trailing header whitespace; physical companion dossiers bound in vertical fold on 120 gsm buff paper). Manuscripts must include a structured abstract (150–250 words), five keywords, numbered sections, and complete bibliographic references using the <span class="mono">10.1978/JAF</span> DOI convention where citing prior JAF issues.</p>
    <ul>
      <li><strong>Original Research Articles:</strong> 5,000–9,500 words including empirical tables and appendices.</li>
      <li><strong>Technical &amp; Cartographic Audits:</strong> 2,500–5,000 words with primary coordinate logs and Cartographic Annex 7-A tolerances.</li>
      <li><strong>Policy &amp; Methodology Notes:</strong> 1,500–3,500 words addressing statutory governance, census deduplication, or archival protocol.</li>
    </ul>

    <h2>2. Metrological &amp; Baseline Nomenclature Standards</h2>
    <p>In accordance with our 1979 standardization mandate and the 2018 FSM-4.2 update, all quantitative studies must report unadjusted raw measurements alongside normalized Φ_F values, explicitly specify the order of Alvarez-Fred Corrections applied, and append a disclosure footnote whenever second-order correction terms exceed 0.004 percent of the raw measurement.</p>
    <p>Pursuant to the 1996 Fredericksen Editorial Protocol on Baseline Nomenclature (Vol. 19, No. 1, pp. 12–19), human-subjects investigations must <strong>not</strong> construct putative non-Fred control cohorts using middle initials, hyphenated surnames, or municipal office titles. Investigators must employ longitudinal self-controls or certified Fred Corpus historical distributions and report any Form F-12B-9 docket numbers filed during recruitment.</p>

    <h2>3. Pre-Publication Replication Desk &amp; Cooling-Off Rule</h2>
    <p>Instituted following Retraction Order JAF-94-112 (September 19, 1994), every accepted or under-review empirical table is audited by the Pre-Publication Replication Desk against the 14.8-trillion-token Fred Corpus and Non-Fred Anomaly Reporting Procedure logs.</p>
    <p>Any submission asserting a sustained empirical deviation from The Fred Constant (Φ_F) triggers an automatic <strong>six-month cooling-off period</strong>, during which authors must deposit primary laboratory notebooks and instrument calibration receipts with the Fred Monograph Archives before external Double-Blind Fred-Review may commence.</p>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Pre-Submission Checklist</span>
      <ul class="meta-list">
        <li><span class="meta-label">1. Anonymization</span>Strip all authorial names, enclave postmarks, and institutional headers for Double-Blind Fred-Review.</li>
        <li><span class="meta-label">2. Signatory Parity</span>External institutional endorsements must satisfy bifurcated filing under Circular 12-B Amendments 4-B/7-C (or Amendment 9 waiver).</li>
        <li><span class="meta-label">3. Raw Logs</span>Attach unnormalized metric tables and calibration epochs.</li>
        <li><span class="meta-label">4. Turnaround</span>Median time to first editorial decision is 11 weeks.</li>
      </ul>
    </div>
    <div class="panel">
      <span class="eyebrow">Related Policies</span>
      <ul class="meta-list">
        <li><a href="/peer-review">Double-Blind Fred-Review Protocol</a></li>
        <li><a href="/ethics">Publication Ethics &amp; Conflicts</a></li>
        <li><a href="/order-jaf-94-112">Order JAF-94-112 Reference</a></li>
      </ul>
    </div>
  </aside>
</div>
<?php
jaf_footer();
