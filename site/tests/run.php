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
$rel = $renderer->render(['headline' => 'Go team', 'message' => 'Forza', 'dedication' => '', 'organization' => ''], 'green', 7, 400);
check(is_file(dirname(__DIR__) . '/' . $rel), 'text tiles render to an image');

$pendingPublic = Database::one('SELECT COUNT(*) AS n FROM mosaic_tiles WHERE status = "paid_pending" AND public_visible = 1');
check((int)$pendingPublic['n'] === 0, 'pending content is not public');

if ($failures) {
    fwrite(STDERR, "{$failures} checks failed\n");
    exit(1);
}
echo "All checks passed\n";
