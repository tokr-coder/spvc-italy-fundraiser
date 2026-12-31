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
use App\Services\SubmissionService;
use App\Services\StripeService;
use App\Services\JourneyService;
use App\Services\SponsorLogoService;
use App\Services\SponsorBoardService;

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

function setOpenRouterConfig(string $apiKey, string $baseUrl): void
{
    $GLOBALS['config']['openrouter']['api_key'] = $apiKey;
    $GLOBALS['config']['openrouter']['base_url'] = $baseUrl;
}

function startOpenRouterMock(int $port): mixed
{
    $script = __DIR__ . '/openrouter-mock.php';
    $log = sys_get_temp_dir() . '/openrouter-mock.log';
    $proc = proc_open(
        ['php', '-S', '127.0.0.1:' . $port, $script],
        [
            0 => ['pipe', 'r'],
            1 => ['file', $log, 'w'],
            2 => ['file', $log, 'a'],
        ],
        $pipes
    );
    if (!is_resource($proc)) {
        fwrite(STDERR, "Could not start the OpenRouter mock server.\n");
        exit(1);
    }
    for ($i = 0; $i < 50; $i++) {
        $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
        if ($fp) {
            fclose($fp);
            return $proc;
        }
        usleep(100000);
    }
    proc_terminate($proc);
    fwrite(STDERR, "OpenRouter mock server did not start.\n");
    exit(1);
}

function createTextCheckout(string $message, string $email): array
{
    $tile = Database::one('SELECT * FROM mosaic_tiles WHERE status = "available" ORDER BY id LIMIT 1');
    $submissions = new SubmissionService();
    $sponsorId = $submissions->createSponsor([
        'display_name' => 'Test Sponsor',
        'contact_name' => 'Test Sponsor',
        'email' => $email,
        'is_public' => 1,
    ]);
    $reservation = (new ReservationService())->hold((int) $tile['id']);
    $payment = (new PaymentService())->createPending([
        'purpose' => 'tile',
        'amount_cents' => 2500,
        'currency' => 'CAD',
        'email' => $email,
        'tile_id' => $tile['id'],
        'reservation_id' => $reservation['id'],
        'sponsor_id' => $sponsorId,
    ]);
    $submissionId = $submissions->attachToPayment($payment, [
        'type' => 'text',
        'consent' => true,
        'text' => [
            'headline' => '',
            'message' => $message,
            'dedication' => '',
            'organization' => '',
        ],
    ]);
    return [
        'tile' => $tile,
        'payment' => $payment,
        'submission_id' => $submissionId,
        'email' => $email,
    ];
}

function payCheckout(array $checkout): void
{
    $suffix = bin2hex(random_bytes(4));
    $session = (object) [
        'id' => 'cs_test_' . $suffix,
        'client_reference_id' => $checkout['payment']['public_ref'],
        'payment_intent' => 'pi_test_' . $suffix,
        'customer_email' => $checkout['email'],
        'customer_details' => (object) ['email' => $checkout['email']],
        'metadata' => (object) ['payment_ref' => $checkout['payment']['public_ref']],
    ];
    (new PaymentService())->markPaidFromSession($session, (int) $checkout['payment']['id']);
}

function tileState(int $tileId): array
{
    return Database::one('SELECT status, public_visible FROM mosaic_tiles WHERE id = ?', [$tileId]);
}

function submissionState(int $submissionId): array
{
    return Database::one('SELECT moderation_status FROM submissions WHERE id = ?', [$submissionId]);
}

if (!Database::available()) {
    fwrite(STDERR, "Database is not available.\n");
    exit(1);
}

(new InstallService())->install('admin@example.com', 'local-admin-pass', 'Test Admin');
$emptyBoard = (new SponsorBoardService())->board();
check($emptyBoard['major'] === [] && $emptyBoard['smaller'] === [], 'empty sponsor records hide both carousel groups');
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

