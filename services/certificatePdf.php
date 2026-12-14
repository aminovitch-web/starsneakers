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

    $black = [0.035, 0.035, 0.035];
    $panel = [0.075, 0.075, 0.075];
    $gold = [0.843, 0.714, 0.420];
    $goldLight = [0.945, 0.851, 0.588];
    $white = [0.965, 0.957, 0.929];
    $muted = [0.690, 0.682, 0.643];

    $fillRect(0, 0, 595, 842, $black);
    $strokeRect(26, 26, 543, 790, $gold, 1.5);
    $strokeRect(34, 34, 527, 774, [0.260, 0.238, 0.176], 0.6);

    $fillRect(267, 766, 61, 28, $gold);
    $text(277, 775, 'SS  /  01', 10, 'F2', $black);
    $centeredText(738, 'STAR SNEAKERS', 15, 'F2', $goldLight);
    $fillRect(82, 718, 431, 1, $gold);
    $centeredText(681, 'CERTIFICAT D’AUTHENTICITÉ', 23, 'F2', $white);
    $centeredText(659, 'CERTIFICAT D’EXPERTISE', 9, 'F1', $muted);

    $fillRect(142, 602, 311, 38, $gold);
    $centeredText(616, 'N° ' . (string) ($certificate['number'] ?? ''), 14, 'F2', $black);
    $centeredText(577, 'PAIRE EXAMINÉE PAR NOTRE SERVICE D’EXPERTISE', 8, 'F2', $goldLight);

    $drawCard = static function (int $x, int $y, int $width, string $label, string $value) use (
        $fillRect, $strokeRect, $text, $panel, $gold, $white, $toPdfText
    ): void {
        $fillRect($x, $y, $width, 78, $panel);
        $strokeRect($x, $y, $width, 78, [0.220, 0.204, 0.157], 0.8);
        $fillRect($x, $y + 77, $width, 1, $gold);
        $text($x + 15, $y + 56, strtoupper($label), 8, 'F2', $gold);

        $characters = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [$value];
        $lines = [];
        $current = '';
        foreach ($characters as $character) {
            if (strlen(iconv('UTF-8', 'Windows-1252//TRANSLIT', $current . $character) ?: $current) > 34 && $current !== '') {
                $lines[] = $current;
                $current = $character;
            } else {
                $current .= $character;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        foreach (array_slice($lines, 0, 3) as $index => $line) {
            $text($x + 15, $y + 37 - ($index * 14), $line, 10, 'F2', $white);
        }
    };

    $drawCard(58, 485, 229, 'Marque', (string) ($certificate['brand'] ?? ''));
    $drawCard(308, 485, 229, 'Modèle', (string) ($certificate['model'] ?? ''));
    $drawCard(58, 385, 229, 'Pointure', (string) ($certificate['size'] ?? ''));

    $fillRect(308, 385, 229, 78, [0.090, 0.105, 0.082]);
    $strokeRect(308, 385, 229, 78, [0.300, 0.278, 0.196], 0.8);
    $text(323, 441, 'CONCLUSION', 8, 'F2', $gold);
    $text(323, 414, (string) ($certificate['result'] ?? 'Authentique'), 16, 'F2', $goldLight);

    $fillRect(58, 345, 479, 1, [0.260, 0.238, 0.176]);
    $text(58, 322, 'DATE DU CERTIFICAT', 8, 'F2', $gold);
    $text(58, 299, (string) ($certificate['date'] ?? ''), 12, 'F1', $white);

    $fillRect(58, 146, 479, 120, $panel);
    $strokeRect(58, 146, 479, 120, [0.220, 0.204, 0.157], 0.8);
    $text(74, 245, 'OBSERVATIONS DE L’EXPERT', 8, 'F2', $gold);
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
        $text(74, 222 - ($index * 18), $observationLine, 10, 'F1', $white);
    }

    $fillRect(58, 111, 479, 1, $gold);
    $centeredText(88, 'STAR SNEAKERS  •  AUTHENTICITÉ & CULTURE SNEAKER', 8, 'F2', $muted);
    $centeredText(67, 'Certificat généré par le service d’expertise Star Sneakers', 8, 'F1', $muted);

    $stream = implode("\n", $commands);
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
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
