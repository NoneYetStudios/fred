<?php
// jaf/peer-review.php — Double-Blind Fred-Review Policy.

declare(strict_types=1);

require_once __DIR__ . '/lib/layout.php';

jaf_header('Peer Review Policy', 'peer-review');
?>
<span class="eyebrow">Editorial Refereeing Standard · Codified 1987 (Revised 2012)</span>
<h1>Double-Blind Fred-Review Policy</h1>
<p class="lead">To eliminate institutional bias between North Fred theoretical chairs, South Fred computational facilities, and overseas enclave stations, the <em>Journal of Applied Fredology</em> enforces strict Double-Blind Fred-Review across all peer-reviewed submissions.</p>

<div class="layout-2col">
  <div class="prose" style="font-size:17px;">
    <h2>1. Uniform Anonymization Protocol</h2>
    <p>Upon receipt by the Managing Editor's office and clearance by the Pre-Publication Replication Desk, all authorial names, middle initials, hyphenated surnames, institutional affiliations, grant numbers, and enclave postmarks are stripped from the manuscript and replaced uniformly with the placeholder <strong>"Fred."</strong></p>
    <p>Referees selected from the Board of Senior Editors and accredited external reviewers are similarly anonymized in editorial correspondence as <strong>"Reviewer Fred A"</strong> and <strong>"Reviewer Fred B."</strong> Where two referees return irreconcilable recommendations, the handling Senior Editor assigns a third independent referee designated <strong>"Arbitrating Fred."</strong></p>

    <h2>2. Conflict-of-Interest Exclusion &amp; the 2012 Addendum</h2>
    <p>Because uniform anonymization strips author names prior to referee assignment, historical review matching relied solely on departmental exclusion tables. In 2012, the editorial office inadvertently assigned a manuscript on Alvarez-Fred Corrections to its own author, Prof. Fred Alvarez, who returned a fourteen-page critique demanding sharper derivations before discovering during copyediting that he had been reviewing his own preliminary draft.</p>
    <p>Pursuant to Editorial Clarification <strong>Corr. 2012-4</strong> (Vol. 35, No. 4, pp. 311–312), all submissions now undergo cryptographic author-exclusion hashing prior to referee invitation, barring self-assignment, co-author assignment, and Thesis Committee pairings across the preceding five-year window.</p>

    <h2>3. Evaluation Criteria &amp; Decisions</h2>
    <p>Referees assess submissions on four axes: (1) formal consistency with The Fred Principle and FSM-4.2; (2) explicit reporting of unadjusted raw measurements and calibration epochs; (3) compliance with Circular 12-B nomenclature and baseline rules; and (4) reproducibility of computational or survey derivations.</p>
  </div>

  <aside>
    <div class="panel-muted">
      <span class="eyebrow">Review Workflow Stages</span>
      <ul class="meta-list">
        <li><span class="meta-label">Stage 1 · Desk &amp; Corpus Screening</span>Automated check against the Fred Corpus &amp; Form F-12B-9 registries (2 weeks).</li>
        <li><span class="meta-label">Stage 2 · Cooling-Off (If Applicable)</span>Mandatory 6-month notebook deposit for any Φ_F deviation claim.</li>
        <li><span class="meta-label">Stage 3 · Double-Blind Fred-Review</span>Reviewer Fred A &amp; Reviewer Fred B (plus Arbitrating Fred if split).</li>
        <li><span class="meta-label">Stage 4 · Final Decision</span>Board of Senior Editors disposition (median 11 weeks).</li>
      </ul>
    </div>
  </aside>
</div>
<?php
jaf_footer();
