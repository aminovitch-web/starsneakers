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
    $strokeRect(16, 16, 810, 563, $ink, 3.2);
    $strokeRect(23, 23, 796, 549, $gold, 1.1);
    $strokeRect(30, 30, 782, 535, [0.790, 0.741, 0.627], 0.5);
    foreach ([[44, 550, 80, 550], [762, 550, 798, 550], [44, 44, 80, 44], [762, 44, 798, 44]] as [$x1, $y1, $x2, $y2]) {
        $line($x1, $y1, $x2, $y2, $gold, 0.8);
    }

    // Centered brand header and the two-line certificate title.
    $drawStar(421, 548, 19, $ink);
    $line(408, 546, 434, 563, $ink, 1.5);
    $centeredText(519, 'STAR SNEAKERS', 18, 'F4', $ink, 2.8);
    $line(229, 503, 294, 503, $gold, 0.7);
    $line(548, 503, 613, 503, $gold, 0.7);
    $centeredText(500, 'COLLECTION EXCLUSIVE — NBA', 8, 'F2', $gold, 1.5);
    $centeredText(462, 'CERTIFICAT', 27, 'F4', $ink, 1.2);
    $centeredText(435, 'D’AUTHENTICITÉ', 23, 'F4', $ink, 0.8);

    // Small laurel branches frame the title as in the sample certificate.
    foreach ([false, true] as $right) {
        $commands[] = $right
            ? '0.520 0.396 0.184 RG 1.05 w 700 430 m 721 439 719 463 695 474 c S'
            : '0.520 0.396 0.184 RG 1.05 w 142 430 m 121 439 123 463 147 474 c S';
        for ($index = 0; $index < 5; $index++) {
            $y = 433 + ($index * 7);
            $stemX = $right ? 698 - ($index * 2) : 144 + ($index * 2);
            $outerX = $right ? $stemX + 8 : $stemX - 8;
            $innerX = $right ? $stemX - 6 : $stemX + 6;
            $commands[] = sprintf('%d %d m %d %d l %d %d l S', $stemX, $y, $outerX, $y + 7, $stemX, $y + 3);
            $commands[] = sprintf('%d %d m %d %d l %d %d l S', $stemX, $y + 2, $innerX, $y + 8, $stemX, $y + 5);
        }
    }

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

    // Signature, authentication seal, and expert authentication remain together at the foot.
    $line(90, 115, 304, 115, $goldLight, 0.7);
    $commands[] = '0.075 0.071 0.063 RG 1.15 w 96 132 m 111 148 116 111 131 132 c 138 142 144 119 153 130 c 160 139 169 120 178 130 c 188 140 199 125 213 132 c 222 137 231 127 246 132 c 255 138 267 128 285 132 c S';
    $centeredTextAt(197, 98, 'L’EXPERT AUTHENTIFICATION', 7, 'F2', $ink, 0.2);
    $centeredTextAt(197, 85, 'Star Sneakers', 8, 'F1', $muted);

    $drawEllipse(421, 126, 51, 51, $gold, 1.4, true);
    $drawEllipse(421, 126, 45, 45, $card, 1.0, true);
    $drawEllipse(421, 126, 41, 41, $goldLight, 0.8);
    $drawEllipse(421, 126, 36, 36, $card, 0.7);
    $drawStar(421, 151, 6, $gold);
    $centeredText(137, 'STAR SNEAKERS', 6, 'F2', $gold, 0.2);
    $centeredText(120, 'AUTHENTIQUE', 9, 'F2', $ink, 0.2);
    $centeredText(105, 'CERTIFIÉE', 7, 'F2', $gold, 0.3);

    $line(538, 115, 752, 115, $goldLight, 0.7);
    $centeredTextAt(645, 139, 'EXPERTISE', 7, 'F2', $gold, 1.1);
    $centeredTextAt(645, 121, 'AUTHENTIFICATION', 9, 'F2', $ink, 0.5);
    $centeredTextAt(645, 101, 'STAR SNEAKERS', 8, 'F2', $muted, 0.4);

    $line(125, 48, 243, 48, $gold, 0.7);
    $line(599, 48, 717, 48, $gold, 0.7);
    $centeredText(45, 'BIEN PLUS QU’UNE PAIRE, UNE HISTOIRE.', 8, 'F4', $ink, 1.7);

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
