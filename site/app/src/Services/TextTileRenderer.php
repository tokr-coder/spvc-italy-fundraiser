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

        $message = self::messageFromContent($content);
        if ($message === '') {
            $message = 'Thank you';
        }

        $font = PUBLIC_ROOT . '/assets/fonts/Nunito-Bold.ttf';
        $padding = max(3, (int) round($size * 0.01));
        $maxWidth = $size - ($padding * 2);
        $maxHeight = $size - ($padding * 2);
        $fitted = $this->fit($message, $font, $maxWidth, $maxHeight, $size);
        if ($fitted === null) {
            imagedestroy($image);
            throw new RuntimeException('That message is too long to fit on a tile. Please shorten it.');
        }

        $color = imagecolorallocate($image, $palette['fg'][0], $palette['fg'][1], $palette['fg'][2]);
        $y = (int) (($size - $fitted['height']) / 2) + $fitted['ascent'];
        foreach ($fitted['rows'] as $row) {
            if ($row['text'] !== '') {
                $box = imagettfbbox($row['size'], 0, $font, $row['text']);
                $textWidth = abs($box[2] - $box[0]);
                $x = (int) (($size - $textWidth) / 2);
                imagettftext($image, $row['size'], 0, $x, $y, $color, $font, $row['text']);
            }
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
        $rel = $this->render($content, $section, $styleSeed, $size);
        $abs = PUBLIC_ROOT . '/' . $rel;
        $data = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($abs));
        @unlink($abs);
        return $data;
    }

    public function fits(array $content, int $maxChars): bool
    {
        $message = self::messageFromContent($content);
        return $message !== '' && mb_strlen($message) <= $maxChars;
    }

    public static function normalizeMessage(string $message): string
    {
        $message = str_replace(["\r\n", "\r"], "\n", $message);
        $lines = array_map(static fn(string $line): string => trim($line), explode("\n", $message));
        $normalized = [];
        $blank = false;
        foreach ($lines as $line) {
            if ($line === '') {
                if ($normalized && !$blank) {
                    $normalized[] = '';
                    $blank = true;
                }
                continue;
            }
            $normalized[] = $line;
            $blank = false;
        }
        return trim(implode("\n", $normalized));
    }

    public static function messageFromContent(array $content): string
    {
        $message = self::normalizeMessage((string) ($content['message'] ?? ''));
        $legacy = [];
        foreach (['headline', 'organization', 'dedication'] as $key) {
            $value = self::normalizeMessage((string) ($content[$key] ?? ''));
            if ($value !== '') {
                $legacy[] = $value;
            }
        }
        if (!$legacy) {
            return $message;
        }
        $parts = [];
        foreach (['headline', 'organization'] as $key) {
            $value = self::normalizeMessage((string) ($content[$key] ?? ''));
            if ($value !== '') {
                $parts[] = $value;
            }
        }
        if ($message !== '') {
            $parts[] = $message;
        }
        $dedication = self::normalizeMessage((string) ($content['dedication'] ?? ''));
        if ($dedication !== '') {
            $parts[] = $dedication;
        }
        return implode("\n", $parts);
    }

    private function fit(string $message, string $font, int $maxWidth, int $maxHeight, int $tileSize): ?array
    {
        $minSize = max(12, (int) round($tileSize * 0.035));
        $maxSize = max($minSize, (int) round($tileSize * 0.42));
        for ($size = $maxSize; $size >= $minSize; $size--) {
            $wrapped = $this->wrapMessage($message, $font, $size, $maxWidth);
            if ($wrapped === null) {
                continue;
            }
            $rows = [];
            $height = 0;
            $ascent = 0;
            foreach ($wrapped as $line) {
                $lineHeight = (int) round($size * ($line === '' ? 0.55 : 1.12));
                if ($line !== '' && $ascent === 0) {
                    $box = imagettfbbox($size, 0, $font, $line);
                    $ascent = abs($box[7]);
                }
                $rows[] = ['text' => $line, 'size' => $size, 'line_height' => $lineHeight];
                $height += $lineHeight;
            }
            if ($ascent === 0) {
                $ascent = (int) round($size * 0.8);
            }
            if ($height <= $maxHeight) {
                return ['rows' => $rows, 'height' => $height, 'ascent' => $ascent];
            }
        }
        return null;
    }

    private function wrapMessage(string $message, string $font, int $size, int $maxWidth): ?array
    {
        $lines = [];
        foreach (explode("\n", $message) as $paragraph) {
            if ($paragraph === '') {
                $lines[] = '';
                continue;
            }
            $wrapped = $this->wrap($paragraph, $font, $size, $maxWidth);
            if ($wrapped === null) {
                return null;
            }
            foreach ($wrapped as $line) {
                $lines[] = $line;
            }
        }
        return $lines;
    }

    private function wrap(string $text, string $font, int $size, int $maxWidth): ?array
    {
        $words = preg_split('/[^\S\n]+/u', $text) ?: [];
        $lines = [];
        $current = '';
        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }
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
