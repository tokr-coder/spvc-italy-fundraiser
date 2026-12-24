<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Database;
use App\Services\FundraisingService;
use App\Services\ImageProcessor;
use App\Services\MosaicExportService;
use App\Services\MosaicService;
use App\Services\PaymentService;
use App\Services\SubmissionService;
use App\View;

final class AdminController
{
    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
        View::render('admin/login', ['title' => 'Administrator sign in'], 'plain');
    }

    public function login(): void
    {
        require_post_csrf();
        $email = (string) ($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        if (!Auth::attempt($email, $password)) {
            flash('error', 'Those sign-in details were not accepted.');
            redirect('/admin/login');
        }
        redirect('/admin');
    }

    public function logout(): void
    {
        require_post_csrf();
        Auth::logout();
        redirect('/admin/login');
    }

    public function dashboard(): void
    {
        Auth::requireAdmin();
        View::render('admin/dashboard', [
            'title' => 'Dashboard',
            'dash' => (new FundraisingService())->dashboard(),
        ], 'admin');
    }

    public function content(): void
    {
        Auth::requireAdmin();
        View::render('admin/content', [
            'title' => 'Website content',
            'pages' => Database::all('SELECT * FROM pages ORDER BY slug'),
        ], 'admin');
    }

    public function saveContent(): void
    {
        Auth::requireAdmin();
        require_post_csrf();
        foreach (($_POST['pages'] ?? []) as $slug => $page) {
            Database::exec('UPDATE pages SET title = ?, body = ?, updated_at = NOW() WHERE slug = ?', [
                trim((string) ($page['title'] ?? '')),
                trim((string) ($page['body'] ?? '')),
                $slug,
            ]);
        }
        flash('success', 'Page content saved.');
        redirect('/admin/content');
    }

    public function team(): void
    {
        Auth::requireAdmin();
        View::render('admin/team', [
            'title' => 'Team',
            'members' => Database::all('SELECT * FROM team_members ORDER BY role, sort_order, id'),
        ], 'admin');
    }

    public function saveTeam(): void
    {
        Auth::requireAdmin();
        require_post_csrf();
        if (!empty($_POST['delete_id'])) {
            Database::exec('DELETE FROM team_members WHERE id = ?', [(int) $_POST['delete_id']]);
            flash('success', 'Team member removed.');
            redirect('/admin/team');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $fields = [
            $_POST['role'] ?? 'player',
            trim((string) ($_POST['display_name'] ?? '')),
            trim((string) ($_POST['jersey_number'] ?? '')),
            trim((string) ($_POST['bio'] ?? '')),
            trim((string) ($_POST['fundraising_message'] ?? '')),
            trim((string) ($_POST['photo_path'] ?? 'assets/img/placeholder-team.svg')),
            (int) ($_POST['sort_order'] ?? 0),
            !empty($_POST['is_published']) ? 1 : 0,
            !empty($_POST['consent_on_file']) ? 1 : 0,
        ];
        if ($fields[1] === '') {
            flash('error', 'A display name is required.');
            redirect('/admin/team');
        }
        if ($id) {
            Database::exec(
                'UPDATE team_members SET role=?, display_name=?, jersey_number=?, bio=?, fundraising_message=?, photo_path=?, sort_order=?, is_published=?, consent_on_file=?, updated_at=NOW() WHERE id=?',
                [...$fields, $id]
            );
        } else {
            Database::insert(
                'INSERT INTO team_members (role, display_name, jersey_number, bio, fundraising_message, photo_path, sort_order, is_published, consent_on_file, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
                $fields
            );
        }
        flash('success', 'Team member saved.');
        redirect('/admin/team');
    }

    public function journey(): void
    {
        Auth::requireAdmin();
        $route = Database::one('SELECT * FROM journey_routes WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
        View::render('admin/journey', [
            'title' => 'Journey',
            'route' => $route,
            'segments' => $route ? Database::all('SELECT * FROM journey_segments WHERE route_id = ? ORDER BY sort_order', [$route['id']]) : [],
            'milestones' => $route ? Database::all('SELECT * FROM journey_milestones WHERE route_id = ? ORDER BY sort_order', [$route['id']]) : [],
            'updates' => Database::all('SELECT * FROM journey_updates ORDER BY created_at DESC'),
        ], 'admin');
    }

    public function saveJourney(): void
    {
        Auth::requireAdmin();
        require_post_csrf();
        $action = $_POST['action'] ?? '';
        $route = Database::one('SELECT * FROM journey_routes WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
        if ($action === 'route' && $route) {
            Database::exec(
                'UPDATE journey_routes SET name=?, origin_label=?, destination_label=?, total_km=? WHERE id=?',
                [trim((string) $_POST['name']), trim((string) $_POST['origin_label']), trim((string) $_POST['destination_label']), (float) $_POST['total_km'], $route['id']]
            );
        } elseif ($action === 'segment' && $route) {
            $id = (int) ($_POST['id'] ?? 0);
            $vals = [$route['id'], trim((string) $_POST['title']), trim((string) $_POST['description']), (float) $_POST['start_km'], (float) $_POST['end_km'], (int) round(((float) $_POST['sponsorship']) * 100), (int) $_POST['sort_order']];
            if ($id) {
                Database::exec('UPDATE journey_segments SET title=?, description=?, start_km=?, end_km=?, sponsorship_cents=?, sort_order=? WHERE id=?', [$vals[1], $vals[2], $vals[3], $vals[4], $vals[5], $vals[6], $id]);
            } else {
                Database::insert('INSERT INTO journey_segments (route_id, title, description, start_km, end_km, sponsorship_cents, sort_order, status) VALUES (?, ?, ?, ?, ?, ?, ?, "available")', $vals);
            }
        } elseif ($action === 'delete_segment') {
            Database::exec('DELETE FROM journey_segments WHERE id = ? AND status = "available"', [(int) $_POST['id']]);
        } elseif ($action === 'milestone' && $route) {
            $id = (int) ($_POST['id'] ?? 0);
            $vals = [trim((string) $_POST['title']), trim((string) $_POST['description']), (float) $_POST['km_mark'], (int) round(((float) $_POST['unlock']) * 100), !empty($_POST['is_completed']) ? 1 : 0, (int) $_POST['sort_order']];
            if ($id) {
                Database::exec('UPDATE journey_milestones SET title=?, description=?, km_mark=?, unlock_cents=?, is_completed=?, sort_order=? WHERE id=?', [...$vals, $id]);
            } else {
                Database::insert('INSERT INTO journey_milestones (route_id, title, description, km_mark, unlock_cents, is_completed, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)', [$route['id'], ...$vals]);
            }
        } elseif ($action === 'update') {
            Database::insert(
                'INSERT INTO journey_updates (milestone_id, segment_id, title, body, media_url, media_type, is_published, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $_POST['milestone_id'] !== '' ? (int) $_POST['milestone_id'] : null,
                    $_POST['segment_id'] !== '' ? (int) $_POST['segment_id'] : null,
                    trim((string) $_POST['title']),
                    trim((string) $_POST['body']),
                    trim((string) $_POST['media_url']),
                    $_POST['media_type'] ?? 'none',
                    !empty($_POST['is_published']) ? 1 : 0,
                ]
            );
        }
        flash('success', 'Journey details saved.');
        redirect('/admin/journey');
    }

    public function mosaic(): void
    {
        Auth::requireAdmin();
        $mosaic = new MosaicService();
        View::render('admin/mosaic', [
            'title' => 'Mosaic',
            'config' => $mosaic->config(),
            'tiles' => Database::all(
                'SELECT t.*, s.moderation_status, s.submission_type,
                        CASE WHEN t.public_visible = 1 THEN CONCAT("media/tiles/tile-", t.id, ".jpg") ELSE NULL END AS public_image
                 FROM mosaic_tiles t
                 LEFT JOIN submissions s ON s.id = t.submission_id
                 ORDER BY t.row_index, t.col_index'
            ),
            'blockingTiles' => $mosaic->blockingTileCount(),
        ], 'admin');
    }

    public function saveMosaic(): void
    {
        $admin = Auth::requireAdmin();
        require_post_csrf();
        if (($_POST['action'] ?? '') === 'reset') {
            if (empty($_POST['confirm_reset'])) {
                flash('error', 'Confirm the reset before clearing the mosaic.');
                redirect('/admin/mosaic');
            }
            try {
                (new MosaicService())->reset();
                flash('success', 'Mosaic reset. Every square is available again, and rows and columns can be changed.');
            } catch (\Throwable $e) {
                flash('error', $e->getMessage());
            }
            redirect('/admin/mosaic');
        }
        if (($_POST['action'] ?? '') === 'rerender') {
            try {
                $count = (new SubmissionService())->rerenderTextTiles((int) $admin['id']);
                flash('success', $count . ' text tiles re-rendered.');
            } catch (\Throwable $e) {
                flash('error', $e->getMessage());
            }
            redirect('/admin/mosaic');
        }
        try {
            (new MosaicService())->ensureLiveIdleColumns();
            Database::exec(
                'UPDATE mosaic_config SET tile_price_cents=?, text_max_chars=?, reservation_minutes=?, tile_pixel_size=?, export_tile_size=?, image_grayscale=?, image_brightness=?, image_contrast=?, image_tint_strength=?, poll_seconds=?, live_idle_seconds=?, live_idle_message=?, live_idle_linger_seconds=?, updated_at=NOW() WHERE id=1',
                [
                    (int) round(((float) $_POST['tile_price']) * 100),
                    (int) $_POST['text_max_chars'],
                    (int) $_POST['reservation_minutes'],
                    (int) $_POST['tile_pixel_size'],
                    (int) $_POST['export_tile_size'],
                    !empty($_POST['image_grayscale']) ? 1 : 0,
                    (int) $_POST['image_brightness'],
                    (int) $_POST['image_contrast'],
                    (float) $_POST['image_tint_strength'],
                    (int) $_POST['poll_seconds'],
                    max(0, (int) ($_POST['live_idle_seconds'] ?? 60)),
                    mb_substr(trim((string) ($_POST['live_idle_message'] ?? 'Buy a Tile')) ?: 'Buy a Tile', 0, 190),
                    max(0, (int) ($_POST['live_idle_linger_seconds'] ?? 20)),
                ]
            );
            $rows = (int) $_POST['rows_count'];
            $cols = (int) $_POST['cols_count'];
            $config = (new MosaicService())->config();
            if ($rows !== (int) $config['rows_count'] || $cols !== (int) $config['cols_count']) {
                (new MosaicService())->rebuildGrid($rows, $cols);
            }
            flash('success', 'Mosaic settings saved.');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('/admin/mosaic');
    }

    public function moderation(): void
    {
        Auth::requireAdmin();
        $status = $_GET['status'] ?? 'queue';
        $allowed = ['queue', 'revision_requested', 'approved', 'rejected', 'all'];
        if (!in_array($status, $allowed, true)) {
            $status = 'queue';
        }
        $sql = 'SELECT s.*, t.row_index, t.col_index, t.flag_section, t.status AS tile_status, p.status AS payment_status, p.public_ref, sp.display_name, sp.email
                FROM submissions s
                LEFT JOIN mosaic_tiles t ON t.id = s.tile_id
                JOIN payments p ON p.id = s.payment_id
                JOIN sponsors sp ON sp.id = s.sponsor_id';
        $params = [];
        if ($status === 'queue') {
            $sql .= ' WHERE s.tile_id IS NOT NULL AND s.moderation_status IN ("pending","flagged") AND p.status = "paid"';
        } elseif ($status !== 'all') {
            $sql .= ' WHERE s.tile_id IS NOT NULL AND s.moderation_status = ?';
            $params[] = $status;
        } else {
            $sql .= ' WHERE s.tile_id IS NOT NULL';
        }
        $sql .= $status === 'queue' ? ' ORDER BY s.created_at ASC' : ' ORDER BY s.created_at DESC';
        View::render('admin/moderation', [
            'title' => 'Moderation',
            'items' => Database::all($sql, $params),
            'status' => $status,
        ], 'admin');
    }

    public function review(string $id): void
    {
        Auth::requireAdmin();
        $item = Database::one(
            'SELECT s.*, t.row_index, t.col_index, t.flag_section, t.status AS tile_status, p.status AS payment_status, p.public_ref, p.stripe_checkout_session_id, p.amount_cents,
                    sp.display_name, sp.email, sp.phone, sp.contact_name
             FROM submissions s
             JOIN mosaic_tiles t ON t.id = s.tile_id
             JOIN payments p ON p.id = s.payment_id
             JOIN sponsors sp ON sp.id = s.sponsor_id
             WHERE s.id = ?',
            [(int) $id]
        );
        if (!$item) {
            redirect('/admin/moderation');
        }
        $queueCount = (int) (Database::one(
            'SELECT COUNT(*) AS n FROM submissions s JOIN payments p ON p.id = s.payment_id
             WHERE s.moderation_status IN ("pending","flagged") AND p.status = "paid"'
        )['n'] ?? 0);
        View::render('admin/review', [
            'title' => 'Review submission',
            'item' => $item,
            'media' => Database::one('SELECT * FROM submission_media WHERE submission_id = ? ORDER BY id DESC', [$item['id']]),
            'text' => Database::one('SELECT * FROM text_tile_content WHERE submission_id = ?', [$item['id']]),
            'moderation' => Database::all('SELECT * FROM moderation_results WHERE submission_id = ? ORDER BY id DESC', [$item['id']]),
            'history' => Database::all('SELECT * FROM review_history WHERE submission_id = ? ORDER BY id DESC', [$item['id']]),
            'queueCount' => $queueCount,
        ], 'admin');
    }

    public function reviewAction(string $id): void
    {
        $admin = Auth::requireAdmin();
        require_post_csrf();
        $service = new SubmissionService();
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'approve') {
                $service->approve((int) $id, (int) $admin['id'], $notes);
                flash('success', 'Tile approved.');
            } elseif ($action === 'reject') {
                $token = $service->requestRevision(
                    (int) $id,
                    (int) $admin['id'],
                    $notes !== '' ? $notes : 'Please revise this tile and submit it again.'
                );
                flash('success', 'Sent back for revision. Share this link with the sponsor: ' . url('/mosaic/revise/' . $token));
            } elseif ($action === 'remove') {
                $service->removeApproved((int) $id, (int) $admin['id'], $notes);
                flash('success', 'Tile removed from the public mosaic.');
                redirect('/admin/mosaic');
            } else {
                throw new \RuntimeException('Unknown action.');
            }
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect('/admin/moderation/' . $id);
        }
        $next = Database::one(
            'SELECT s.id FROM submissions s
             JOIN payments p ON p.id = s.payment_id
             WHERE s.moderation_status IN ("pending","flagged") AND p.status = "paid"
             ORDER BY s.created_at ASC
             LIMIT 1'
        );
        redirect($next ? '/admin/moderation/' . $next['id'] : '/admin/moderation');
    }

    public function payments(): void
    {
        Auth::requireAdmin();
        View::render('admin/payments', [
            'title' => 'Payments',
            'payments' => Database::all('SELECT p.*, s.display_name FROM payments p LEFT JOIN sponsors s ON s.id = p.sponsor_id ORDER BY p.created_at DESC'),
        ], 'admin');
    }

    public function paymentAction(string $id): void
    {
        $admin = Auth::requireAdmin();
        require_post_csrf();
        if (($_POST['action'] ?? '') === 'refund') {
            (new PaymentService())->recordRefund((int) $id, trim((string) ($_POST['notes'] ?? 'Refund recorded by administrator.')), (int) $admin['id']);
            flash('success', 'Refund recorded. Stripe remains the source of the original charge.');
        }
        redirect('/admin/payments');
    }

    public function sponsors(): void
    {
        Auth::requireAdmin();
        View::render('admin/sponsors', [
            'title' => 'Sponsors',
            'sponsors' => Database::all('SELECT * FROM sponsors ORDER BY created_at DESC'),
        ], 'admin');
    }

    public function saveSponsors(): void
    {
        Auth::requireAdmin();
        require_post_csrf();
        Database::exec(
            'UPDATE sponsors SET display_name=?, website_url=?, is_public=?, recognition_blurb=?, updated_at=NOW() WHERE id=?',
            [
                trim((string) $_POST['display_name']),
                trim((string) $_POST['website_url']),
                !empty($_POST['is_public']) ? 1 : 0,
                trim((string) $_POST['recognition_blurb']),
                (int) $_POST['id'],
            ]
        );
        flash('success', 'Sponsor recognition updated.');
        redirect('/admin/sponsors');
    }

    public function announcements(): void
    {
        Auth::requireAdmin();
        View::render('admin/announcements', [
            'title' => 'Announcements',
            'items' => Database::all('SELECT * FROM announcements ORDER BY created_at DESC'),
        ], 'admin');
    }

    public function saveAnnouncements(): void
    {
        Auth::requireAdmin();
        require_post_csrf();
        if (!empty($_POST['delete_id'])) {
            Database::exec('DELETE FROM announcements WHERE id = ?', [(int) $_POST['delete_id']]);
        } else {
            Database::insert(
                'INSERT INTO announcements (title, body, is_published, show_on_live, published_at, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW(), NOW())',
                [trim((string) $_POST['title']), trim((string) $_POST['body']), !empty($_POST['is_published']) ? 1 : 0, !empty($_POST['show_on_live']) ? 1 : 0]
            );
        }
        flash('success', 'Announcements updated.');
        redirect('/admin/announcements');
    }

    public function messages(): void
    {
        Auth::requireAdmin();
        Database::exec('UPDATE contact_messages SET is_read = 1');
        View::render('admin/messages', [
            'title' => 'Messages',
            'items' => Database::all('SELECT * FROM contact_messages ORDER BY created_at DESC'),
        ], 'admin');
    }

    public function export(): void
    {
        Auth::requireAdmin();
        $path = (new MosaicExportService())->exportJpeg();
        header('Content-Type: image/jpeg');
        header('Content-Disposition: attachment; filename="italian-flag-mosaic.jpg"');
        readfile($path);
        exit;
    }

    public function settings(): void
    {
        Auth::requireAdmin();
        View::render('admin/settings', [
            'title' => 'Settings',
            'goal' => setting('fundraising_goal_cents', (string) config('fundraising.goal_cents')),
            'email' => setting('contact_email', (string) config('contact.email')),
            'facebook' => setting('social_facebook', ''),
            'instagram' => setting('social_instagram', ''),
            'retention' => setting('original_retention_days', (string) config('privacy.original_retention_days')),
        ], 'admin');
    }

    public function saveSettings(): void
    {
        Auth::requireAdmin();
        require_post_csrf();
        setting_set('fundraising_goal_cents', (string) (int) round(((float) $_POST['goal']) * 100));
        setting_set('contact_email', trim((string) $_POST['email']));
        setting_set('social_facebook', trim((string) $_POST['facebook']));
        setting_set('social_instagram', trim((string) $_POST['instagram']));
        setting_set('original_retention_days', (string) (int) $_POST['retention']);
        flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }

    public function privateMedia(string $kind, string $id): void
    {
        Auth::requireAdmin();
        $submission = Database::one('SELECT * FROM submissions WHERE id = ?', [(int) $id]);
        if (!$submission) {
            http_response_code(404);
            exit;
        }
        $path = '';
        if ($kind === 'original') {
            $media = Database::one('SELECT original_path FROM submission_media WHERE submission_id = ? ORDER BY id DESC', [$submission['id']]);
            $path = $media['original_path'] ?? '';
        } else {
            $path = (new SubmissionService())->processedPath($submission);
        }
        $abs = PUBLIC_ROOT . '/' . ltrim($path, '/');
        if ($path === '' || !is_file($abs)) {
            http_response_code(404);
            exit;
        }
        $mime = mime_content_type($abs) ?: 'image/jpeg';
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($abs);
        exit;
    }
}
