<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Services\MosaicService;
use App\Services\PaymentService;
use App\Services\ReservationService;
use App\Services\StripeService;
use App\Services\SubmissionService;
use App\Services\TextTileRenderer;
use App\Services\UploadService;
use App\View;

final class MosaicController
{
    public function index(): void
    {
        (new ReservationService())->expireStale();
        $mosaic = new MosaicService();
        View::render('pages/mosaic', [
            'title' => 'Build the Italian Flag',
            'config' => $mosaic->config(),
            'tiles' => $mosaic->tilesForPublic(),
        ]);
    }

    public function live(): void
    {
        View::render('pages/live', [
            'title' => 'Live mosaic',
            'state' => (new MosaicService())->liveState(),
            'poll' => (int) (new MosaicService())->config()['poll_seconds'],
        ], 'live');
    }

    public function liveApi(): void
    {
        json_response((new MosaicService())->liveState());
    }

    public function qr(): void
    {
        $options = new \chillerlan\QRCode\QROptions([
            'outputType' => \chillerlan\QRCode\QRCode::OUTPUT_IMAGE_PNG,
            'scale' => 6,
            'imageBase64' => false,
            'quietzoneSize' => 2,
        ]);
        header('Content-Type: image/png');
        header('Cache-Control: public, max-age=3600');
        echo (new \chillerlan\QRCode\QRCode($options))->render(url('/mosaic'));
        exit;
    }

    public function tilesApi(): void
    {
        (new ReservationService())->expireStale();
        json_response(['tiles' => (new MosaicService())->tilesForPublic()]);
    }

    public function tile(string $id): void
    {
        $tile = (new MosaicService())->publicTile((int) $id);
        if (!$tile) {
            http_response_code(404);
            View::render('pages/not-found', ['title' => 'Tile not found']);
            return;
        }
        View::render('pages/tile', ['title' => 'Mosaic tile', 'tile' => $tile]);
    }

    public function contribute(string $id): void
    {
        (new ReservationService())->expireStale();
        $tile = Database::one('SELECT * FROM mosaic_tiles WHERE id = ?', [(int) $id]);
        if (!$tile || $tile['status'] !== 'available') {
            flash('error', 'That tile is not available.');
            redirect('/mosaic');
        }
        $type = $_GET['type'] ?? '';
        if (!in_array($type, ['photo', 'selfie', 'text'], true)) {
            View::render('pages/contribute-choose', [
                'title' => 'Choose a contribution',
                'tile' => $tile,
                'config' => (new MosaicService())->config(),
            ]);
            return;
        }
        View::render('pages/contribute-' . $type, [
            'title' => 'Sponsor a tile',
            'tile' => $tile,
            'config' => (new MosaicService())->config(),
            'type' => $type,
        ]);
    }

    public function submit(string $id): void
    {
        require_post_csrf();
        $this->handleSubmission((int) $id, null);
    }

    public function revise(string $token): void
    {
        $submission = Database::one('SELECT * FROM submissions WHERE revision_token = ? AND moderation_status = "revision_requested"', [$token]);
        if (!$submission) {
            http_response_code(404);
            View::render('pages/not-found', ['title' => 'Revision link not found']);
            return;
        }
        $tile = Database::one('SELECT * FROM mosaic_tiles WHERE id = ?', [$submission['tile_id']]);
        $text = Database::one('SELECT * FROM text_tile_content WHERE submission_id = ?', [$submission['id']]);
        View::render('pages/revise', [
            'title' => 'Revise your tile',
            'submission' => $submission,
            'tile' => $tile,
            'config' => (new MosaicService())->config(),
            'message' => $text ? TextTileRenderer::messageFromContent($text) : '',
        ]);
    }

    public function reviseSubmit(string $token): void
    {
        require_post_csrf();
        $submission = Database::one('SELECT * FROM submissions WHERE revision_token = ? AND moderation_status = "revision_requested"', [$token]);
        if (!$submission) {
            flash('error', 'That revision link is no longer valid.');
            redirect('/mosaic');
        }
        try {
            $payload = $this->payloadFromRequest($submission['submission_type']);
            (new SubmissionService())->replaceContent($submission, $payload);
            flash('success', 'Thank you. The revised tile is waiting for review.');
            redirect('/mosaic');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect('/mosaic/revise/' . $token);
        }
    }

