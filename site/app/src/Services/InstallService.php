<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;

final class InstallService
{
    public function install(string $adminEmail, string $adminPassword, string $adminName = 'Administrator'): void
    {
        $schema = file_get_contents(APP_ROOT . '/database/schema.sql');
        if ($schema === false) {
            throw new \RuntimeException('Schema file is missing.');
        }
        $pdo = Database::pdo();
        foreach (array_filter(array_map('trim', explode(';', $schema))) as $statement) {
            if ($statement !== '' && !str_starts_with($statement, '--')) {
                $pdo->exec($statement);
            }
        }
        $this->seed();
        $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
        $existing = Database::one('SELECT id FROM administrators WHERE email = ?', [strtolower($adminEmail)]);
        if ($existing) {
            Database::exec('UPDATE administrators SET password_hash = ?, name = ?, updated_at = NOW() WHERE id = ?', [$hash, $adminName, $existing['id']]);
        } else {
            Database::insert(
                'INSERT INTO administrators (email, password_hash, name, is_active, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
                [strtolower($adminEmail), $hash, $adminName]
            );
        }
        if (!is_dir(PUBLIC_ROOT . '/storage')) {
            mkdir(PUBLIC_ROOT . '/storage', 0750, true);
        }
        file_put_contents(PUBLIC_ROOT . '/storage/installed.lock', date('c'));
    }

    public function seed(): void
    {
        $pages = [
            'why' => ['Why Italy', 'SPVC U17 Yellow is travelling from Grande Prairie to Italy to play internationally, share a cultural experience, and grow as teammates.'],
            'sponsor' => ['Why sponsor us', 'Local businesses and individuals can support SPVC U17 Yellow through mosaic tiles, named journey sponsorships, and direct donations. Larger sponsorship conversations can start from the contact page.'],
            'contact' => ['Get involved', 'Use the form to ask about sponsorship, volunteering, or the trip.'],
            'team' => ['Meet the team', 'SPVC U17 Yellow is a youth volleyball team from Grande Prairie travelling to Italy. Player names, photos, and profiles will appear here once they are ready to share.'],
        ];
        foreach ($pages as $slug => [$title, $body]) {
            Database::exec(
                'INSERT INTO pages (slug, title, body, updated_at) VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE title = VALUES(title)',
                [$slug, $title, $body]
            );
        }
        setting_set('fundraising_goal_cents', (string) config('fundraising.goal_cents', 1200000));
        setting_set('contact_email', (string) config('contact.email', ''));
        setting_set('social_facebook', (string) config('contact.facebook', ''));
        setting_set('social_instagram', (string) config('contact.instagram', ''));

        if (!Database::one('SELECT id FROM mosaic_config WHERE id = 1')) {
            Database::exec(
                'INSERT INTO mosaic_config (id, rows_count, cols_count, tile_price_cents, currency, text_max_chars, reservation_minutes, tile_pixel_size, export_tile_size, image_grayscale, image_brightness, image_contrast, image_tint_strength, poll_seconds, updated_at)
                 VALUES (1, ?, ?, ?, "CAD", ?, ?, ?, ?, 1, 8, 12, 0.42, ?, NOW())',
                [
                    (int) config('mosaic.default_rows', 11),
                    (int) config('mosaic.default_cols', 18),
                    (int) config('mosaic.tile_price_cents', 3000),
                    (int) config('mosaic.text_max_chars', 90),
                    (int) config('mosaic.reservation_minutes', 30),
                    (int) config('mosaic.tile_pixel_size', 400),
                    (int) config('mosaic.export_tile_size', 160),
                    (int) config('mosaic.poll_seconds', 8),
                ]
            );
        }
        (new MosaicService())->ensureGrid();

        if (!Database::one('SELECT id FROM team_members LIMIT 1')) {
            for ($i = 1; $i <= 8; $i++) {
                Database::insert(
                    'INSERT INTO team_members (role, display_name, jersey_number, bio, fundraising_message, photo_path, sort_order, is_published, consent_on_file, created_at, updated_at)
                     VALUES ("player", ?, ?, ?, ?, ?, ?, 1, 0, NOW(), NOW())',
                    ['Player placeholder ' . $i, (string) $i, 'Biography placeholder. Replace with the player profile after consent is on file.', 'Fundraising message placeholder.', 'assets/img/placeholder-team.svg', $i]
                );
            }
            Database::insert(
                'INSERT INTO team_members (role, display_name, bio, photo_path, sort_order, is_published, consent_on_file, created_at, updated_at)
                 VALUES ("coach", "Coach placeholder", "Coach biography placeholder.", "assets/img/placeholder-coach.svg", 1, 1, 0, NOW(), NOW())'
            );
        }

        if (!Database::one('SELECT id FROM announcements LIMIT 1')) {
            Database::insert(
                'INSERT INTO announcements (title, body, is_published, show_on_live, published_at, created_at, updated_at)
                 VALUES (?, ?, 1, 1, NOW(), NOW(), NOW())',
                ['Campaign placeholder update', 'This announcement is placeholder content. Replace it with real team news from the administration area.']
            );
        }
    }
}
