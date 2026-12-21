<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;

final class MosaicService
{
    public function config(): array
    {
        $row = Database::one('SELECT * FROM mosaic_config WHERE id = 1');
        if ($row) {
            return $row;
        }
        return [
            'rows_count' => (int) config('mosaic.default_rows', 18),
            'cols_count' => (int) config('mosaic.default_cols', 30),
            'tile_price_cents' => (int) config('mosaic.tile_price_cents', 2500),
            'currency' => 'CAD',
            'text_max_chars' => (int) config('mosaic.text_max_chars', 90),
            'reservation_minutes' => (int) config('mosaic.reservation_minutes', 30),
            'tile_pixel_size' => (int) config('mosaic.tile_pixel_size', 400),
            'export_tile_size' => (int) config('mosaic.export_tile_size', 160),
            'image_grayscale' => 1,
            'image_brightness' => 8,
            'image_contrast' => 12,
            'image_tint_strength' => 0.42,
            'poll_seconds' => (int) config('mosaic.poll_seconds', 8),
        ];
    }

    public function sectionFor(int $col, int $cols): string
    {
        $third = $cols / 3;
        if ($col < $third) {
            return 'green';
        }
        if ($col < $third * 2) {
            return 'white';
        }
        return 'red';
    }

    public function ensureGrid(): void
    {
        $config = $this->config();
        $count = Database::one('SELECT COUNT(*) AS n FROM mosaic_tiles');
        if ((int) ($count['n'] ?? 0) > 0) {
            return;
        }
        $this->rebuildGrid((int) $config['rows_count'], (int) $config['cols_count']);
    }

    public function rebuildGrid(int $rows, int $cols): void
    {
        $sold = Database::one("SELECT COUNT(*) AS n FROM mosaic_tiles WHERE status <> 'available'");
        if ((int) ($sold['n'] ?? 0) > 0) {
            throw new \RuntimeException('The mosaic size can only change while every tile is still available.');
        }
        Database::transaction(function () use ($rows, $cols) {
            Database::exec('DELETE FROM mosaic_tiles');
            for ($r = 0; $r < $rows; $r++) {
                for ($c = 0; $c < $cols; $c++) {
                    Database::insert(
                        'INSERT INTO mosaic_tiles (row_index, col_index, flag_section, status, public_visible) VALUES (?, ?, ?, ?, 0)',
                        [$r, $c, $this->sectionFor($c, $cols), 'available']
                    );
                }
            }
            Database::exec('UPDATE mosaic_config SET rows_count = ?, cols_count = ?, updated_at = NOW() WHERE id = 1', [$rows, $cols]);
        });
    }

    public function tilesForPublic(): array
    {
        $this->ensureGrid();
        return Database::all(
            'SELECT t.id, t.row_index, t.col_index, t.flag_section, t.status, t.public_visible,
                    s.submission_type, s.moderation_status, sp.display_name, sp.is_public,
                    CASE WHEN t.public_visible = 1 THEN CONCAT("media/tiles/tile-", t.id, ".jpg") ELSE NULL END AS public_image
             FROM mosaic_tiles t
             LEFT JOIN submissions s ON s.id = t.submission_id
             LEFT JOIN sponsors sp ON sp.id = s.sponsor_id
             ORDER BY t.row_index, t.col_index'
        );
    }

    public function publicTile(int $id): ?array
    {
        return Database::one(
            'SELECT t.*, s.submission_type, s.moderation_status, sp.display_name, sp.website_url, sp.is_public, sp.recognition_blurb,
                    txt.headline, txt.message, txt.dedication, txt.organization
             FROM mosaic_tiles t
             JOIN submissions s ON s.id = t.submission_id
             JOIN sponsors sp ON sp.id = s.sponsor_id
             LEFT JOIN text_tile_content txt ON txt.submission_id = s.id
             WHERE t.id = ? AND t.public_visible = 1 AND t.status = "approved" AND s.moderation_status = "approved"',
            [$id]
        );
    }

    public function liveState(): array
    {
        $this->ensureGrid();
        $tiles = Database::all(
            'SELECT id, row_index, col_index, flag_section, UNIX_TIMESTAMP(updated_at) AS touched
             FROM (
                SELECT t.id, t.row_index, t.col_index, t.flag_section, s.updated_at
                FROM mosaic_tiles t
                JOIN submissions s ON s.id = t.submission_id
                WHERE t.public_visible = 1 AND t.status = "approved" AND s.moderation_status = "approved"
             ) approved'
        );
        $config = $this->config();
        $counts = Database::one(
            'SELECT
                COUNT(*) AS total,
                SUM(status = "approved" AND public_visible = 1) AS approved,
                SUM(status = "available") AS available
             FROM mosaic_tiles'
        );
        $announcements = Database::all(
            'SELECT id, title, body FROM announcements WHERE is_published = 1 AND show_on_live = 1 ORDER BY published_at DESC LIMIT 5'
        );
        $fund = (new FundraisingService())->summary();
        $payload = [
            'rows' => (int) $config['rows_count'],
            'cols' => (int) $config['cols_count'],
            'tiles' => array_map(static function (array $tile) {
                return [
                    'id' => (int) $tile['id'],
                    'row' => (int) $tile['row_index'],
                    'col' => (int) $tile['col_index'],
                    'section' => $tile['flag_section'],
                    'src' => '/media/tiles/tile-' . $tile['id'] . '.jpg',
                ];
            }, $tiles),
            'approved' => (int) ($counts['approved'] ?? 0),
            'available' => (int) ($counts['available'] ?? 0),
            'total' => (int) ($counts['total'] ?? 0),
            'raised_cents' => $fund['raised_cents'],
            'goal_cents' => $fund['goal_cents'],
            'announcements' => $announcements,
        ];
        $payload['version'] = sha1(json_encode($payload['tiles']) . $payload['approved'] . $payload['raised_cents']);
        return $payload;
    }
}
