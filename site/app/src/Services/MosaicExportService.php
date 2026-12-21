<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;
use RuntimeException;

final class MosaicExportService
{
    public function exportJpeg(): string
    {
        $config = (new MosaicService())->config();
        $tile = (int) $config['export_tile_size'];
        $cols = (int) $config['cols_count'];
        $rows = (int) $config['rows_count'];
        $width = $cols * $tile;
        $height = $rows * $tile;
        $canvas = imagecreatetruecolor($width, $height);
        $tiles = Database::all('SELECT * FROM mosaic_tiles ORDER BY row_index, col_index');
        foreach ($tiles as $row) {
            $dx = ((int) $row['col_index']) * $tile;
            $dy = ((int) $row['row_index']) * $tile;
            $public = PUBLIC_ROOT . '/media/tiles/tile-' . $row['id'] . '.jpg';
            if ((int) $row['public_visible'] === 1 && is_file($public)) {
                $src = imagecreatefromjpeg($public);
                imagecopyresampled($canvas, $src, $dx, $dy, 0, 0, $tile, $tile, imagesx($src), imagesy($src));
                imagedestroy($src);
                continue;
            }
            [$r, $g, $b] = match ($row['flag_section']) {
                'green' => [0, 146, 70],
                'red' => [206, 43, 55],
                default => [255, 255, 255],
            };
            $color = imagecolorallocate($canvas, $r, $g, $b);
            imagefilledrectangle($canvas, $dx, $dy, $dx + $tile - 1, $dy + $tile - 1, $color);
        }
        $dir = PUBLIC_ROOT . '/storage/cache';
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Export folder is not writable.');
        }
        $path = $dir . '/mosaic-export.jpg';
        imagejpeg($canvas, $path, 90);
        imagedestroy($canvas);
        return $path;
    }
}