$stripe = new StripeService();
$tileCheckout = $stripe->checkoutSessionParams($payment, '/checkout/success', '/checkout/cancel');
check(($tileCheckout['payment_intent_data']['description'] ?? null) === 'SPVC Italy Trip Donation', 'Checkout PaymentIntent description is the Dashboard payment description');
check(($tileCheckout['metadata']['campaign'] ?? null) === 'SPVC Italy', 'Checkout session metadata includes campaign=SPVC Italy');
check(($tileCheckout['payment_intent_data']['metadata']['campaign'] ?? null) === 'SPVC Italy', 'PaymentIntent metadata includes campaign=SPVC Italy for Dashboard filters');
check(($tileCheckout['metadata']['payment_ref'] ?? null) === $payment['public_ref'], 'Checkout session metadata keeps the payment reference');
check(($tileCheckout['payment_intent_data']['metadata']['payment_ref'] ?? null) === $payment['public_ref'], 'PaymentIntent metadata keeps the payment reference');
check(($tileCheckout['metadata']['purpose'] ?? null) === 'tile', 'Checkout session metadata keeps the payment purpose');
check(($tileCheckout['payment_intent_data']['metadata']['tile_id'] ?? null) === (string) $tile['id'], 'PaymentIntent metadata includes the tile id');
check(!isset($tileCheckout['metadata']['email']) && !isset($tileCheckout['payment_intent_data']['metadata']['email']), 'Checkout metadata omits the sponsor email');
check(!isset($tileCheckout['metadata']['stripe_customer_email']) && !isset($tileCheckout['payment_intent_data']['metadata']['stripe_customer_email']), 'Checkout metadata omits the Stripe customer email');
check(($tileCheckout['metadata'] ?? null) === ($tileCheckout['payment_intent_data']['metadata'] ?? null), 'Checkout session and PaymentIntent metadata match');

$donationPayment = $payments->createPending([
    'purpose' => 'donation',
    'amount_cents' => 1500,
    'currency' => 'CAD',
    'email' => 'donor@example.com',
]);
$donationCheckout = $stripe->checkoutSessionParams($donationPayment, '/checkout/success', '/donate');
check(($donationCheckout['payment_intent_data']['description'] ?? null) === 'SPVC Italy Trip Donation', 'donation Checkout uses the same Dashboard payment description');
check(($donationCheckout['payment_intent_data']['metadata']['campaign'] ?? null) === 'SPVC Italy', 'donation PaymentIntent metadata includes campaign=SPVC Italy');
check(!isset($donationCheckout['payment_intent_data']['metadata']['tile_id']), 'donation PaymentIntent metadata omits tile id when none is set');
check(($donationCheckout['payment_intent_data']['metadata']['purpose'] ?? null) === 'donation', 'donation PaymentIntent metadata keeps the payment purpose');

$segmentPayment = $payments->createPending([
    'purpose' => 'journey_segment',
    'amount_cents' => 5000,
    'currency' => 'CAD',
    'email' => 'segment@example.com',
    'segment_id' => 7,
]);
$segmentCheckout = $stripe->checkoutSessionParams($segmentPayment, '/checkout/success', '/journey');
check(($segmentCheckout['payment_intent_data']['metadata']['segment_id'] ?? null) === '7', 'journey segment PaymentIntent metadata includes the segment id');
check(($segmentCheckout['payment_intent_data']['description'] ?? null) === StripeService::PAYMENT_DESCRIPTION, 'journey segment Checkout uses the Dashboard payment description');

