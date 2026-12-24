<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class ImageProcessor
{
    public function process(string $originalAbs, string $section, array $crop, array $config): string
    {
        $src = $this->load($originalAbs);
        $size = (int) ($config['tile_pixel_size'] ?? 400);
        $tile = $this->compose($src, $section, $crop, $size);
        imagedestroy($src);

        $transparent = !empty($tile['transparent']);
        $image = $tile['image'];
        if (!$transparent) {
            if (!empty($config['image_grayscale'])) {
                imagefilter($image, IMG_FILTER_GRAYSCALE);
            }
            $brightness = (int) ($config['image_brightness'] ?? 0);
            $contrast = (int) ($config['image_contrast'] ?? 0);
            if ($brightness !== 0) {
                imagefilter($image, IMG_FILTER_BRIGHTNESS, $brightness);
            }
            if ($contrast !== 0) {
                imagefilter($image, IMG_FILTER_CONTRAST, -$contrast);
            }
            $this->tint($image, $section, (float) ($config['image_tint_strength'] ?? 0.42));
        }

        $dir = PUBLIC_ROOT . '/storage/processed/' . date('Y/m');
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('The processed tile could not be stored.');
        }
        $rel = 'storage/processed/' . date('Y/m') . '/' . bin2hex(random_bytes(16)) . '.jpg';
        imagejpeg($image, PUBLIC_ROOT . '/' . $rel, 88);
        imagedestroy($image);
        return $rel;
    }

    public function previewDataUri(string $originalAbs, string $section, array $crop, array $config): string
    {
        $rel = $this->process($originalAbs, $section, $crop, $config);
        $abs = PUBLIC_ROOT . '/' . $rel;
        $data = 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($abs));
        @unlink($abs);
        return $data;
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

    public function hasTransparency(string $path): bool
    {
        $image = $this->load($path);
        $found = $this->imageHasTransparency($image);
        imagedestroy($image);
        return $found;
    }

    private function compose($src, string $section, array $crop, int $size): array
    {
        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $cropX = (float) ($crop['x'] ?? 0);
        $cropY = (float) ($crop['y'] ?? 0);
        $cropW = (float) ($crop['w'] ?? 1);
        $cropH = (float) ($crop['h'] ?? 1);
        if ($cropW <= 0 || $cropH <= 0) {
            $cropX = 0;
            $cropY = 0;
            $cropW = 1;
            $cropH = 1;
        }

        $tile = imagecreatetruecolor($size, $size);
        imagealphablending($tile, true);
        [$br, $bg, $bb] = $this->sectionColor($section);
        $background = imagecolorallocate($tile, $br, $bg, $bb);
        imagefilledrectangle($tile, 0, 0, $size, $size, $background);

        $destX = (int) round((-$cropX / $cropW) * $size);
        $destY = (int) round((-$cropY / $cropH) * $size);
        $destW = max(1, (int) round($size / $cropW));
        $destH = max(1, (int) round($size / $cropH));
        imagecopyresampled($tile, $src, $destX, $destY, 0, 0, $destW, $destH, $srcW, $srcH);

        return [
            'image' => $tile,
            'transparent' => $this->imageHasTransparency($src),
        ];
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
        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        return $image;
    }

    private function imageHasTransparency($image): bool
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $step = max(1, (int) floor(min($w, $h) / 500));
        $sampled = 0;
        $transparent = 0;
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $sampled++;
                $alpha = (imagecolorat($image, $x, $y) >> 24) & 0x7F;
                if ($alpha > 0) {
                    $transparent++;
                }
            }
        }
        // A logo needs a real transparent area. A few stray transparent pixels
        // should still get the normal mosaic tint.
        return $sampled > 0 && ($transparent / $sampled) >= 0.02;
    }

    private function sectionColor(string $section): array
    {
        return match ($section) {
            'green' => [0, 146, 70],
            'red' => [206, 43, 55],
            default => [245, 245, 240],
        };
    }

    private function tint($image, string $section, float $strength): void
    {
        $strength = max(0, min(0.85, $strength));
        [$tr, $tg, $tb] = $this->sectionColor($section);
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
