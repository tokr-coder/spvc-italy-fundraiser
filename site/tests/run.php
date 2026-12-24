<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Database;
use App\Services\InstallService;
use App\Services\MosaicService;
use App\Services\PaymentService;
use App\Services\ReservationService;
use App\Services\TextTileRenderer;
use App\Services\ModerationService;
use App\Services\FundraisingService;

$failures = 0;
function check(bool $ok, string $message) : void {
    global $failures;
    if ($ok) {
        echo "PASS  {$message}\n";
        return;
    }
    $failures++;
    echo "FAIL  {$message}\n";
}

if (!Database::available()) {
    fwrite(STDERR, "Database is not available.\n");
    exit(1);
}

(new InstallService())->install('admin@example.com', 'local-admin-pass', 'Test Admin');
$mosaic = new MosaicService();
$mosaic->ensureGrid();
$config = $mosaic->config();
$tileCount = (int) Database::one('SELECT COUNT(*) AS n FROM mosaic_tiles')['n'];
check($tileCount === ((int)$config['rows_count'] * (int)$config['cols_count']), 'mosaic grid matches configured dimensions');

$tile = Database::one('SELECT id FROM mosaic_tiles WHERE status = "available" ORDER BY id LIMIT 1');
$reservations = new ReservationService();
$first = $reservations->hold((int)$tile['id']);
$conflict = false;
try {
    $reservations->hold((int)$tile['id']);
} catch (Throwable $e) {
    $conflict = true;
}
check($conflict, 'a reserved tile cannot be held twice');

$held = Database::one('SELECT status FROM mosaic_tiles WHERE id = ?', [$tile['id']]);
check($held['status'] === 'reserved', 'held tile is marked reserved');

$payments = new PaymentService();
$payment = $payments->createPending([
    'purpose' => 'tile',
    'amount_cents' => 2500,
    'currency' => 'CAD',
    'email' => 'sponsor@example.com',
    'tile_id' => $tile['id'],
    'reservation_id' => $first['id'],
]);
$suffix = bin2hex(random_bytes(4));
$session = (object) [
    'id' => 'cs_test_' . $suffix,
    'client_reference_id' => $payment['public_ref'],
    'payment_intent' => 'pi_test_' . $suffix,
    'customer_email' => 'sponsor@example.com',
    'customer_details' => (object)['email' => 'sponsor@example.com'],
    'metadata' => (object)['payment_ref' => $payment['public_ref']],
];
$payments->markPaidFromSession($session, (int)$payment['id']);
$paid = Database::one('SELECT status FROM payments WHERE id = ?', [$payment['id']]);
$tileAfter = Database::one('SELECT status, public_visible FROM mosaic_tiles WHERE id = ?', [$tile['id']]);
check($paid['status'] === 'paid', 'payment is recorded as paid');
check($tileAfter['status'] === 'paid_pending' && (int)$tileAfter['public_visible'] === 0, 'paid tile stays hidden until approval');
$fund = (new FundraisingService())->summary();
check($fund['raised_cents'] >= 2500, 'fundraising total includes paid tiles awaiting approval');

$eventId = 'evt_dup_' . $suffix;
$event = (object) ['id' => $eventId, 'type' => 'checkout.session.completed', 'data' => (object)['object' => $session]];
$payments->processEvent($event);
$payments->processEvent($event);
$eventCount = (int) Database::one('SELECT COUNT(*) AS n FROM payment_events WHERE stripe_event_id = ?', [$eventId])['n'];
check($eventCount === 1, 'duplicate webhook events are stored once');

$mod = new ModerationService();
check($mod->normalize('F.u_c k') === 'fuck', 'text normalization collapses spacing and punctuation');
$flagged = $mod->moderateText('hello team');
check($flagged['flagged'] === true, 'text is flagged for human review when AI is unavailable');

$renderer = new TextTileRenderer();
$sample = "James family\nsupports the trip";
check(TextTileRenderer::normalizeMessage("James family\r\nsupports the trip") === $sample, 'message line breaks are preserved');
$rel = $renderer->render(['message' => $sample], 'red', 7, 400);
check(is_file(dirname(__DIR__) . '/' . $rel), 'text tiles render to an image');
$img = imagecreatefromjpeg(dirname(__DIR__) . '/' . $rel);
$ink = textInkBounds($img);
check($ink !== null && ($ink['max_x'] - $ink['min_x']) > 280, 'short messages use most of the tile width');
check($ink !== null && $ink['min_x'] <= 12 && $ink['max_x'] >= 388, 'text sits within a couple of pixels of the tile edges');
imagedestroy($img);