    public function textPreview(): void
    {
        $input = json_decode(file_get_contents('php://input') ?: '[]', true) ?: $_POST;
        if (!\App\Csrf::check($input['_csrf'] ?? '')) {
            json_response(['error' => 'Invalid form token'], 400);
        }
        $section = in_array($input['section'] ?? '', ['green', 'white', 'red'], true) ? $input['section'] : 'white';
        try {
            $uri = (new TextTileRenderer())->previewDataUri([
                'message' => TextTileRenderer::normalizeMessage((string) ($input['message'] ?? '')),
            ], $section, 42, 400);
            json_response(['preview' => $uri]);
        } catch (\Throwable $e) {
            json_response(['error' => $e->getMessage()], 422);
        }
    }

    private function handleSubmission(int $tileId, ?array $existing): void
    {
        $type = (string) ($_POST['type'] ?? '');
        try {
            $payload = $this->payloadFromRequest($type);
            $sponsorId = (new SubmissionService())->createSponsor([
                'display_name' => $payload['display_name'],
                'contact_name' => $payload['contact_name'],
                'email' => $payload['email'],
                'phone' => $payload['phone'],
                'website_url' => $payload['website_url'],
                'is_public' => $payload['is_public'],
            ]);
            $reservation = (new ReservationService())->hold($tileId);
            $config = (new MosaicService())->config();
            $payment = (new PaymentService())->createPending([
                'purpose' => 'tile',
                'amount_cents' => (int) $config['tile_price_cents'],
                'currency' => $config['currency'],
                'email' => $payload['email'],
                'tile_id' => $tileId,
                'reservation_id' => $reservation['id'],
                'sponsor_id' => $sponsorId,
            ]);
            (new SubmissionService())->attachToPayment($payment, $payload);
            $url = (new StripeService())->createCheckout($payment, '/checkout/success', '/checkout/cancel');
            redirect($url);
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect('/mosaic/contribute/' . $tileId . ($type ? '?type=' . urlencode($type) : ''));
        }
    }

    private function payloadFromRequest(string $type): array
    {
        if (!in_array($type, ['photo', 'selfie', 'text'], true)) {
            throw new \RuntimeException('Choose a photo, selfie, or text tile.');
        }
        $display = trim((string) ($_POST['display_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        if ($display === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('Please enter a sponsor name and a valid email address.');
        }
        if (empty($_POST['consent'])) {
            throw new \RuntimeException('Please confirm consent before submitting.');
        }
        $payload = [
            'type' => $type,
            'display_name' => $display,
            'contact_name' => trim((string) ($_POST['contact_name'] ?? $display)),
            'email' => $email,
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'website_url' => trim((string) ($_POST['website_url'] ?? '')),
            'is_public' => !empty($_POST['is_public']),
            'consent' => true,
        ];
        if ($type === 'text') {
            $config = (new MosaicService())->config();
            $message = TextTileRenderer::normalizeMessage((string) ($_POST['message'] ?? ''));
            if ($message === '' || mb_strlen($message) > (int) $config['text_max_chars']) {
                throw new \RuntimeException('Please keep the tile text within the character limit.');
            }
            $text = [
                'headline' => '',
                'message' => $message,
                'dedication' => '',
                'organization' => '',
            ];
            $payload['text'] = $text;
            return $payload;
        }
        $file = $_FILES['image'] ?? null;
        if ($type === 'selfie' && !empty($_POST['selfie_data'])) {
            $file = $this->fileFromDataUrl((string) $_POST['selfie_data']);
        }
        if (!$file) {
            throw new \RuntimeException('Please add an image.');
        }
        $stored = (new UploadService())->storeOriginal($file);
        $payload['original_path'] = $stored['path'];
        $payload['mime'] = $stored['mime'];
        $payload['width'] = $stored['width'];
        $payload['height'] = $stored['height'];
        $payload['crop'] = [
            'x' => (float) ($_POST['crop_x'] ?? 0),
            'y' => (float) ($_POST['crop_y'] ?? 0),
            'w' => (float) ($_POST['crop_w'] ?? 1),
            'h' => (float) ($_POST['crop_h'] ?? 1),
        ];
        return $payload;
    }

    private function fileFromDataUrl(string $dataUrl): array
    {
        if (!preg_match('#^data:(image/(jpeg|png|webp));base64,#', $dataUrl, $m)) {
            throw new \RuntimeException('The selfie image was not valid.');
        }
        $binary = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
        if ($binary === false) {
            throw new \RuntimeException('The selfie image could not be read.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'selfie');
        file_put_contents($tmp, $binary);
        return [
            'name' => 'selfie.jpg',
            'type' => $m[1],
            'tmp_name' => $tmp,
            'error' => UPLOAD_ERR_OK,
            'size' => strlen($binary),
        ];
    }
}
