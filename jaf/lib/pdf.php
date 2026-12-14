<?php
// jaf/lib/pdf.php — Zero-dependency pure-PHP PDF 1.4 generator for JAF articles & archival facsimiles.

declare(strict_types=1);

require_once __DIR__ . '/jaf.php';

function jaf_pdf_winansi(string $text): string {
    $map = [
        'Φ_F' => 'Phi_F',
        'Φ'   => 'Phi',
        '—'   => "\x97",
        '–'   => "\x96",
        '“'   => "\x93",
        '”'   => "\x94",
        '‘'   => "\x91",
        '’'   => "\x92",
        '…'   => "\x85",
        '·'   => "\xb7",
        '−'   => '-',
        '°'   => "\xb0",
        '§'   => "\xa7",
        '©'   => "\xa9",
        'é'   => "\xe9",
        'è'   => "\xe8",
        'ö'   => "\xf6",
        'ä'   => "\xe4",
        'ü'   => "\xfc",
    ];
    $s = strtr($text, $map);
    if (function_exists('iconv')) {
        $conv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        if (is_string($conv) && $conv !== '') {
            $s = $conv;
        }
    }
    return preg_replace('/[^\x20-\xff]/', ' ', $s);
}

function jaf_pdf_escape(string $winAnsi): string {
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $winAnsi);
}

function jaf_pdf_wrap(string $text, int $maxChars): array {
    $clean = preg_replace('/\s+/', ' ', trim(jaf_pdf_winansi($text)));
    if ($clean === '') {
        return [''];
    }
    $wrapped = wordwrap($clean, $maxChars, "\n", true);
    return explode("\n", $wrapped);
}

