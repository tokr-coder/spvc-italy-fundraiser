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
            'home' => ['A team journey from Grande Prairie to Pordenone', "This site helps a youth volleyball team from Grande Prairie, Alberta raise funds for a trip to Pordenone, Italy. Replace this placeholder with the team's own introduction when the details are ready."],
            'why' => ['Why we are going', "The trip is an opportunity to play volleyball internationally, experience another culture, and grow as teammates. Replace this placeholder with the team's goals, learning hopes, and community benefits."],
            'italy' => ['Discover Italy', "Pordenone sits in Friuli Venezia Giulia in north-east Italy. Use this page for destination notes, food, culture, and places the team may visit. Photos here are placeholders until real trip images are supplied."],
            'sponsor' => ['Why sponsor us', "Local businesses and individuals can support youth sport through mosaic tiles, journey segments, and direct donations. Larger sponsorship conversations can start from the contact page."],
            'contact' => ['Get involved', "Use the form to ask about sponsorship, volunteering, or the trip. Social links can be added in settings when the team's accounts are ready to share."],
            'team' => ['Meet the team', "Player and coach profiles will appear here once names, photos, and consent are supplied. Placeholder cards are shown until then."],
        ];
        foreach ($pages as $slug => [$title, $body]) {
            Database::exec(
                'INSERT INTO pages (slug, title, body, updated_at) VALUES (?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE title = VALUES(title)',
                [$slug, $title, $body]
            );
        }
        setting_set('fundraising_goal_cents', (string) config('fundraising.goal_cents', 2500000));
        setting_set('contact_email', (string) config('contact.email', ''));
        setting_set('social_facebook', (string) config('contact.facebook', ''));
        setting_set('social_instagram', (string) config('contact.instagram', ''));

        if (!Database::one('SELECT id FROM mosaic_config WHERE id = 1')) {
            Database::exec(
                'INSERT INTO mosaic_config (id, rows_count, cols_count, tile_price_cents, currency, text_max_chars, reservation_minutes, tile_pixel_size, export_tile_size, image_grayscale, image_brightness, image_contrast, image_tint_strength, poll_seconds, updated_at)
                 VALUES (1, ?, ?, ?, "CAD", ?, ?, ?, ?, 1, 8, 12, 0.42, ?, NOW())',
                [
                    (int) config('mosaic.default_rows', 18),
                    (int) config('mosaic.default_cols', 30),
                    (int) config('mosaic.tile_price_cents', 2500),
                    (int) config('mosaic.text_max_chars', 90),
                    (int) config('mosaic.reservation_minutes', 30),
                    (int) config('mosaic.tile_pixel_size', 400),
                    (int) config('mosaic.export_tile_size', 160),
                    (int) config('mosaic.poll_seconds', 8),
                ]
            );
        }
        (new MosaicService())->ensureGrid();

        if (!Database::one('SELECT id FROM journey_routes LIMIT 1')) {
            $routeId = Database::insert(
                'INSERT INTO journey_routes (name, origin_label, destination_label, total_km, is_active) VALUES (?, ?, ?, ?, 1)',
                ['Grande Prairie to Pordenone', 'Grande Prairie, Alberta', 'Pordenone, Italy', 8200]
            );
            $segments = [
                ['Leave the Peace Country', 0, 1200, 25000],
                ['Cross Canada', 1200, 3400, 35000],
                ['Atlantic crossing', 3400, 6800, 50000],
                ['Arrive in Italy', 6800, 8200, 30000],
            ];
            foreach ($segments as $i => [$title, $start, $end, $cents]) {
                Database::insert(
                    'INSERT INTO journey_segments (route_id, title, description, start_km, end_km, sponsorship_cents, sort_order, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, "available")',
                    [$routeId, $title, 'Placeholder segment. Update the route in administration when the travel plan is confirmed.', $start, $end, $cents, $i + 1]
                );
            }
            $milestones = [
                ['Campaign launch', 0, 0],
                ['Quarter of the way', 2050, 625000],
                ['Halfway there', 4100, 1250000],
                ['Arrival in Pordenone', 8200, 2500000],
            ];
            foreach ($milestones as $i => [$title, $km, $cents]) {
                Database::insert(
                    'INSERT INTO journey_milestones (route_id, title, description, km_mark, unlock_cents, is_completed, sort_order)
                     VALUES (?, ?, ?, ?, ?, 0, ?)',
                    [$routeId, $title, 'Placeholder milestone. Add photos and stories from administration.', $km, $cents, $i + 1]
                );
            }
        }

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
