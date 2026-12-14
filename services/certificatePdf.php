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

    $readLogoImage = static function (string $path): array {
        $png = @file_get_contents($path);
        if ($png === false || substr($png, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            throw new RuntimeException('The Star Sneakers logo could not be read.');
        }

        $width = $height = $bitDepth = $colorType = $interlace = 0;
        $compressed = '';
        for ($offset = 8, $length = strlen($png); $offset + 12 <= $length;) {
            $chunkLength = unpack('Nlength', substr($png, $offset, 4))['length'];
            $chunkType = substr($png, $offset + 4, 4);
            $chunkData = substr($png, $offset + 8, $chunkLength);
            if ($chunkType === 'IHDR') {
                $header = unpack('Nwidth/Nheight/CbitDepth/CcolorType/Ccompression/Cfilter/Cinterlace', $chunkData);
                $width = $header['width'];
                $height = $header['height'];
                $bitDepth = $header['bitDepth'];
                $colorType = $header['colorType'];
                $interlace = $header['interlace'];
            } elseif ($chunkType === 'IDAT') {
                $compressed .= $chunkData;
            } elseif ($chunkType === 'IEND') {
                break;
            }
            $offset += 12 + $chunkLength;
        }

        if ($width < 1 || $height < 1 || $bitDepth !== 8 || $colorType !== 6 || $interlace !== 0) {
            throw new RuntimeException('Unsupported Star Sneakers logo format.');
        }
        $decoded = @gzuncompress($compressed);
        if ($decoded === false) {
            throw new RuntimeException('The Star Sneakers logo data is invalid.');
        }

        $rowBytes = $width * 4;
        $previousRow = str_repeat("\0", $rowBytes);
        $rgbRows = '';
        $alphaRows = '';
        $decodedOffset = 0;
        for ($rowIndex = 0; $rowIndex < $height; $rowIndex++) {
            $filter = ord($decoded[$decodedOffset]);
            $filteredRow = substr($decoded, $decodedOffset + 1, $rowBytes);
            $decodedOffset += $rowBytes + 1;
            $row = $filteredRow;

            if ($filter !== 0) {
                for ($i = 0; $i < $rowBytes; $i++) {
                    $left = $i >= 4 ? ord($row[$i - 4]) : 0;
                    $above = ord($previousRow[$i]);
                    $upperLeft = $i >= 4 ? ord($previousRow[$i - 4]) : 0;
                    if ($filter === 1) {
                        $predictor = $left;
                    } elseif ($filter === 2) {
                        $predictor = $above;
                    } elseif ($filter === 3) {
                        $predictor = intdiv($left + $above, 2);
                    } elseif ($filter === 4) {
                        $estimate = $left + $above - $upperLeft;
                        $leftDistance = abs($estimate - $left);
                        $aboveDistance = abs($estimate - $above);
                        $upperLeftDistance = abs($estimate - $upperLeft);
                        $predictor = $leftDistance <= $aboveDistance && $leftDistance <= $upperLeftDistance
                            ? $left
                            : ($aboveDistance <= $upperLeftDistance ? $above : $upperLeft);
                    } else {
                        throw new RuntimeException('Unsupported Star Sneakers logo filter.');
                    }
                    $row[$i] = chr((ord($filteredRow[$i]) + $predictor) & 255);
                }
            }

            $rgbRow = "\0";
            $alphaRow = "\0";
            for ($i = 0; $i < $rowBytes; $i += 4) {
                $rgbRow .= $row[$i] . $row[$i + 1] . $row[$i + 2];
                $alphaRow .= $row[$i + 3];
            }
            $rgbRows .= $rgbRow;
            $alphaRows .= $alphaRow;
            $previousRow = $row;
        }

        return [
            'width' => $width,
            'height' => $height,
            'rgb' => gzcompress($rgbRows, 9),
            'alpha' => gzcompress($alphaRows, 9),
        ];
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

    $fillRect(218, 739, 159, 80, $ink);
    $commands[] = 'q 154 0 0 80 220.5 739 cm /Logo Do Q';
    $fillRect(93, 723, 409, 1, $gold);
    $centeredText(683, 'CERTIFICAT D’AUTHENTICITÉ', 23, 'F2', $ink);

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
    $text(76, 504, (string) ($certificate['model'] ?? ''), 12, 'F2', $ink);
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
    $drawEllipse(297, 118, 43, 43, $gold, 1.5);
    $drawEllipse(297, 118, 37, 37, [0.710, 0.643, 0.490], 0.6);
    $centeredText(126, 'STAR', 8, 'F2', $gold);
    $centeredText(111, 'AUTHENTIQUE', 9, 'F2', $ink);
    $centeredText(97, 'CERTIFIÉ', 8, 'F2', $gold);
    $fillRect(75, 118, 125, 1, [0.790, 0.741, 0.627]);
    $text(82, 143, 'CERTIFICAT ÉMIS PAR', 7, 'F2', $gold);
    $text(82, 125, 'STAR SNEAKERS', 11, 'F2', $ink);
    $fillRect(394, 118, 125, 1, [0.790, 0.741, 0.627]);
    $text(402, 143, 'EXPERTISE', 7, 'F2', $gold);
    $text(402, 125, 'AUTHENTIFICATION', 9, 'F2', $ink);
    $centeredText(56, 'STAR SNEAKERS  •  CERTIFICAT D’AUTHENTICITÉ', 7, 'F2', $muted);

    $logo = $readLogoImage(dirname(__DIR__) . '/public/images/starsneakers/logo-star-sneakers.png');
    $stream = implode("\n", $commands);
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> /XObject << /Logo 7 0 R >> >> /Contents 6 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
        '<< /Type /XObject /Subtype /Image /Width ' . $logo['width'] . ' /Height ' . $logo['height'] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /DecodeParms << /Predictor 15 /Colors 3 /BitsPerComponent 8 /Columns ' . $logo['width'] . ' >> /SMask 8 0 R /Length ' . strlen($logo['rgb']) . " >>\nstream\n" . $logo['rgb'] . "\nendstream",
        '<< /Type /XObject /Subtype /Image /Width ' . $logo['width'] . ' /Height ' . $logo['height'] . ' /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /DecodeParms << /Predictor 15 /Colors 1 /BitsPerComponent 8 /Columns ' . $logo['width'] . ' >> /Length ' . strlen($logo['alpha']) . " >>\nstream\n" . $logo['alpha'] . "\nendstream",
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
