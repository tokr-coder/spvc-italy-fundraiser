<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class ImageProcessor
{
    public function process(string $originalAbs, string $section, array $crop, array $config): string
    {
        $src = $this->load($originalAbs);
        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $x = (int) round(($crop['x'] ?? 0) * $srcW);
        $y = (int) round(($crop['y'] ?? 0) * $srcH);
        $w = (int) round(($crop['w'] ?? 1) * $srcW);
        $h = (int) round(($crop['h'] ?? 1) * $srcH);
        $w = max(1, min($w, $srcW));
        $h = max(1, min($h, $srcH));
        $x = max(0, min($x, $srcW - $w));
        $y = max(0, min($y, $srcH - $h));
        $side = min($w, $h);
        $x += (int) (($w - $side) / 2);
        $y += (int) (($h - $side) / 2);

        $size = (int) ($config['tile_pixel_size'] ?? 400);
        $tile = imagecreatetruecolor($size, $size);
        imagecopyresampled($tile, $src, 0, 0, $x, $y, $size, $size, $side, $side);
        imagedestroy($src);

        if (!empty($config['image_grayscale'])) {
            imagefilter($tile, IMG_FILTER_GRAYSCALE);
        }
        $brightness = (int) ($config['image_brightness'] ?? 0);
        $contrast = (int) ($config['image_contrast'] ?? 0);
        if ($brightness !== 0) {
            imagefilter($tile, IMG_FILTER_BRIGHTNESS, $brightness);
        }
        if ($contrast !== 0) {
            imagefilter($tile, IMG_FILTER_CONTRAST, -$contrast);
        }
        $this->tint($tile, $section, (float) ($config['image_tint_strength'] ?? 0.42));

        $dir = PUBLIC_ROOT . '/storage/processed/' . date('Y/m');
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('The processed tile could not be stored.');
        }
        $rel = 'storage/processed/' . date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.jpg';
        imagejpeg($tile, PUBLIC_ROOT . '/' . $rel, 88);
        imagedestroy($tile);
        return $rel;
    }

    public function publishCopy(string $processedRel, int $tileId): string
    {
        $dir = PUBLIC_ROOT . '/media/tiles';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('The public tile folder is not writable.');
        }
        $rel = 'media/tiles/tile-' . $tileId . '.jpg';
        $src = PUBLIC_ROOT . '/' . ltrim($processedRel, '/');
        if (!is_file($src) || !copy($src, PUBLIC_ROOT . '/' . $rel)) {
            throw new RuntimeException('The approved tile could not be published.');
        }
        return $rel;
    }

    public function unpublish(int $tileId): void
    {
        $path = PUBLIC_ROOT . '/media/tiles/tile-' . $tileId . '.jpg';
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function load(string $path)
    {
        $info = @getimagesize($path);
        if ($info === false) {
            throw new RuntimeException('The original image could not be read.');
        }
        $image = match ($info['mime']) {
            'image/jpeg' => imagecreatefromjpeg($path),
            'image/png' => imagecreatefrompng($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : false,
            'image/gif' => imagecreatefromgif($path),
            default => false,
        };
        if ($image === false) {
            throw new RuntimeException('The original image could not be opened.');
        }
        return $image;
    }

    private function tint($image, string $section, float $strength): void
    {
        $strength = max(0, min(0.85, $strength));
        [$tr, $tg, $tb] = match ($section) {
            'green' => [0, 146, 70],
            'red' => [206, 43, 55],
            default => [245, 245, 240],
        };
        $w = imagesx($image);
        $h = imagesy($image);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $nr = (int) round($r * (1 - $strength) + $tr * $strength);
                $ng = (int) round($g * (1 - $strength) + $tg * $strength);
                $nb = (int) round($b * (1 - $strength) + $tb * $strength);
                imagesetpixel($image, $x, $y, imagecolorallocate($image, $nr, $ng, $nb));
            }
        }
    }
}