$supportPayment = $payments->createPending([
    'purpose' => 'journey_distance',
    'amount_cents' => 5000,
    'currency' => 'CAD',
    'email' => 'support@example.com',
    'metadata' => [
        'journey_blurb' => 'venice',
        'journey_aspect' => 'meals',
        'journey_label' => 'Venice · Meals',
    ],
]);
$supportCheckout = $stripe->checkoutSessionParams($supportPayment, '/checkout/success', '/journey');
check(($supportCheckout['payment_intent_data']['metadata']['journey_aspect'] ?? null) === 'meals', 'named journey sponsorship metadata includes the chosen aspect');
check(($supportCheckout['payment_intent_data']['description'] ?? null) === StripeService::PAYMENT_DESCRIPTION, 'named journey sponsorship Checkout uses the Dashboard payment description');
check(journey_sponsorship_choice('venice', 'hotel')['aspect_label'] === 'Sponsor Hotel', 'Venice hotel is a named journey sponsorship');
check(journey_sponsorship_choice('venice', 'vehicles') !== null && journey_sponsorship_choice('venice', 'evening-activity') !== null, 'Venice vehicles and evening activity are named journey sponsorships');
check(journey_sponsorship_choice('venice', 'meals') === null && journey_sponsorship_choice('venice', 'travel') === null, 'Venice no longer offers the old meals and travel items');
check(journey_sponsorship_choice('venice', 'entrance-fees') === null, 'Venice does not offer entrance fees without a named paid admission');
check(journey_sponsorship_choice('verona', 'hotel')['aspect_label'] === 'Sponsor Hotel' && journey_sponsorship_choice('verona', 'lunch') !== null && journey_sponsorship_choice('verona', 'group-activity') !== null && journey_sponsorship_choice('verona', 'supper') !== null, 'Verona keeps hotel and adds lunch, group activity, and supper');
check(journey_sponsorship_choice('verona', 'meals') === null && journey_sponsorship_choice('verona', 'travel') === null && journey_sponsorship_choice('verona', 'entrance-fees') === null, 'Verona drops the old meals and travel items');
check(journey_sponsorship_choice('getting-there', 'edmonton-toronto')['aspect_label'] === 'Sponsor Edmonton - Toronto', 'getting there sponsors the Edmonton to Toronto flight leg');
check(journey_sponsorship_choice('getting-there', 'toronto-zurich')['aspect_label'] === 'Sponsor Toronto - Zurich', 'getting there sponsors the Toronto to Zurich flight leg');
check(journey_sponsorship_choice('getting-there', 'zurich-venice')['aspect_label'] === 'Sponsor Zurich - Venice', 'getting there sponsors the Zurich to Venice flight leg');
check(journey_sponsorship_choice('getting-there', 'flights') === null, 'getting there no longer offers a single flights item');
check(journey_sponsorship_choice('getting-there', 'ground-travel') === null, 'getting there does not sponsor family travel to Edmonton');
check(journey_sponsorship_choice('getting-there', 'meals') === null, 'getting there is limited to the flight journey');
check(journey_sponsorship_choice('pordenone', 'accommodations')['aspect_label'] === 'Sponsor Accommodations' && journey_sponsorship_choice('pordenone', 'meals')['aspect_label'] === 'Sponsor Meals', 'Pordenone lodging and meals stay because the itinerary has the team paying for B&Bs');
check(journey_sponsorship_choice('pordenone', 'sightseeing')['aspect_label'] === 'Sponsor Sightseeing', 'Pordenone sightseeing is a named journey sponsorship');
check(journey_sponsorship_choice('pordenone', 'tournament')['aspect_label'] === 'Sponsor Tournament', 'Pordenone keeps tournament sponsorship');
check(journey_sponsorship_choice('pordenone', 'hotel') === null && journey_sponsorship_choice('pordenone', 'travel') === null, 'Pordenone no longer offers the old hotel and travel items');
check(journey_split_cents(100, 3) === [33, 33, 34], 'leftover cents go on the last journey item');
$goalModel = journey_goal_model(
    ['goal_cents' => 1200000],
    ['rows_count' => 11, 'cols_count' => 18, 'tile_price_cents' => 3000]
);
check($goalModel['mosaic_goal_cents'] === 594000, 'mosaic goal is tiles times tile price');
check($goalModel['journey_goal_cents'] === 606000, 'journey goal is the overall goal minus the mosaic goal');
check($goalModel['stops']['getting-there']['goal_cents'] === 151500, 'each journey stop is one quarter of the journey goal');
check($goalModel['stops']['getting-there']['items']['edmonton-toronto']['goal_cents'] === 50500, 'getting there splits the stop goal evenly across the three flight legs');
check($goalModel['stops']['getting-there']['items']['zurich-venice']['goal_cents'] === 50500, 'the last getting-there flight leg keeps the even share when cents divide cleanly');
check($goalModel['stops']['venice']['items']['vehicles']['goal_cents'] === 50500, 'Venice vehicles receive an even share of the stop goal');
check($goalModel['stops']['verona']['items']['lunch']['goal_cents'] === 37875, 'Verona lunch receives an even share of the stop goal');
check($goalModel['stops']['pordenone']['items']['tournament']['goal_cents'] === 37875, 'Pordenone tournament receives an even share of the stop goal');
$liveGoalModel = journey_goal_model(
    ['goal_cents' => 2500000],
    ['rows_count' => 11, 'cols_count' => 18, 'tile_price_cents' => 2500]
);
check($liveGoalModel['journey_goal_cents'] === 2005000, 'live journey goal stays overall minus mosaic until admin changes the saved goal and tile price');
check($liveGoalModel['stops']['getting-there']['items']['edmonton-toronto']['goal_cents'] === 167083, 'live getting-there legs split the stop goal with leftover cents on the last item');
check($liveGoalModel['stops']['getting-there']['items']['zurich-venice']['goal_cents'] === 167084, 'live leftover cents land on the last getting-there item');
check($liveGoalModel['stops']['pordenone']['items']['meals']['goal_cents'] === 125312, 'live Pordenone meals receive an even share of the stop goal');
check($liveGoalModel['stops']['pordenone']['items']['tournament']['goal_cents'] === 125314, 'live leftover cents land on the last Pordenone item');
$paidSupport = $payments->createPending([
    'purpose' => 'journey_distance',
    'amount_cents' => 2500,
    'currency' => 'CAD',
    'email' => 'progress@example.com',
    'metadata' => [
        'journey_blurb' => 'venice',
        'journey_aspect' => 'hotel',
        'journey_label' => 'Venice · Hotel',
    ],
]);
$payments->markPaidFromSession((object) [
    'id' => 'cs_progress_' . bin2hex(random_bytes(3)),
    'client_reference_id' => $paidSupport['public_ref'],
    'payment_intent' => 'pi_progress',
    'customer_email' => 'progress@example.com',
    'customer_details' => (object) ['email' => 'progress@example.com'],
    'metadata' => (object) ['payment_ref' => $paidSupport['public_ref']],
], (int) $paidSupport['id']);
$progress = journey_paid_progress();
check(($progress['venice']['hotel'] ?? 0) >= 2500, 'journey progress counts paid sponsorships from metadata');
$beforeOld = journey_paid_progress();
$oldFlights = $payments->createPending([
    'purpose' => 'journey_distance',
    'amount_cents' => 4000,
    'currency' => 'CAD',
    'email' => 'old-flights@example.com',
    'metadata' => [
        'journey_blurb' => 'getting-there',
        'journey_aspect' => 'flights',
        'journey_label' => 'Getting there · Flights',
    ],
]);
$payments->markPaidFromSession((object) [
    'id' => 'cs_old_flights_' . bin2hex(random_bytes(3)),
    'client_reference_id' => $oldFlights['public_ref'],
    'payment_intent' => 'pi_old_flights',
    'customer_email' => 'old-flights@example.com',
    'customer_details' => (object) ['email' => 'old-flights@example.com'],
    'metadata' => (object) ['payment_ref' => $oldFlights['public_ref']],
], (int) $oldFlights['id']);
$oldVeniceMeals = $payments->createPending([
    'purpose' => 'journey_distance',
    'amount_cents' => 3500,
    'currency' => 'CAD',
    'email' => 'old-meals@example.com',
    'metadata' => [
        'journey_blurb' => 'venice',
        'journey_aspect' => 'meals',
        'journey_label' => 'Venice · Meals',
    ],
]);
$payments->markPaidFromSession((object) [
    'id' => 'cs_old_meals_' . bin2hex(random_bytes(3)),
    'client_reference_id' => $oldVeniceMeals['public_ref'],
    'payment_intent' => 'pi_old_meals',
    'customer_email' => 'old-meals@example.com',
    'customer_details' => (object) ['email' => 'old-meals@example.com'],
    'metadata' => (object) ['payment_ref' => $oldVeniceMeals['public_ref']],
], (int) $oldVeniceMeals['id']);
$afterOld = journey_paid_progress();
check(($afterOld['getting-there']['edmonton-toronto'] ?? 0) === ($beforeOld['getting-there']['edmonton-toronto'] ?? 0), 'old flights payments are not remapped onto Edmonton - Toronto');
check(($afterOld['getting-there']['toronto-zurich'] ?? 0) === ($beforeOld['getting-there']['toronto-zurich'] ?? 0), 'old flights payments are not remapped onto Toronto - Zurich');
check(($afterOld['getting-there']['zurich-venice'] ?? 0) === ($beforeOld['getting-there']['zurich-venice'] ?? 0), 'old flights payments are not remapped onto Zurich - Venice');
check(($afterOld['venice']['vehicles'] ?? 0) === ($beforeOld['venice']['vehicles'] ?? 0), 'old Venice meals payments are not remapped onto vehicles');
check(($afterOld['venice']['evening-activity'] ?? 0) === ($beforeOld['venice']['evening-activity'] ?? 0), 'old Venice meals payments are not remapped onto evening activity');
check(($afterOld['venice']['hotel'] ?? 0) === ($beforeOld['venice']['hotel'] ?? 0), 'old Venice meals payments are not remapped onto hotel');

