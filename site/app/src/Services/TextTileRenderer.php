<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class TextTileRenderer
{
    public function render(array $content, string $section, int $styleSeed, int $size = 400): string
    {
        $image = imagecreatetruecolor($size, $size);
        imagealphablending($image, true);
        $palette = $this->palette($section, $styleSeed);
        $bg = imagecolorallocate($image, $palette['bg'][0], $palette['bg'][1], $palette['bg'][2]);
        imagefilledrectangle($image, 0, 0, $size, $size, $bg);
        $this->texture($image, $palette, $styleSeed);

        $headline = trim((string) ($content['headline'] ?? ''));
        $message = trim((string) ($content['message'] ?? ''));
        $org = trim((string) ($content['organization'] ?? ''));
        $dedication = trim((string) ($content['dedication'] ?? ''));
        $lines = array_values(array_filter([$headline, $org, $message, $dedication], static fn($v) => $v !== ''));
        if (!$lines) {
            $lines = ['Thank you'];
        }

        $fontBold = PUBLIC_ROOT . '/assets/fonts/Nunito-Bold.ttf';
        $fontReg = PUBLIC_ROOT . '/assets/fonts/Nunito-Regular.ttf';
        $padding = (int) round($size * 0.1);
        $maxWidth = $size - ($padding * 2);
        $maxHeight = $size - ($padding * 2);
        $fitted = $this->fit($lines, $fontBold, $fontReg, $maxWidth, $maxHeight, $size);
        if ($fitted === null) {
            imagedestroy($image);
            throw new RuntimeException('That message is too long to fit on a tile. Please shorten it.');
        }

        $color = imagecolorallocate($image, $palette['fg'][0], $palette['fg'][1], $palette['fg'][2]);
        $y = (int) (($size - $fitted['height']) / 2) + $fitted['ascent'];
        foreach ($fitted['rows'] as $row) {
            $box = imagettfbbox($row['size'], 0, $row['font'], $row['text']);
            $textWidth = abs($box[2] - $box[0]);
            $x = (int) (($size - $textWidth) / 2);
            imagettftext($image, $row['size'], 0, $x, $y, $color, $row['font'], $row['text']);
            $y += $row['line_height'];
        }

        $dir = PUBLIC_ROOT . '/storage/processed/' . date('Y/m');
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('The text tile could not be stored.');
        }
        $rel = 'storage/processed/' . date('Y/m') . '/text-' . bin2hex(random_bytes(12)) . '.jpg';
        imagejpeg($image, PUBLIC_ROOT . '/' . $rel, 90);
        imagedestroy($image);
        return $rel;
    }

    public function previewDataUri(array $content, string $section, int $styleSeed, int $size = 400): string
    {
        $tmp = sys_get_temp_dir() . '/text-preview-' . bin2hex(random_bytes(6)) . '.jpg';
        $rel = $this->render($content, $section, $styleSeed, $size);
        $abs = PUBLIC_ROOT . '/' . $rel;
        $data = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($abs));
        @unlink($abs);
        @unlink($tmp);
        return $data;
    }

    public function fits(array $content, int $maxChars): bool
    {
        $combined = trim(implode(' ', [
            $content['headline'] ?? '',
            $content['organization'] ?? '',
            $content['message'] ?? '',
            $content['dedication'] ?? '',
        ]));
        return mb_strlen($combined) > 0 && mb_strlen($combined) <= $maxChars + 40;
    }

    private function fit(array $lines, string $fontBold, string $fontReg, int $maxWidth, int $maxHeight, int $tileSize): ?array
    {
        $minSize = max(16, (int) round($tileSize * 0.045));
        for ($base = (int) round($tileSize * 0.11); $base >= $minSize; $base--) {
            $rows = [];
            $height = 0;
            $ascent = 0;
            $ok = true;
            foreach ($lines as $i => $line) {
                $font = $i === 0 ? $fontBold : $fontReg;
                $size = $i === 0 ? $base : max($minSize, (int) round($base * 0.78));
                $wrapped = $this->wrap($line, $font, $size, $maxWidth);
                if ($wrapped === null) {
                    $ok = false;
                    break;
                }
                foreach ($wrapped as $wline) {
                    $box = imagettfbbox($size, 0, $font, $wline);
                    $lineHeight = (int) round($size * 1.28);
                    if ($ascent === 0) {
                        $ascent = abs($box[7]);
                    }
                    $rows[] = ['text' => $wline, 'font' => $font, 'size' => $size, 'line_height' => $lineHeight];
                    $height += $lineHeight;
                }
            }
            if ($ok && $height <= $maxHeight && count($rows) <= 8) {
                return ['rows' => $rows, 'height' => $height, 'ascent' => $ascent];
            }
        }
        return null;
    }

    private function wrap(string $text, string $font, int $size, int $maxWidth): ?array
    {
        $words = preg_split('/\s+/', $text) ?: [];
        $lines = [];
        $current = '';
        foreach ($words as $word) {
            $trial = $current === '' ? $word : $current . ' ' . $word;
            $box = imagettfbbox($size, 0, $font, $trial);
            if (abs($box[2] - $box[0]) <= $maxWidth) {
                $current = $trial;
                continue;
            }
            if ($current === '') {
                return null;
            }
            $lines[] = $current;
            $current = $word;
            $box = imagettfbbox($size, 0, $font, $current);
            if (abs($box[2] - $box[0]) > $maxWidth) {
                return null;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines;
    }

    private function palette(string $section, int $seed): array
    {
        $shift = ($seed % 12) - 6;
        return match ($section) {
            'green' => [
                'bg' => [0 + max(0, $shift), 122 + $shift, 58 + $shift],
                'fg' => [247, 244, 234],
                'tex' => [255, 255, 255],
            ],
            'red' => [
                'bg' => [186 + $shift, 36, 48 + max(0, $shift)],
                'fg' => [255, 248, 244],
                'tex' => [255, 220, 220],
            ],
            default => [
                'bg' => [248 + min(0, $shift), 246, 238],
                'fg' => [28, 36, 32],
                'tex' => [180, 180, 170],
            ],
        };
    }

    private function texture($image, array $palette, int $seed): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $dot = imagecolorallocatealpha($image, $palette['tex'][0], $palette['tex'][1], $palette['tex'][2], 110);
        mt_srand($seed);
        for ($i = 0; $i < 90; $i++) {
            imagefilledellipse($image, mt_rand(0, $w), mt_rand(0, $h), 3, 3, $dot);
        }
        mt_srand();
    }
}