function textInkBounds($image): ?array
{
    $w = imagesx($image);
    $h = imagesy($image);
    $minX = $w;
    $minY = $h;
    $maxX = 0;
    $maxY = 0;
    $found = false;
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgb = imagecolorat($image, $x, $y);
            $r = ($rgb >> 16) & 255;
            $g = ($rgb >> 8) & 255;
            $b = $rgb & 255;
            if ($r > 230 && $g > 220 && $b > 210) {
                $found = true;
                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }
    }
    return $found ? ['min_x' => $minX, 'min_y' => $minY, 'max_x' => $maxX, 'max_y' => $maxY] : null;
}

$processor = new App\Services\ImageProcessor();
$config = $mosaic->config();
$logo = imagecreatetruecolor(400, 400);
imagesavealpha($logo, true);
$clear = imagecolorallocatealpha($logo, 0, 0, 0, 127);
imagefill($logo, 0, 0, $clear);
$mark = imagecolorallocatealpha($logo, 20, 80, 220, 0);
imagefilledrectangle($logo, 150, 150, 249, 249, $mark);
$logoPath = sys_get_temp_dir() . '/transparent-logo.png';
imagepng($logo, $logoPath);
imagedestroy($logo);
check($processor->hasTransparency($logoPath), 'transparent logo is detected');
$speck = imagecreatetruecolor(400, 400);
imagealphablending($speck, false);
imagesavealpha($speck, true);
$opaque = imagecolorallocatealpha($speck, 20, 80, 220, 0);
imagefill($speck, 0, 0, $opaque);
$clearPixel = imagecolorallocatealpha($speck, 0, 0, 0, 127);
imagesetpixel($speck, 0, 0, $clearPixel);
$speckPath = sys_get_temp_dir() . '/speck-transparent.png';
imagepng($speck, $speckPath);
imagedestroy($speck);
check($processor->hasTransparency($speckPath) === false, 'a PNG with only a speck of transparency is not treated as a transparent logo');
$placed = $processor->process($logoPath, 'green', ['x' => -0.25, 'y' => -0.25, 'w' => 1.5, 'h' => 1.5], $config);
$placedImg = imagecreatefromjpeg(dirname(__DIR__) . '/' . $placed);
$corner = imagecolorat($placedImg, 8, 8);
$center = imagecolorat($placedImg, 200, 200);
$cornerG = ($corner >> 8) & 255;
$centerB = $center & 255;
$centerR = ($center >> 16) & 255;
check($cornerG > 100 && (($corner >> 16) & 255) < 40, 'transparent logo sits on the green flag background');
check($centerB > $centerR + 40, 'transparent logo keeps its own colours');
imagedestroy($placedImg);

$pendingPublic = Database::one('SELECT COUNT(*) AS n FROM mosaic_tiles WHERE status = "paid_pending" AND public_visible = 1');
check((int)$pendingPublic['n'] === 0, 'pending content is not public');