$mod = new ModerationService();
check($mod->normalize('F.u_c k') === 'fuck', 'text normalization collapses spacing and punctuation');
$flagged = $mod->moderateText('hello team');
check($flagged['flagged'] === true, 'text is flagged for human review when AI is unavailable');

$originalOpenRouterBase = (string) config('openrouter.base_url', 'https://openrouter.ai/api/v1');
$mockPort = 18091;
$mockProc = startOpenRouterMock($mockPort);
register_shutdown_function(static function () use ($mockProc): void {
    if (is_resource($mockProc)) {
        proc_terminate($mockProc);
        proc_close($mockProc);
    }
});
$mockBase = 'http://127.0.0.1:' . $mockPort;
$admin = Database::one('SELECT id FROM administrators WHERE email = ?', ['admin@example.com']);
$submissions = new SubmissionService();

$unpaid = createTextCheckout('Go team', 'unpaid-clean@example.com');
setOpenRouterConfig('test-key', $mockBase);
$mod->reviewSubmission((int) $unpaid['submission_id']);
$unpaidTile = tileState((int) $unpaid['tile']['id']);
$unpaidSubmission = submissionState((int) $unpaid['submission_id']);
check($unpaidSubmission['moderation_status'] === 'pending', 'a clean unpaid submission stays pending');
check($unpaidTile['status'] !== 'approved' && (int) $unpaidTile['public_visible'] === 0, 'a clean unpaid submission is not published');
check($mosaic->publicTile((int) $unpaid['tile']['id']) === null, 'the public mosaic hides an unpaid clean tile');

