<?php

/** Generate a Star Sneakers authenticity certificate with a compact PDF writer. */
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
            $line = (string) $line;
            if ($index === 0) {
                $fields['number'] = trim(substr($line, (int) strpos($line, ':') + 1));
            } elseif (preg_match('/^(?:Marque|Brand)\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['brand'] .= ($fields['brand'] === '' ? '' : ' ') . $match[1];
            } elseif (preg_match('/^(?:Modèle|Modele|Model)\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['model'] .= ($fields['model'] === '' ? '' : ' ') . $match[1];
            } elseif (preg_match('/^(?:Pointure|Size)\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['size'] .= ($fields['size'] === '' ? '' : ' ') . $match[1];
            } elseif (preg_match('/^Conclusion\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['result'] = $match[1];
            } elseif (preg_match('/^Date\s*:\s*(.*)$/iu', $line, $match)) {
                $fields['date'] = $match[1];
            } elseif (preg_match('/^Observations\s*:?\s*(.*)$/iu', $line, $match)) {
                $fields['observations'] .= ($fields['observations'] === '' ? '' : ' ') . $match[1];
            } elseif ($line !== '') {
                $fields['observations'] .= ($fields['observations'] === '' ? '' : ' ') . $line;
            }
        }
        $certificate = $fields;
    }

    $toPdfText = static function (string $text): string {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($encoded === false) {
            $encoded = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }
        return str_replace(
            ['\\', '(', ')', "\r", "\n"],
            ['\\\\', '\\(', '\\)', '', ' '],
            $encoded
        );
    };

    $commands = [];
    $fillRect = static function (int $x, int $y, int $width, int $height, array $color) use (&$commands): void {
        $arguments = array_merge($color, [$x, $y, $width, $height]);
        $commands[] = sprintf('%.3f %.3f %.3f rg %d %d %d %d re f', ...$arguments);
    };
    $strokeRect = static function (int $x, int $y, int $width, int $height, array $color, float $lineWidth = 1) use (&$commands): void {
        $arguments = array_merge($color, [$lineWidth, $x, $y, $width, $height]);
        $commands[] = sprintf('%.3f %.3f %.3f RG %.2f w %d %d %d %d re S', ...$arguments);
    };
    $text = static function (int $x, int $y, string $value, int $size, string $font, array $color) use (&$commands, $toPdfText): void {
        $arguments = array_merge($color, [$font, $size, $x, $y, $toPdfText($value)]);
        $commands[] = sprintf(
            'BT %.3f %.3f %.3f rg /%s %d Tf 1 0 0 1 %d %d Tm (%s) Tj ET',
            ...$arguments
        );
    };
    $centeredText = static function (int $y, string $value, int $size, string $font, array $color) use ($text): void {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $value);
        $width = strlen($encoded === false ? $value : $encoded) * $size * 0.52;
        $text((int) max(42, (595 - $width) / 2), $y, $value, $size, $font, $color);
    };

    $paper = [0.965, 0.953, 0.918];
    $ink = [0.075, 0.071, 0.063];
    $gold = [0.520, 0.396, 0.184];
    $goldLight = [0.690, 0.541, 0.278];
    $muted = [0.310, 0.286, 0.235];
    $card = [0.989, 0.982, 0.957];

    $fillRect(0, 0, 595, 842, $paper);
    $strokeRect(17, 17, 561, 808, $ink, 3.2);
    $strokeRect(23, 23, 549, 796, $gold, 1.1);
    $strokeRect(30, 30, 535, 782, [0.790, 0.741, 0.627], 0.5);
    $fillRect(45, 796, 34, 1, $gold);
    $fillRect(516, 796, 34, 1, $gold);
    $fillRect(45, 45, 34, 1, $gold);
    $fillRect(516, 45, 34, 1, $gold);

    $drawStar = static function (int $cx, int $cy, float $radius, array $color) use (&$commands): void {
        $points = [];
        for ($i = 0; $i < 10; $i++) {
            $angle = (-90 + ($i * 36)) * M_PI / 180;
            $r = $i % 2 === 0 ? $radius : $radius * 0.43;
            $points[] = [$cx + cos($angle) * $r, $cy + sin($angle) * $r];
        }
        $path = sprintf('%.3f %.3f %.3f rg %.2f %.2f m ', ...array_merge($color, $points[0]));
        foreach (array_slice($points, 1) as [$x, $y]) {
            $path .= sprintf('%.2f %.2f l ', $x, $y);
        }
        $commands[] = $path . 'h f';
    };
    $drawStar(297, 797, 13, $ink);
    $commands[] = '0.075 0.071 0.063 RG 1.8 w 291 798 m 304 810 l S';
    $centeredText(768, 'STAR SNEAKERS', 17, 'F4', $ink);
    $centeredText(747, 'EXPERTISE & AUTHENTIFICATION', 8, 'F2', $gold);
    $fillRect(93, 727, 409, 1, $gold);
    $centeredText(705, 'CERTIFICAT', 28, 'F4', $ink);
    $centeredText(674, "D\u{2019}AUTHENTICIT\u{00C9}", 25, 'F4', $ink);

    $drawLaurel = static function (bool $right) use (&$commands, $gold): void {
        $commands[] = $right
            ? '0.520 0.396 0.184 RG 1.15 w 484 653 m 502 670 493 697 467 707 c S'
            : '0.520 0.396 0.184 RG 1.15 w 111 653 m 93 670 102 697 128 707 c S';
        for ($index = 0; $index < 6; $index++) {
            $y = 659 + ($index * 7);
            $stemX = $right ? 480 - ($index * 2) : 115 + ($index * 2);
            $outerX = $right ? $stemX + 9 : $stemX - 9;
            $innerX = $right ? $stemX - 7 : $stemX + 7;
            $commands[] = sprintf('%d %d m %d %d l %d %d l S', $stemX, $y, $outerX, $y + 8, $stemX, $y + 3);
            $commands[] = sprintf('%d %d m %d %d l %d %d l S', $stemX, $y + 2, $innerX, $y + 9, $stemX, $y + 5);
        }
    };
    $drawLaurel(false);
    $drawLaurel(true);
    $centeredText(650, 'Une paire examinée par le service d’expertise Star Sneakers', 9, 'F1', $muted);

    $fillRect(55, 454, 485, 164, $card);
    $strokeRect(55, 454, 485, 164, [0.710, 0.643, 0.490], 0.8);
    $fillRect(315, 469, 1, 134, [0.790, 0.741, 0.627]);
    $text(76, 585, 'MARQUE', 8, 'F2', $gold);
    $text(76, 563, (string) ($certificate['brand'] ?? ''), 14, 'F2', $ink);
    $text(76, 526, 'MODÈLE', 8, 'F2', $gold);
    $text(76, 502, (string) ($certificate['model'] ?? ''), 16, 'F4', $ink);
    $text(338, 585, 'POINTURE', 8, 'F2', $gold);
    $text(338, 563, (string) ($certificate['size'] ?? ''), 14, 'F2', $ink);
    $text(338, 526, 'CONCLUSION', 8, 'F2', $gold);
    $text(338, 504, (string) ($certificate['result'] ?? 'Authentique'), 12, 'F2', $gold);

    $fillRect(55, 423, 485, 1, $gold);
    $fillRect(55, 363, 485, 1, $gold);
    $fillRect(297, 369, 1, 48, [0.790, 0.741, 0.627]);
    $text(75, 400, 'NUMÉRO DU CERTIFICAT', 8, 'F2', $gold);
    $text(75, 379, 'N° ' . (string) ($certificate['number'] ?? ''), 12, 'F2', $ink);
    $text(322, 400, 'DATE DE CERTIFICATION', 8, 'F2', $gold);
    $text(322, 379, (string) ($certificate['date'] ?? ''), 12, 'F2', $ink);

    $fillRect(55, 207, 485, 132, $card);
    $strokeRect(55, 207, 485, 132, [0.710, 0.643, 0.490], 0.8);
    $text(73, 317, 'OBSERVATIONS DE L’EXPERT', 8, 'F2', $gold);
    $observation = trim((string) ($certificate['observations'] ?? ''));
    $words = preg_split('/\s+/u', $observation, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $observationLines = [];
    $line = '';
    foreach ($words as $word) {
        if (mb_strlen($word, 'UTF-8') > 78) {
            foreach (mb_str_split($word, 78, 'UTF-8') as $wordPart) {
                if ($line !== '') {
                    $observationLines[] = $line;
                    $line = '';
                }
                $observationLines[] = $wordPart;
            }
            continue;
        }
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        if (mb_strlen($candidate, 'UTF-8') > 78 && $line !== '') {
            $observationLines[] = $line;
            $line = $word;
        } else {
            $line = $candidate;
        }
    }
    if ($line !== '') {
        $observationLines[] = $line;
    }
    foreach (array_slice($observationLines, 0, 5) as $index => $observationLine) {
        $text(73, 293 - ($index * 19), $observationLine, 10, 'F1', $ink);
    }

    $drawEllipse = static function (int $cx, int $cy, int $rx, int $ry, array $color, float $lineWidth) use (&$commands): void {
        $k = 0.55228475;
        $values = array_merge($color, [
            $lineWidth,
            $cx + $rx, $cy,
            $cx + $rx, $cy + ($ry * $k), $cx + ($rx * $k), $cy + $ry, $cx, $cy + $ry,
            $cx - ($rx * $k), $cy + $ry, $cx - $rx, $cy + ($ry * $k), $cx - $rx, $cy,
            $cx - $rx, $cy - ($ry * $k), $cx - ($rx * $k), $cy - $ry, $cx, $cy - $ry,
            $cx + ($rx * $k), $cy - $ry, $cx + $rx, $cy - ($ry * $k), $cx + $rx, $cy,
        ]);
        $commands[] = sprintf(
            '%.3f %.3f %.3f RG %.2f w %.2f %.2f m %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c %.2f %.2f %.2f %.2f %.2f %.2f c h S',
            ...$values
        );
    };
    $commands[] = 'q 0.995 0.105 -0.105 0.995 13.96 -30.39 cm';
    $drawEllipse(297, 118, 51, 51, $gold, 2.4);
    $drawEllipse(297, 118, 45, 45, [0.710, 0.643, 0.490], 1.1);
    $centeredText(140, '*', 11, 'F2', $gold);
    $centeredText(126, 'STAR SNEAKERS', 7, 'F2', $gold);
    $centeredText(111, 'AUTHENTIQUE', 10, 'F2', $ink);
    $centeredText(96, 'CERTIFIÉ', 8, 'F2', $gold);
    $centeredText(82, '*', 11, 'F2', $gold);
    $commands[] = 'Q';
    $fillRect(75, 118, 125, 1, [0.790, 0.741, 0.627]);
    $commands[] = '0.075 0.071 0.063 RG 1.15 w 79 135 m 93 151 97 111 111 132 c 117 141 122 119 130 130 c 137 141 145 121 152 130 c 160 138 172 128 191 132 c S';
    $text(82, 114, 'Star Sneakers', 12, 'F5', $ink);
    $text(82, 98, "Signature du service d\u{2019}expertise", 7, 'F6', $muted);
    $fillRect(394, 118, 125, 1, [0.790, 0.741, 0.627]);
    $text(402, 143, 'EXPERTISE', 7, 'F2', $gold);
    $text(402, 125, 'AUTHENTIFICATION', 9, 'F2', $ink);
    $centeredText(56, 'STAR SNEAKERS  •  CERTIFICAT D’AUTHENTICITÉ', 7, 'F2', $muted);

    $stream = implode("\n", $commands);
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R /F4 7 0 R /F5 8 0 R /F6 9 0 R >> >> /Contents 10 0 R >>',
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