$publicTile = Database::one('SELECT id, flag_section FROM mosaic_tiles WHERE status = "available" ORDER BY id LIMIT 1');
$privateTile = Database::one('SELECT id, flag_section FROM mosaic_tiles WHERE status = "available" AND id <> ? ORDER BY id LIMIT 1', [$publicTile['id']]);
$publicSponsor = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
    ['North Peace Credit Union', 'North Peace Credit Union', 'public-live@example.com']
);
$privateSponsor = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 0, NOW(), NOW())',
    ['Hidden Family', 'Hidden Family', 'private-live@example.com']
);
$publicPath = (new TextTileRenderer())->render(['message' => 'Public live tile'], $publicTile['flag_section'], 11, 400);
$privatePath = (new TextTileRenderer())->render(['message' => 'Private live tile'], $privateTile['flag_section'], 12, 400);
$publicPayment = $payments->createPending([
    'purpose' => 'tile',
    'amount_cents' => 2500,
    'currency' => 'CAD',
    'email' => 'public-live@example.com',
    'tile_id' => $publicTile['id'],
    'sponsor_id' => $publicSponsor,
]);
$privatePayment = $payments->createPending([
    'purpose' => 'tile',
    'amount_cents' => 2500,
    'currency' => 'CAD',
    'email' => 'private-live@example.com',
    'tile_id' => $privateTile['id'],
    'sponsor_id' => $privateSponsor,
]);
$publicSubmission = Database::insert(
    'INSERT INTO submissions (tile_id, payment_id, sponsor_id, submission_type, moderation_status, consent_publish, created_at, updated_at)
     VALUES (?, ?, ?, "text", "approved", 1, NOW(), NOW())',
    [$publicTile['id'], $publicPayment['id'], $publicSponsor]
);
$privateSubmission = Database::insert(
    'INSERT INTO submissions (tile_id, payment_id, sponsor_id, submission_type, moderation_status, consent_publish, created_at, updated_at)
     VALUES (?, ?, ?, "text", "approved", 1, NOW(), NOW())',
    [$privateTile['id'], $privatePayment['id'], $privateSponsor]
);
Database::insert(
    'INSERT INTO text_tile_content (submission_id, headline, message, dedication, organization, rendered_path, style_seed, created_at)
     VALUES (?, "", ?, "", "", ?, 11, NOW())',
    [$publicSubmission, 'Public live tile', $publicPath]
);
Database::insert(
    'INSERT INTO text_tile_content (submission_id, headline, message, dedication, organization, rendered_path, style_seed, created_at)
     VALUES (?, "", ?, "", "", ?, 12, NOW())',
    [$privateSubmission, 'Private live tile', $privatePath]
);
$processor->publishCopy($publicPath, (int) $publicTile['id']);
$processor->publishCopy($privatePath, (int) $privateTile['id']);
Database::exec('UPDATE mosaic_tiles SET status = "approved", public_visible = 1, submission_id = ? WHERE id = ?', [$publicSubmission, $publicTile['id']]);
Database::exec('UPDATE mosaic_tiles SET status = "approved", public_visible = 1, submission_id = ? WHERE id = ?', [$privateSubmission, $privateTile['id']]);
$live = $mosaic->liveState();
$liveById = [];
foreach ($live['tiles'] as $liveTile) {
    $liveById[(int) $liveTile['id']] = $liveTile;
}
check(($liveById[(int) $publicTile['id']]['name'] ?? null) === 'North Peace Credit Union', 'live mosaic includes a public sponsor name');
check(($liveById[(int) $privateTile['id']]['name'] ?? null) === '', 'live mosaic hides a private sponsor name');
Database::exec('UPDATE mosaic_config SET live_idle_seconds = 60, live_idle_message = ?, live_idle_linger_seconds = 20 WHERE id = 1', ['Buy a Tile']);
$live = $mosaic->liveState();
check((int) ($live['idle_seconds'] ?? -1) === 60, 'live mosaic defaults the idle wait to 60 seconds');
check(($live['idle_message'] ?? '') === 'Buy a Tile', 'live mosaic defaults the idle message to Buy a Tile');
check((int) ($live['idle_linger_seconds'] ?? -1) === 20, 'live mosaic defaults the idle linger to 20 seconds');
Database::exec('UPDATE mosaic_config SET live_idle_seconds = 12, live_idle_message = ?, live_idle_linger_seconds = 8 WHERE id = 1', ['Scan to sponsor']);
$liveAfterIdle = $mosaic->liveState();
check((int) $liveAfterIdle['idle_seconds'] === 12, 'live mosaic uses the configured idle wait');
check(($liveAfterIdle['idle_message'] ?? '') === 'Scan to sponsor', 'live mosaic uses the configured idle message');
check((int) $liveAfterIdle['idle_linger_seconds'] === 8, 'live mosaic uses the configured idle linger');
check((int) ($liveAfterIdle['goal_cents'] ?? 0) === (int) (new FundraisingService())->summary()['goal_cents'], 'live mosaic thermometer uses the fundraising goal');
check((int) ($liveAfterIdle['remaining_cents'] ?? -1) === max(0, (int) $liveAfterIdle['goal_cents'] - (int) $liveAfterIdle['raised_cents']), 'live mosaic reports the remaining distance to the goal');
check(empty($liveAfterIdle['goal_reached']), 'live mosaic reports the goal as unmet while raised is below the goal');

$resizeBlocked = false;
try {
    $mosaic->rebuildGrid((int)$config['rows_count'], (int)$config['cols_count']);
} catch (Throwable $e) {
    $resizeBlocked = true;
}
check($resizeBlocked, 'active tiles block a mosaic resize');
Database::exec('UPDATE mosaic_tiles SET status = "removed" WHERE status <> "available"');
$mosaic->rebuildGrid((int)$config['rows_count'], (int)$config['cols_count']);
$afterRemovedResize = $mosaic->config();
check((int)$afterRemovedResize['cols_count'] === (int)$config['cols_count'], 'mosaic can be resized after every held tile is removed');
$mosaic->reset();
$afterReset = Database::one('SELECT COUNT(*) AS n FROM mosaic_tiles WHERE status <> "available"');
check((int)$afterReset['n'] === 0, 'reset makes every mosaic square available');
$mosaic->rebuildGrid((int)$config['rows_count'], (int)$config['cols_count'] + 3);
$resized = $mosaic->config();
check((int)$resized['cols_count'] === (int)$config['cols_count'] + 3, 'mosaic can be resized after reset');
$mosaic->rebuildGrid((int)$config['rows_count'], (int)$config['cols_count']);

if ($failures) {
    fwrite(STDERR, "{$failures} checks failed\n");
    exit(1);
}
echo "All checks passed\n";