setOpenRouterConfig('', $mockBase);
$missingKey = createTextCheckout('Go team', 'missing-key@example.com');
payCheckout($missingKey);
$missingKeyTile = tileState((int) $missingKey['tile']['id']);
$missingKeySubmission = submissionState((int) $missingKey['submission_id']);
check($missingKeySubmission['moderation_status'] === 'flagged', 'a paid tile is flagged when the OpenRouter key is missing');
check($missingKeyTile['status'] === 'paid_pending' && (int) $missingKeyTile['public_visible'] === 0, 'a flagged tile stays hidden after payment');
check($mosaic->publicTile((int) $missingKey['tile']['id']) === null, 'the public mosaic hides a flagged tile');

setOpenRouterConfig('test-key', $mockBase);
$clean = createTextCheckout('Go team', 'clean-paid@example.com');
payCheckout($clean);
$cleanTile = tileState((int) $clean['tile']['id']);
$cleanSubmission = submissionState((int) $clean['submission_id']);
check($cleanSubmission['moderation_status'] === 'approved', 'a clean paid submission is approved automatically');
check($cleanTile['status'] === 'approved' && (int) $cleanTile['public_visible'] === 1, 'a clean paid tile is published without an admin click');
check($mosaic->publicTile((int) $clean['tile']['id']) !== null, 'the public mosaic shows a clean paid tile');
check(is_file(dirname(__DIR__) . '/media/tiles/tile-' . $clean['tile']['id'] . '.jpg'), 'a clean paid tile is copied to the public mosaic folder');

$aiFlag = createTextCheckout('FLAG_ME please', 'ai-flag@example.com');
payCheckout($aiFlag);
$aiFlagTile = tileState((int) $aiFlag['tile']['id']);
$aiFlagSubmission = submissionState((int) $aiFlag['submission_id']);
check($aiFlagSubmission['moderation_status'] === 'flagged', 'an AI flag keeps the paid tile in review');
check($aiFlagTile['status'] === 'paid_pending' && (int) $aiFlagTile['public_visible'] === 0, 'an AI-flagged tile is not auto-published');

$localFlag = createTextCheckout('please fuck off', 'local-flag@example.com');
payCheckout($localFlag);
check(submissionState((int) $localFlag['submission_id'])['moderation_status'] === 'flagged', 'a local swear-list match flags the tile even if the AI is clean');
check((int) tileState((int) $localFlag['tile']['id'])['public_visible'] === 0, 'a locally flagged tile stays hidden');