function jaf_render_pdf(array $article, bool $facsimile = false): string {
    $pages = [];
    $yTop = 736;
    $yBottom = 64;
    $left = 58;
    $curLines = [];
    $y = $yTop;

    $newPage = static function () use (&$pages, &$curLines, &$y, $yTop): void {
        if (!empty($curLines)) {
            $pages[] = $curLines;
        }
        $curLines = [];
        $y = $yTop;
    };

    $addLine = static function (string $text, string $font = 'F1', int $size = 11, int $leading = 15, int $xOffset = 0, bool $red = false) use (&$curLines, &$y, $yBottom, $left, $newPage): void {
        if ($y - $leading < $yBottom) {
            $newPage();
        }
        $curLines[] = [
            'text' => jaf_pdf_winansi($text),
            'font' => $font,
            'size' => $size,
            'x'    => $left + $xOffset,
            'y'    => $y,
            'red'  => $red,
        ];
        $y -= $leading;
    };

    $addPara = static function (string $text, string $font = 'F1', int $size = 11, int $leading = 15, int $wrapChars = 84, int $xOffset = 0, bool $red = false) use ($addLine): void {
        foreach (jaf_pdf_wrap($text, $wrapChars) as $line) {
            $addLine($line, $font, $size, $leading, $xOffset, $red);
        }
        $addLine('', $font, $size, 6, 0, false);
    };

    // Header masthead on page 1
    $addLine('JOURNAL OF APPLIED FREDOLOGY', 'F4', 9, 13, 0, true);
    $issueText = $article['issue'] === 'S' ? 'Biennial Errata Supplement' : "No. {$article['issue']}";
    $addLine("Vol. {$article['volume']}, {$issueText} ({$article['month']} {$article['year']}), pp. {$article['pages']}  |  DOI: {$article['doi']}", 'F3', 9, 14);
    if (!$facsimile) {
        $histLabel = $article['issue'] === 'S' ? 'Original supplement pagination' : 'Original journal pagination';
        $addLine("{$histLabel}: pp. {$article['pages']}. Digital edition pagination differs from the original printed issue.", 'F3', 8, 12);
    }

    if ($facsimile && !empty($article['archival_facsimile'])) {
        $fac = $article['archival_facsimile'];
        $addLine('-----------------------------------------------------------------------------------------------', 'F5', 8, 11);
        $addLine('ARCHIVAL FACSIMILE EDITION — FRED MONOGRAPH ARCHIVES DIGITIZATION', 'F4', 9, 12);
        $addLine("Library Stamp: {$fac['library_stamp']}", 'F5', 8, 11);
        $addLine("Call No.: {$fac['call_number']}  |  Digitized: {$fac['scan_date']} ({$fac['dpi']} DPI)", 'F5', 8, 13);
        $addLine('-----------------------------------------------------------------------------------------------', 'F5', 8, 14);
    }

    if (jaf_effective_status($article) === 'retracted') {
        $addLine('*** RETRACTED PURSUANT TO ' . strtoupper((string)($article['retraction_order'] ?? 'ORDER JAF-94-112')) . ' ***', 'F4', 10, 14, 0, true);
        $addLine('DISPOSITION: CORROBORATED / ADMINISTRATIVELY VOID (ARCHIVAL RETENTION COPY)', 'F4', 9, 18, 0, true);
    } elseif (jaf_is_forthcoming($article)) {
        $sched = (string)($article['publication_date'] ?? '');
        $tzName = jaf_publication_timezone()->getName();
        $addLine("STATUS: FORTHCOMING - SCHEDULED FOR PUBLICATION {$sched} ({$tzName})", 'F4', 9, 16, 0, true);
    } else {
        $y -= 4;
    }

    // Title
    $addPara((string)$article['title'], 'F2', 16, 20, 62);

    // Authors
    $authorNames = implode(', ', array_map(static fn($a) => (string)$a['name'], $article['authors'] ?? []));
    $addPara($authorNames, 'F2', 11, 15, 82);
    foreach ($article['authors'] ?? [] as $au) {
        if (!empty($au['affiliation'])) {
            $addLine("  - {$au['name']}: {$au['affiliation']}", 'F3', 9, 12);
        }
    }
    $y -= 8;

    // Abstract
    $addLine('ABSTRACT', 'F4', 9, 13, 0, true);
    $addPara((string)($article['abstract'] ?? ''), 'F1', 10, 14, 88);

    if (!empty($article['keywords'])) {
        $addPara('Keywords: ' . implode('; ', $article['keywords']), 'F3', 9, 13, 92);
    }

    // Body sections, Tier 2 Extended Abstract, or Tier 3 Archival Record notice
    if (!empty($article['sections'])) {
        foreach ($article['sections'] as $sec) {
            $y -= 4;
            $addPara((string)$sec['heading'], 'F2', 12, 16, 74);
            foreach ($sec['paragraphs'] ?? [] as $p) {
                $addPara((string)$p, 'F1', 11, 15, 84);
            }
        }
    } elseif (!empty($article['extended_abstract']) && is_array($article['extended_abstract'])) {
        $ea = $article['extended_abstract'];
        foreach (['context' => 'Context', 'methodology_and_findings' => 'Methodology & Findings', 'significance' => 'Significance'] as $k => $heading) {
            if (!empty($ea[$k])) {
                $y -= 4;
                $addPara($heading, 'F2', 12, 16, 74);
                $addPara((string)$ea[$k], 'F1', 10, 14, 86);
            }
        }
        if (!empty($ea['key_findings']) && is_array($ea['key_findings'])) {
            $y -= 4;
            $addPara('Key Findings', 'F2', 11, 15, 78);
            foreach ($ea['key_findings'] as $kf) {
                $addPara('• ' . (string)$kf, 'F1', 10, 14, 84);
            }
        }
    } else {
        $y -= 4;
        $addLine('ARCHIVAL RECORD NOTICE', 'F4', 9, 13);
        $addPara('This historical citation is indexed as a Tier 3 Archival Record within the Journal of Applied Fredology repository. Complete bound print holdings are preserved in the Fred Monograph Archives, North Fred.', 'F3', 10, 14, 86);
    }

    // References
    if (!empty($article['references'])) {
        $y -= 4;
        $addLine('REFERENCES', 'F4', 9, 14, 0, true);
        foreach ($article['references'] as $idx => $ref) {
            $addPara(($idx + 1) . '. ' . $ref, 'F1', 9, 13, 92);
        }
    }

    if (!empty($curLines)) {
        $pages[] = $curLines;
    }

    // Assemble PDF objects
    $objects = [];
    $addObj = static function (string $body) use (&$objects): int {
        $objects[] = $body;
        return count($objects);
    };

    // 1: Catalog, 2: Pages placeholder
    $catalogId = $addObj('');
    $pagesId   = $addObj('');

    // Fonts (3..7)
    $f1 = $addObj("<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>");
    $f2 = $addObj("<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>");
    $f3 = $addObj("<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>");
    $f4 = $addObj("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>");
    $f5 = $addObj("<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>");

    $fontRes = "/Font << /F1 {$f1} 0 R /F2 {$f2} 0 R /F3 {$f3} 0 R /F4 {$f4} 0 R /F5 {$f5} 0 R >>";

    $pageIds = [];
    $totalPages = count($pages);
    foreach ($pages as $pIdx => $lines) {
        $stream = "BT\n";
        foreach ($lines as $ln) {
            if (trim($ln['text']) === '') {
                continue;
            }
            $color = $ln['red'] ? "0.48 0.12 0.17 rg\n" : "0.11 0.13 0.15 rg\n";
            $escaped = jaf_pdf_escape($ln['text']);
            $stream .= $color
                . "/{$ln['font']} {$ln['size']} Tf\n"
                . "1 0 0 1 {$ln['x']} {$ln['y']} Tm\n"
                . "({$escaped}) Tj\n";
        }
        // Running footer
        $pageLabel = $facsimile ? 'Facsimile Page ' : 'Digital Page ';
        $footerTxt = jaf_pdf_escape(jaf_pdf_winansi("Journal of Applied Fredology  |  DOI: {$article['doi']}  |  {$pageLabel}" . ($pIdx + 1) . " of {$totalPages}"));
        $stream .= "0.35 0.38 0.42 rg\n/F5 8 Tf\n1 0 0 1 58 34 Tm\n({$footerTxt}) Tj\n";
        $stream .= "ET\n";

        $contentId = $addObj("<< /Length " . strlen($stream) . " >>\nstream\n{$stream}endstream");
        $pageId = $addObj("<< /Type /Page /Parent {$pagesId} 0 R /MediaBox [0 0 612 792] /Resources << {$fontRes} >> /Contents {$contentId} 0 R >>");
        $pageIds[] = $pageId;
    }

    $kids = implode(' ', array_map(static fn($id) => "{$id} 0 R", $pageIds));
    $objects[$catalogId - 1] = "<< /Type /Catalog /Pages {$pagesId} 0 R >>";
    $objects[$pagesId - 1]   = "<< /Type /Pages /Kids [{$kids}] /Count {$totalPages} >>";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $idx => $body) {
        $offsets[] = strlen($pdf);
        $num = $idx + 1;
        $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
    }
    $xrefPos = strlen($pdf);
    $count = count($objects) + 1;
    $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
    for ($i = 1; $i < $count; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size {$count} /Root {$catalogId} 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";
    return $pdf;
}
