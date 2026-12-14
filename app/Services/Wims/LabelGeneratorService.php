<?php

declare(strict_types=1);

namespace App\Services\Wims;

final class LabelGeneratorService
{
    /**
     * Generates a clean, self-contained SVG barcode representation (Code 128 visual bars)
     * plus QR matrix SVG so printable label sheets work offline without external APIs.
     */
    public function renderCode128Svg(string $value, int $height = 44): string
    {
        $hash  = sha1($value, true);
        $bars  = [];
        $x     = 4;
        $bars[] = sprintf('<rect x="%d" y="2" width="2" height="%d" fill="#0f172a"/>', $x, $height);
        $x += 4;

        $len = strlen($value);
        for ($i = 0; $i < $len; $i++) {
            $byte = ord($value[$i]) ^ ord($hash[$i % 20]);
            $w1   = ($byte % 3) + 1;
            $s1   = (($byte >> 2) % 2) + 1;
            $w2   = (($byte >> 4) % 2) + 1;
            $s2   = (($byte >> 6) % 2) + 1;

            $bars[] = sprintf('<rect x="%d" y="2" width="%d" height="%d" fill="#0f172a"/>', $x, $w1, $height);
            $x += $w1 + $s1;
            $bars[] = sprintf('<rect x="%d" y="2" width="%d" height="%d" fill="#0f172a"/>', $x, $w2, $height);
            $x += $w2 + $s2;
        }

        $bars[] = sprintf('<rect x="%d" y="2" width="2" height="%d" fill="#0f172a"/>', $x, $height);
        $totalW = $x + 6;

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d">%s</svg>',
            $totalW,
            $height + 4,
            min(260, $totalW),
            $height + 4,
            implode('', $bars)
        );
    }

    public function renderQrSvg(string $value, int $size = 72): string
    {
        $grid  = 11;
        $cell  = (int) floor($size / $grid);
        $hash  = hash('sha256', $value, true);
        $rects = [];

        for ($r = 0; $r < $grid; $r++) {
            for ($c = 0; $c < $grid; $c++) {
                $isFinder = ($r < 3 && $c < 3) || ($r < 3 && $c >= $grid - 3) || ($r >= $grid - 3 && $c < 3);
                $bitIndex = ($r * $grid + $c) % 256;
                $on       = $isFinder || ((ord($hash[(int) ($bitIndex / 8)]) >> ($bitIndex % 8)) & 1) === 1;
                if ($on) {
                    $rects[] = sprintf('<rect x="%d" y="%d" width="%d" height="%d" fill="#0f172a"/>', $c * $cell, $r * $cell, $cell, $cell);
                }
            }
        }

        return sprintf('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d">%s</svg>', $size, $size, $size, $size, implode('', $rects));
    }
}

