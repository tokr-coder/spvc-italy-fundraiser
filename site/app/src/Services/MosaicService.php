<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;

final class MosaicService
{
    public function config(): array
    {
        $this->ensureLiveIdleColumns();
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
            'live_idle_seconds' => (int) config('mosaic.live_idle_seconds', 60),
            'live_idle_message' => (string) config('mosaic.live_idle_message', 'Buy a Tile'),
            'live_idle_linger_seconds' => (int) config('mosaic.live_idle_linger_seconds', 20),
        ];
    }

    public function ensureLiveIdleColumns(): void
    {
        try {
            $seconds = Database::one("SHOW COLUMNS FROM mosaic_config LIKE 'live_idle_seconds'");
            if (!$seconds) {
                Database::pdo()->exec("ALTER TABLE mosaic_config ADD COLUMN live_idle_seconds INT UNSIGNED NOT NULL DEFAULT 60 AFTER poll_seconds");
            }
            $message = Database::one("SHOW COLUMNS FROM mosaic_config LIKE 'live_idle_message'");
            if (!$message) {
                Database::pdo()->exec("ALTER TABLE mosaic_config ADD COLUMN live_idle_message VARCHAR(190) NOT NULL DEFAULT 'Buy a Tile' AFTER live_idle_seconds");
            }
            $linger = Database::one("SHOW COLUMNS FROM mosaic_config LIKE 'live_idle_linger_seconds'");
            if (!$linger) {
                Database::pdo()->exec("ALTER TABLE mosaic_config ADD COLUMN live_idle_linger_seconds INT UNSIGNED NOT NULL DEFAULT 20 AFTER live_idle_message");
            }
        } catch (\Throwable) {
            // The mosaic_config table is created during install.
        }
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

    public function blockingTileCount(): int
    {
        $row = Database::one(
            "SELECT COUNT(*) AS n FROM mosaic_tiles
             WHERE status NOT IN ('available', 'removed')"
        );
        return (int) ($row['n'] ?? 0);
    }

    public function rebuildGrid(int $rows, int $cols): void
    {
        $this->ensureDetachableTiles();
        if ($this->blockingTileCount() > 0) {
            throw new \RuntimeException('Reset the mosaic before changing rows or columns. Active, pending, or approved tiles are still on the flag.');
        }
        $this->replaceGrid($rows, $cols);
    }

    public function reset(): void
    {
        $this->ensureDetachableTiles();
        $config = $this->config();
        $this->replaceGrid((int) $config['rows_count'], (int) $config['cols_count']);
    }

    private function replaceGrid(int $rows, int $cols): void
    {
        $visible = Database::all('SELECT id FROM mosaic_tiles WHERE public_visible = 1');
        Database::transaction(function () use ($rows, $cols) {
            Database::exec('UPDATE submissions SET moderation_status = "removed", revision_token = NULL, tile_id = NULL, updated_at = NOW() WHERE tile_id IS NOT NULL');
            Database::exec('DELETE FROM tile_reservations');
            Database::exec('UPDATE mosaic_tiles SET reservation_id = NULL, payment_id = NULL, submission_id = NULL');
            Database::exec('UPDATE payments SET tile_id = NULL, reservation_id = NULL WHERE tile_id IS NOT NULL OR reservation_id IS NOT NULL');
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
        $processor = new ImageProcessor();
        foreach ($visible as $tile) {
            $processor->unpublish((int) $tile['id']);
        }
    }

    private function ensureDetachableTiles(): void
    {
        $column = Database::one("SHOW COLUMNS FROM submissions LIKE 'tile_id'");
        if ($column && strtoupper((string) $column['Null']) === 'YES') {
            return;
        }
        Database::pdo()->exec('ALTER TABLE submissions DROP FOREIGN KEY fk_sub_tile');
        Database::pdo()->exec('ALTER TABLE submissions MODIFY tile_id INT UNSIGNED NULL');
        Database::pdo()->exec('ALTER TABLE submissions ADD CONSTRAINT fk_sub_tile FOREIGN KEY (tile_id) REFERENCES mosaic_tiles(id)');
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
            'SELECT t.id, t.row_index, t.col_index, t.flag_section, sp.display_name, sp.is_public
             FROM mosaic_tiles t
             JOIN submissions s ON s.id = t.submission_id
             LEFT JOIN sponsors sp ON sp.id = s.sponsor_id
             WHERE t.public_visible = 1 AND t.status = "approved" AND s.moderation_status = "approved"'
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
                    'name' => !empty($tile['is_public']) ? (string) ($tile['display_name'] ?? '') : '',
                ];
            }, $tiles),
            'approved' => (int) ($counts['approved'] ?? 0),
            'available' => (int) ($counts['available'] ?? 0),
            'total' => (int) ($counts['total'] ?? 0),
            'raised_cents' => $fund['raised_cents'],
            'goal_cents' => $fund['goal_cents'],
            'remaining_cents' => max(0, (int) $fund['goal_cents'] - (int) $fund['raised_cents']),
            'goal_reached' => (int) $fund['raised_cents'] >= (int) $fund['goal_cents'] && (int) $fund['goal_cents'] > 0,
            'announcements' => $announcements,
            'idle_seconds' => max(0, (int) ($config['live_idle_seconds'] ?? 60)),
            'idle_message' => trim((string) ($config['live_idle_message'] ?? 'Buy a Tile')) ?: 'Buy a Tile',
            'idle_linger_seconds' => max(0, (int) ($config['live_idle_linger_seconds'] ?? 20)),
        ];
        $payload['version'] = sha1(json_encode($payload['tiles']) . $payload['approved'] . $payload['raised_cents'] . $payload['goal_cents']);
        return $payload;
    }
}