$unparsed = createTextCheckout('UNPARSED_AI', 'unparsed@example.com');
payCheckout($unparsed);
check(submissionState((int) $unparsed['submission_id'])['moderation_status'] === 'flagged', 'an unparsed AI response flags the tile');
check((int) tileState((int) $unparsed['tile']['id'])['public_visible'] === 0, 'an unparsed AI response does not publish the tile');

setOpenRouterConfig('test-key', 'http://127.0.0.1:1');
$apiFail = createTextCheckout('Go team', 'api-fail@example.com');
payCheckout($apiFail);
check(submissionState((int) $apiFail['submission_id'])['moderation_status'] === 'flagged', 'an OpenRouter API failure flags the tile');
check((int) tileState((int) $apiFail['tile']['id'])['public_visible'] === 0, 'an API failure does not publish the tile');

setOpenRouterConfig('test-key', $mockBase);
$missingImageTile = Database::one('SELECT * FROM mosaic_tiles WHERE status = "available" ORDER BY id LIMIT 1');
$missingImageSponsor = $submissions->createSponsor([
    'display_name' => 'Photo Sponsor',
    'email' => 'missing-image@example.com',
    'is_public' => 1,
]);
$missingImageReservation = (new ReservationService())->hold((int) $missingImageTile['id']);
$missingImagePayment = (new PaymentService())->createPending([
    'purpose' => 'tile',
    'amount_cents' => 2500,
    'currency' => 'CAD',
    'email' => 'missing-image@example.com',
    'tile_id' => $missingImageTile['id'],
    'reservation_id' => $missingImageReservation['id'],
    'sponsor_id' => $missingImageSponsor,
]);
$missingImageSubmission = Database::insert(
    'INSERT INTO submissions (tile_id, payment_id, sponsor_id, submission_type, moderation_status, consent_publish, created_at, updated_at)
     VALUES (?, ?, ?, "photo", "pending", 1, NOW(), NOW())',
    [$missingImageTile['id'], $missingImagePayment['id'], $missingImageSponsor]
);
Database::exec('UPDATE mosaic_tiles SET submission_id = ? WHERE id = ?', [$missingImageSubmission, $missingImageTile['id']]);
Database::insert(
    'INSERT INTO submission_media (submission_id, original_path, processed_path, mime_type, width, height, crop_json, created_at)
     VALUES (?, ?, ?, "image/jpeg", 400, 400, ?, NOW())',
    [$missingImageSubmission, 'storage/originals/missing-review.jpg', 'storage/processed/missing-review.jpg', json_encode(['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1])]
);
payCheckout([
    'payment' => $missingImagePayment,
    'email' => 'missing-image@example.com',
]);
check(submissionState($missingImageSubmission)['moderation_status'] === 'flagged', 'a missing image flags the paid tile');
check((int) tileState((int) $missingImageTile['id'])['public_visible'] === 0, 'a missing image does not publish the tile');

$submissions->approve((int) $aiFlag['submission_id'], (int) $admin['id'], 'Looks fine');
check(submissionState((int) $aiFlag['submission_id'])['moderation_status'] === 'approved', 'an administrator can still approve a flagged tile');
check((int) tileState((int) $aiFlag['tile']['id'])['public_visible'] === 1, 'admin approval publishes a previously flagged tile');

$token = $submissions->requestRevision((int) $localFlag['submission_id'], (int) $admin['id'], 'Please revise this tile.');
check(submissionState((int) $localFlag['submission_id'])['moderation_status'] === 'revision_requested', 'an administrator can still reject a flagged tile');
check((int) tileState((int) $localFlag['tile']['id'])['public_visible'] === 0, 'a rejected tile stays hidden');
$revised = Database::one('SELECT * FROM submissions WHERE id = ?', [$localFlag['submission_id']]);
$submissions->replaceContent($revised, [
    'type' => 'text',
    'text' => [
        'headline' => '',
        'message' => 'Go team',
        'dedication' => '',
        'organization' => '',
    ],
]);
check(submissionState((int) $localFlag['submission_id'])['moderation_status'] === 'approved', 'a clean revision is published automatically');
check((int) tileState((int) $localFlag['tile']['id'])['public_visible'] === 1, 'a clean revised tile appears on the public mosaic');
check($token !== '', 'rejecting a flagged tile still issues a revision token');

$flaggedRevision = createTextCheckout('FLAG_ME again', 'flagged-revision@example.com');
payCheckout($flaggedRevision);
$revisionToken = $submissions->requestRevision((int) $flaggedRevision['submission_id'], (int) $admin['id'], 'Please revise this tile.');
$flaggedRevised = Database::one('SELECT * FROM submissions WHERE id = ?', [$flaggedRevision['submission_id']]);
$submissions->replaceContent($flaggedRevised, [
    'type' => 'text',
    'text' => [
        'headline' => '',
        'message' => 'FLAG_ME still',
        'dedication' => '',
        'organization' => '',
    ],
]);
check(submissionState((int) $flaggedRevision['submission_id'])['moderation_status'] === 'flagged', 'a flagged revision stays in review');
check((int) tileState((int) $flaggedRevision['tile']['id'])['public_visible'] === 0, 'a flagged revision is not auto-published');
check($revisionToken !== '', 'a flagged revision still starts from an admin reject');

setOpenRouterConfig('', $originalOpenRouterBase);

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

$updateId = Database::insert(
    'INSERT INTO journey_updates (title, body, media_url, media_type, is_published, created_at) VALUES (?, ?, "", "none", 1, NOW())',
    ['Camp notes', 'The team arrived in Venice.']
);
$overview = (new JourneyService())->overview();
check(($overview['updates'][0]['title'] ?? '') === 'Camp notes', 'published journey updates still load for the public Journey page');
Database::exec('UPDATE journey_updates SET is_published = 0 WHERE id = ?', [$updateId]);
$overviewHidden = (new JourneyService())->overview();
check($overviewHidden['updates'] === [], 'unpublished journey updates stay off the public Journey page');

$namedSponsor = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
    ['Named Only Sponsor', 'Named Only Sponsor', 'named-only@example.com']
);
$logoService = new SponsorLogoService();
$publicSponsors = $logoService->publicSponsors();
$namedRow = null;
foreach ($publicSponsors as $row) {
    if ($row['display_name'] === 'Named Only Sponsor') {
        $namedRow = $row;
        break;
    }
}
check($namedRow !== null && ($namedRow['logo_path'] ?? '') === '', 'a named public sponsor with no logo still lists by name');

$mosaicLogoSponsor = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
    ['Mosaic Logo Sponsor', 'Mosaic Logo Sponsor', 'mosaic-logo@example.com']
);
$logoTile = Database::one('SELECT * FROM mosaic_tiles WHERE status = "available" ORDER BY id LIMIT 1');
$originalDir = dirname(__DIR__) . '/storage/originals/test';
if (!is_dir($originalDir)) {
    mkdir($originalDir, 0750, true);
}
$originalRel = 'storage/originals/test/mosaic-logo.png';
copy($logoPath, dirname(__DIR__) . '/' . $originalRel);
$logoPayment = $payments->createPending([
    'purpose' => 'tile',
    'amount_cents' => 2500,
    'currency' => 'CAD',
    'email' => 'mosaic-logo@example.com',
    'tile_id' => $logoTile['id'],
    'sponsor_id' => $mosaicLogoSponsor,
]);
$logoSubmission = Database::insert(
    'INSERT INTO submissions (tile_id, payment_id, sponsor_id, submission_type, moderation_status, consent_publish, created_at, updated_at)
     VALUES (?, ?, ?, "photo", "pending", 1, NOW(), NOW())',
    [$logoTile['id'], $logoPayment['id'], $mosaicLogoSponsor]
);
Database::exec('UPDATE mosaic_tiles SET submission_id = ?, payment_id = ?, status = "paid_pending" WHERE id = ?', [$logoSubmission, $logoPayment['id'], $logoTile['id']]);
Database::exec('UPDATE payments SET status = "paid", paid_at = NOW(), updated_at = NOW() WHERE id = ?', [$logoPayment['id']]);
$processedLogo = $processor->process(dirname(__DIR__) . '/' . $originalRel, $logoTile['flag_section'], ['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1], $mosaic->config());
Database::insert(
    'INSERT INTO submission_media (submission_id, original_path, processed_path, mime_type, width, height, crop_json, created_at)
     VALUES (?, ?, ?, "image/png", 400, 400, ?, NOW())',
    [$logoSubmission, $originalRel, $processedLogo, json_encode(['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1])]
);
$submissions->approve($logoSubmission, (int) $admin['id'], 'Logo tile');
$storedLogo = Database::one('SELECT logo_path FROM sponsors WHERE id = ?', [$mosaicLogoSponsor]);
check(!empty($storedLogo['logo_path']) && is_file(dirname(__DIR__) . '/' . $storedLogo['logo_path']), 'approving a mosaic photo stores that uploaded image as the sponsor logo');
$publicAfterLogo = $logoService->publicSponsors();
$mosaicRow = null;
foreach ($publicAfterLogo as $row) {
    if ($row['display_name'] === 'Mosaic Logo Sponsor') {
        $mosaicRow = $row;
        break;
    }
}
check($mosaicRow !== null && ($mosaicRow['logo_path'] ?? '') !== '', 'a mosaic sponsor logo is reused on the public sponsor listing');
$boardAfterMosaicLogo = (new SponsorBoardService())->board();
$boardMosaicRow = null;
foreach ($boardAfterMosaicLogo['all'] as $row) {
    if ($row['display_name'] === 'Mosaic Logo Sponsor') {
        $boardMosaicRow = $row;
        break;
    }
}
check($boardMosaicRow !== null && ($boardMosaicRow['logo_path'] ?? '') !== '', 'a mosaic sponsor logo appears on the sponsor board');

$boardService = new SponsorBoardService();
$majorA = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
    ['Prairie Credit Union', 'Prairie Credit Union', 'major-a@example.com']
);
$majorB = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
    ['Prairie Credit Union', 'Prairie Credit Union', 'major-a@example.com']
);
$exact = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
    ['Five Hundred Club', 'Five Hundred Club', 'exact-500@example.com']
);
$small = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 1, NOW(), NOW())',
    ['Two Views Studio ltd', 'Two Views Studio ltd', 'small-public@example.com']
);
$hidden = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, is_public, created_at, updated_at) VALUES (?, ?, ?, 0, NOW(), NOW())',
    ['Hidden Major', 'Hidden Major', 'hidden-major@example.com']
);
$logoMissing = Database::insert(
    'INSERT INTO sponsors (display_name, contact_name, email, logo_path, is_public, created_at, updated_at) VALUES (?, ?, ?, ?, 1, NOW(), NOW())',
    ['Logo Missing Co', 'Logo Missing Co', 'logo-missing@example.com', 'media/missing-logo.png']
);
foreach ([
    [$majorA, 30000, 'paid'],
    [$majorB, 25000, 'paid'],
    [$exact, 50000, 'paid'],
    [$small, 2500, 'paid'],
    [$hidden, 80000, 'paid'],
    [$logoMissing, 1000, 'refunded'],
] as [$sponsorId, $cents, $status]) {
    Database::insert(
        'INSERT INTO payments (public_ref, purpose, amount_cents, currency, status, sponsor_id, created_at, updated_at)
         VALUES (?, "donation", ?, "CAD", ?, ?, NOW(), NOW())',
        [bin2hex(random_bytes(16)), $cents, $status, $sponsorId]
    );
}
$board = $boardService->board();
$majorNames = array_column($board['major'], 'display_name');
$smallerNames = array_column($board['smaller'], 'display_name');
check(in_array('Prairie Credit Union', $majorNames, true), 'cumulative paid sponsorship over $500 is a major sponsor');
check(!in_array('Prairie Credit Union', $smallerNames, true), 'a major sponsor is not also listed as a smaller sponsor');
check(in_array('Five Hundred Club', $smallerNames, true), 'exactly $500 stays with the smaller sponsors');
check(in_array('Two Views Studio ltd', $smallerNames, true), 'a public sponsor at or under $500 is a smaller sponsor');
check(!in_array('Hidden Major', $majorNames, true) && !in_array('Hidden Major', $smallerNames, true), 'a private sponsor name stays off both carousels');
check(in_array('Logo Missing Co', $smallerNames, true), 'a public sponsor with no counted payment still appears when the name is public');
$logoMissingRow = null;
foreach ($board['all'] as $row) {
    if ($row['display_name'] === 'Logo Missing Co') {
        $logoMissingRow = $row;
    }
}
check(($logoMissingRow['logo_path'] ?? null) === '', 'a missing logo file is not shown');
check(($logoMissingRow['paid_cents'] ?? -1) === 0, 'a refunded payment does not count toward the major threshold');
$rows = $boardService->smallerRows($board['smaller'], 3);
check(count($rows) === 3, 'smaller sponsors split across multiple rows');

if ($failures) {
    fwrite(STDERR, "{$failures} checks failed\n");
    exit(1);
}
echo "All checks passed\n";
