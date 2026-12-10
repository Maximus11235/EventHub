<?php

declare(strict_types=1);

namespace App\Support;

final class QrSvgHelper
{
    public static function dataUri(string $texto): string
    {
        $payload = $texto !== '' ? $texto : 'EVENTHUB-QR';
        $size = 21;
        $matrix = array_fill(0, $size, array_fill(0, $size, false));

        $markFinder = static function (int $startRow, int $startCol) use (&$matrix): void {
            for ($r = 0; $r < 7; $r++) {
                for ($c = 0; $c < 7; $c++) {
                    $isBorder = ($r === 0 || $r === 6 || $c === 0 || $c === 6);
                    $isCenter = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                    $matrix[$startRow + $r][$startCol + $c] = $isBorder || $isCenter;
                }
            }
        };

        $markFinder(0, 0);
        $markFinder(0, $size - 7);
        $markFinder($size - 7, 0);

        $hash = crc32($payload);
        $len = strlen($payload);

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                $inTopLeft = ($r < 8 && $c < 8);
                $inTopRight = ($r < 8 && $c >= $size - 8);
                $inBottomLeft = ($r >= $size - 8 && $c < 8);
                if ($inTopLeft || $inTopRight || $inBottomLeft) {
                    continue;
                }

                $charCode = ord($payload[($r * $size + $c) % $len]);
                $bit = ((($hash >> (($r + $c) % 24)) ^ ($charCode * ($r + 3) + $c * 7)) & 1);
                $matrix[$r][$c] = ($bit === 1);
            }
        }

        $rects = '';
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + 2;
                    $y = $r + 2;
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\"/>";
                }
            }
        }

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 25 25\" shape-rendering=\"crispEdges\"><rect width=\"25\" height=\"25\" fill=\"#ffffff\"/><g fill=\"#111111\">{$rects}</g></svg>";
        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }

    public static function minimapUrl(float $lat, float $lon): string
    {
        $latitude = $lat !== 0.0 ? $lat : -16.6869;
        $longitude = $lon !== 0.0 ? $lon : -49.2648;
        return "https://maps.google.com/maps?q={$latitude},{$longitude}&hl=pt-BR&z=15&output=embed";
    }
}
