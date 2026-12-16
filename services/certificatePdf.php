<?php

/** Generate a landscape Star Sneakers authenticity certificate. */
function createCertificatePdf(string $absolutePath, array $certificate): void
{
    if (array_is_list($certificate)) {
        $fields = [
            'number' => '',
            'brand' => '',
            'model' => '',
            'size' => '',
            'result' => '',
            'date' => '',
            'observations' => '',
        ];

        foreach ($certificate as $index => $line) {
            $line = trim((string) $line);
            if ($index === 0 && preg_match('/^[^:]*:\s*(.*)$/u', $line, $match)) {
                $fields['number'] = $match[1];
            } elseif (preg_match('/^(?:Marque|Brand)\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['brand'] = trim($fields['brand'] . ' ' . $match[1]);
            } elseif (preg_match('/^(?:Modèle|Modele|Model)\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['model'] = trim($fields['model'] . ' ' . $match[1]);
            } elseif (preg_match('/^(?:Pointure|Size)\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['size'] = trim($fields['size'] . ' ' . $match[1]);
            } elseif (preg_match('/^Conclusion\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['result'] = $match[1];
            } elseif (preg_match('/^Date\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['date'] = $match[1];
            } elseif (preg_match('/^Observations\s*:?\s*(.*)$/iu', $line, $match)) {
                $fields['observations'] = trim($fields['observations'] . ' ' . $match[1]);
            } elseif ($line !== '') {
                $fields['observations'] = trim($fields['observations'] . ' ' . $line);
            }
        }

        $certificate = $fields;
    }

    $toPdfText = static function (string $value): string {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
        if ($encoded === false) {
            $encoded = preg_replace('/[^\x20-\x7E]/', '?', $value) ?? '';
        }

        return str_replace(
            ['\\', '(', ')', "\r", "\n"],
            ['\\\\', '\\(', '\\)', '', ' '],
            $encoded
        );
    };

    $commands = [];
    $fillRect = static function (int $x, int $y, int $width, int $height, array $color) use (&$commands): void {
        $commands[] = sprintf('%.3f %.3f %.3f rg %d %d %d %d re f', ...array_merge($color, [$x, $y, $width, $height]));
    };
    $strokeRect = static function (int $x, int $y, int $width, int $height, array $color, float $lineWidth = 1) use (&$commands): void {
        $commands[] = sprintf('%.3f %.3f %.3f RG %.2f w %d %d %d %d re S', ...array_merge($color, [$lineWidth, $x, $y, $width, $height]));
    };
    $text = static function (
        int $x,
        int $y,
        string $value,
        int $size,
        string $font,
        array $color,
        float $tracking = 0
    ) use (&$commands, $toPdfText): void {
        $commands[] = sprintf(
            'BT %.3f %.3f %.3f rg /%s %d Tf %.2f Tc 1 0 0 1 %d %d Tm (%s) Tj ET',
            ...array_merge($color, [$font, $size, $tracking, $x, $y, $toPdfText($value)])
        );
    };
    $centeredText = static function (
        int $y,
        string $value,
        int $size,
        string $font,
        array $color,
        float $tracking = 0
    ) use ($text): void {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
        $length = strlen($encoded === false ? $value : $encoded);
        $width = ($length * $size * 0.52) + (max(0, $length - 1) * $tracking);
        $text((int) round((842 - $width) / 2), $y, $value, $size, $font, $color, $tracking);
    };
    $centeredTextAt = static function (
        int $centerX,
        int $y,
        string $value,
        int $size,
        string $font,
        array $color,
        float $tracking = 0
    ) use ($text): void {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
        $length = strlen($encoded === false ? $value : $encoded);
        $width = ($length * $size * 0.52) + (max(0, $length - 1) * $tracking);
        $text((int) round($centerX - ($width / 2)), $y, $value, $size, $font, $color, $tracking);
    };
    $line = static function (int $x1, int $y1, int $x2, int $y2, array $color, float $width = 1) use (&$commands): void {
        $commands[] = sprintf(
            '%.3f %.3f %.3f RG %.2f w %d %d m %d %d l S',
            ...array_merge($color, [$width, $x1, $y1, $x2, $y2])
        );
    };
    $drawStar = static function (int $cx, int $cy, float $radius, array $color) use (&$commands): void {
        $points = [];
        for ($index = 0; $index < 10; $index++) {
            $angle = (-90 + ($index * 36)) * M_PI / 180;
            $pointRadius = $index % 2 === 0 ? $radius : $radius * 0.43;
            $points[] = [$cx + (cos($angle) * $pointRadius), $cy + (sin($angle) * $pointRadius)];
        }

        $path = sprintf('%.3f %.3f %.3f rg %.2f %.2f m ', ...array_merge($color, $points[0]));
        foreach (array_slice($points, 1) as [$x, $y]) {
            $path .= sprintf('%.2f %.2f l ', $x, $y);
        }
        $commands[] = $path . 'h f';
    };
    $drawEllipse = static function (
        int $cx,
        int $cy,
        int $rx,
        int $ry,
        array $color,
        float $lineWidth,
        bool $filled = false
    ) use (&$commands): void {
        $k = 0.55228475;
        $geometry = [
            $cx + $rx, $cy,
            $cx + $rx, $cy + ($ry * $k), $cx + ($rx * $k), $cy + $ry, $cx, $cy + $ry,
            $cx - ($rx * $k), $cy + $ry, $cx - $rx, $cy + ($ry * $k), $cx - $rx, $cy,
            $cx - $rx, $cy - ($ry * $k), $cx - ($rx * $k), $cy - $ry, $cx, $cy - $ry,
            $cx + ($rx * $k), $cy - $ry, $cx + $rx, $cy - ($ry * $k), $cx + $rx, $cy,
        ];
        $path = '%.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c h';
        $operator = $filled ? 'B' : 'S';
        $commands[] = sprintf(
            '%.3f %.3f %.3f rg %.3f %.3f %.3f RG %.2f w ' . $path . ' ' . $operator,
            ...array_merge($color, $color, [$lineWidth], $geometry)
        );
    };

    $paper = [0.965, 0.953, 0.918];
    $ink = [0.075, 0.071, 0.063];
    $gold = [0.520, 0.396, 0.184];
    $goldLight = [0.710, 0.643, 0.490];
    $muted = [0.310, 0.286, 0.235];
    $card = [0.989, 0.982, 0.957];

    // Cream paper and the layered black-and-gold frame from the reference.
    $fillRect(0, 0, 842, 595, $paper);
    // Repeated pale diagonal brand marks stay behind all certificate content.
    $watermarkColor = [0.925, 0.911, 0.880];
    $watermarkText = $toPdfText('STAR SNEAKERS');
    for ($row = -1; $row < 5; $row++) {
        for ($column = -1; $column < 4; $column++) {
            $commands[] = sprintf(
                'BT %.3f %.3f %.3f rg /F4 22 Tf 2.8 Tc 0.866 0.500 -0.500 0.866 %d %d Tm (%s) Tj ET',
                ...array_merge($watermarkColor, [-125 + ($column * 270), -25 + ($row * 155), $watermarkText])
            );
        }
    }
    $strokeRect(16, 16, 810, 563, $ink, 3.2);
    $strokeRect(23, 23, 796, 549, $gold, 1.1);
    $strokeRect(30, 30, 782, 535, [0.790, 0.741, 0.627], 0.5);
    foreach ([[44, 550, 80, 550], [762, 550, 798, 550], [44, 44, 80, 44], [762, 44, 798, 44]] as [$x1, $y1, $x2, $y2]) {
        $line($x1, $y1, $x2, $y2, $gold, 0.8);
    }

    // Larger pale laurels sit behind the certificate title.
    foreach ([false, true] as $right) {
        $commands[] = $right
            ? '0.825 0.769 0.655 RG 1.15 w 590 408 m 674 425 663 469 566 483 c S'
            : '0.825 0.769 0.655 RG 1.15 w 252 408 m 168 425 179 469 276 483 c S';
        for ($index = 0; $index < 8; $index++) {
            $y = 415 + ($index * 7);
            $stemX = $right ? 588 + ($index * 8) : 254 - ($index * 8);
            $outerX = $right ? $stemX + 15 : $stemX - 15;
            $innerX = $right ? $stemX - 11 : $stemX + 11;
            $commands[] = sprintf('%d %d m %d %d l %d %d l S', $stemX, $y, $outerX, $y + 10, $stemX, $y + 4);
            $commands[] = sprintf('%d %d m %d %d l %d %d l S', $stemX, $y + 2, $innerX, $y + 10, $stemX, $y + 5);
        }
    }

    // The Star Sneakers logo and collection line receive more space and weight.
    $drawStar(421, 552, 24, $ink);
    $line(404, 549, 438, 568, $ink, 1.8);
    $centeredText(519, 'STAR SNEAKERS', 22, 'F4', $ink, 3.1);
    $line(215, 499, 289, 499, $gold, 0.8);
    $line(553, 499, 627, 499, $gold, 0.8);
    $centeredText(496, "COLLECTION EXCLUSIVE \u{2014} NBA", 10, 'F2', $gold, 1.8);
    $centeredText(462, 'CERTIFICAT', 27, 'F4', $ink, 1.2);
    $centeredText(435, "D\u{2019}AUTHENTICIT\u{00C9}", 23, 'F4', $ink, 0.8);

    // The sneaker model replaces the player and shoe photograph as the focal point.
    $fillRect(86, 269, 670, 124, $card);
    $strokeRect(86, 269, 670, 124, $goldLight, 0.9);
    $centeredText(373, 'MODÈLE AUTHENTIFIÉ', 8, 'F2', $gold, 1.4);
    $brand = trim((string) ($certificate['brand'] ?? ''));
    $model = trim((string) ($certificate['model'] ?? ''));
    if ($model === '') {
        $model = 'Modèle non renseigné';
    }
    $brandLabel = $brand === '' ? '' : (function_exists('mb_strtoupper') ? mb_strtoupper($brand, 'UTF-8') : strtoupper($brand));
    if ($brandLabel !== '') {
        $centeredText(352, $brandLabel, 10, 'F2', $gold);
    }

    $modelWords = preg_split('/\s+/u', $model, -1, PREG_SPLIT_NO_EMPTY) ?: [$model];
    $modelLines = [];
    $modelLine = '';
    foreach ($modelWords as $word) {
        $candidate = $modelLine === '' ? $word : $modelLine . ' ' . $word;
        if (strlen($candidate) > 48 && $modelLine !== '') {
            $modelLines[] = $modelLine;
            $modelLine = $word;
        } else {
            $modelLine = $candidate;
        }
    }
    if ($modelLine !== '') {
        $modelLines[] = $modelLine;
    }
    $longestModelLine = max(array_map('strlen', $modelLines));
    $modelFontSize = max(15, min(29, (int) floor(650 / max(1, $longestModelLine * 0.54))));
    $modelLineCount = count($modelLines);
    $modelLineGap = $modelLineCount > 3
        ? max(12, (int) floor(54 / max(1, $modelLineCount - 1)))
        : 22;
    if ($modelLineCount > 3) {
        $modelFontSize = min($modelFontSize, $modelLineGap);
    }
    $modelStartY = $modelLineCount === 1 ? 315 : ($modelLineCount === 2 ? 326 : 330);
    foreach ($modelLines as $index => $modelLine) {
        $centeredText($modelStartY - ($index * $modelLineGap), $modelLine, $modelFontSize, 'F4', $ink);
    }

    // Certificate number, issue date, and shoe size sit in the information row.
    $line(86, 256, 756, 256, $gold, 0.8);
    $line(86, 223, 756, 223, $gold, 0.8);
    $line(309, 227, 309, 252, $goldLight, 0.7);
    $line(533, 227, 533, 252, $goldLight, 0.7);
    $text(103, 241, 'NUMÉRO DU CERTIFICAT', 7, 'F2', $gold, 0.4);
    $text(103, 229, 'N° ' . (string) ($certificate['number'] ?? ''), 10, 'F2', $ink);
    $text(333, 241, 'DATE DE CERTIFICATION', 7, 'F2', $gold, 0.4);
    $dateLabel = trim((string) ($certificate['date'] ?? ''));
    $months = [1 => 'JANVIER', 'FÉVRIER', 'MARS', 'AVRIL', 'MAI', 'JUIN', 'JUILLET', 'AOÛT', 'SEPTEMBRE', 'OCTOBRE', 'NOVEMBRE', 'DÉCEMBRE'];
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $dateLabel, $dateParts)) {
        $dateYear = (int) $dateParts[1];
        $dateMonth = (int) $dateParts[2];
        $dateDay = (int) $dateParts[3];
    } elseif (preg_match('/^(\d{1,2})[\/.](\d{1,2})[\/.](\d{4})$/', $dateLabel, $dateParts)) {
        $dateYear = (int) $dateParts[3];
        $dateMonth = (int) $dateParts[2];
        $dateDay = (int) $dateParts[1];
    } else {
        $dateYear = 0;
        $dateMonth = 0;
        $dateDay = 0;
    }
    if (isset($months[$dateMonth])) {
        $dateLabel = sprintf('%02d %s %04d', $dateDay, $months[$dateMonth], $dateYear);
    }
    $text(333, 229, $dateLabel, 10, 'F2', $ink);
    $text(557, 241, 'POINTURE', 7, 'F2', $gold, 0.4);
    $text(557, 229, (string) ($certificate['size'] ?? ''), 10, 'F2', $ink);

    $observation = trim((string) ($certificate['observations'] ?? ''));
    if ($observation !== '') {
        $line(86, 214, 756, 214, $goldLight, 0.6);
        $text(103, 203, 'OBSERVATIONS DE L’EXPERT', 7, 'F2', $gold, 0.3);
        $observationWords = preg_split('/\s+/u', $observation, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $observationLines = [];
        $observationLine = '';
        foreach ($observationWords as $word) {
            $candidate = $observationLine === '' ? $word : $observationLine . ' ' . $word;
            if (strlen($candidate) > 135 && $observationLine !== '') {
                $observationLines[] = $observationLine;
                $observationLine = $word;
            } else {
                $observationLine = $candidate;
            }
        }
        if ($observationLine !== '') {
            $observationLines[] = $observationLine;
        }
        foreach (array_slice($observationLines, 0, 2) as $index => $observationLine) {
            $text(103, 191 - ($index * 10), $observationLine, 8, 'F1', $muted);
        }
    }

    // A flowing, decorative service signature with a tilted approval stamp over it.
    $line(90, 115, 304, 115, $goldLight, 0.7);
    $commands[] = '0.075 0.071 0.063 RG 1.2 w 94 132 m 98 151 105 161 110 145 c 113 136 103 124 99 133 c 95 142 107 151 117 142 c 124 136 125 124 131 126 c 138 128 135 145 142 145 c 148 145 150 126 156 128 c 162 130 158 145 166 144 c 173 143 176 124 182 127 c 189 130 185 142 192 141 c 200 140 202 126 208 128 c 215 130 211 142 219 140 c 226 138 229 125 235 128 c 243 131 238 141 247 139 c 257 137 264 130 285 133 c S';
    $commands[] = '0.075 0.071 0.063 RG 0.8 w 101 122 m 140 115 202 116 286 127 c S';
    $commands[] = 'q 0.990 -0.139 0.139 0.990 151 115 cm 0.520 0.396 0.184 RG 1.35 w 0 0 130 40 re S 0.710 0.643 0.490 RG 0.65 w 3 3 124 34 re S BT 0.520 0.396 0.184 rg /F2 7 Tf 0.8 Tc 1 0 0 1 32 25 Tm (STAR SNEAKERS) Tj ET BT 0.520 0.396 0.184 rg /F2 10 Tf 0.4 Tc 1 0 0 1 42 10 Tm (' . $toPdfText("APPROUV\u{00C9}") . ') Tj ET BT 0.520 0.396 0.184 rg /F2 7 Tf 1 0 0 1 7 17 Tm (*) Tj ET BT 0.520 0.396 0.184 rg /F2 7 Tf 1 0 0 1 119 17 Tm (*) Tj ET Q';
    $centeredTextAt(197, 98, "L\u{2019}EXPERT AUTHENTIFICATION", 7, 'F2', $ink, 0.2);
    $centeredTextAt(197, 85, 'Star Sneakers', 8, 'F1', $muted);

    // Offset foil highlights and radial ridges create an embossed gold seal.
    $drawEllipse(423, 123, 53, 53, [0.390, 0.285, 0.125], 1.2, true);
    $drawEllipse(421, 126, 52, 52, $gold, 1.1, true);
    $drawEllipse(419, 129, 48, 48, [0.790, 0.668, 0.424], 0.8, true);
    $drawEllipse(421, 126, 46, 46, $gold, 0.9);
    for ($index = 0; $index < 24; $index++) {
        $angle = ($index * 15) * M_PI / 180;
        $line(
            (int) round(421 + (43 * cos($angle))),
            (int) round(126 + (43 * sin($angle))),
            (int) round(421 + (47 * cos($angle))),
            (int) round(126 + (47 * sin($angle))),
            [0.935, 0.851, 0.665],
            0.55
        );
    }
    $drawEllipse(421, 126, 41, 41, $card, 1.0, true);
    $drawEllipse(419, 128, 38, 38, [0.827, 0.757, 0.608], 0.9);
    $drawEllipse(421, 126, 35, 35, $card, 0.7, true);
    $drawStar(421, 151, 6, $gold);
    $centeredText(137, 'STAR SNEAKERS', 6, 'F2', $gold, 0.2);
    $centeredText(120, 'AUTHENTIQUE', 9, 'F2', $ink, 0.2);
    $centeredText(105, "CERTIFI\u{00C9}E", 7, 'F2', $gold, 0.3);

    $line(538, 115, 752, 115, $goldLight, 0.7);
    $centeredTextAt(645, 139, 'EXPERTISE', 7, 'F2', $gold, 1.1);
    $centeredTextAt(645, 121, 'AUTHENTIFICATION', 9, 'F2', $ink, 0.5);
    $centeredTextAt(645, 101, 'STAR SNEAKERS', 8, 'F2', $muted, 0.4);

    $line(110, 45, 243, 45, $gold, 0.8);
    $line(599, 45, 732, 45, $gold, 0.8);
    $centeredText(40, "BIEN PLUS QU\u{2019}UNE PAIRE, UNE HISTOIRE.", 13, 'F5', $ink, 1.5);

    $stream = implode("\n", $commands);
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R /F4 7 0 R /F5 8 0 R /F6 9 0 R >> >> /Contents 10 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
    ];

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    for ($index = 1; $index <= count($objects); $index++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$index]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

    $directory = dirname($absolutePath);
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the certificate directory.');
    }
    if (file_put_contents($absolutePath, $pdf, LOCK_EX) === false) {
        throw new RuntimeException('Unable to save the certificate PDF.');
    }
}
