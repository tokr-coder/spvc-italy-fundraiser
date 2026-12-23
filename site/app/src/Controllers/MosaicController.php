<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Services\MosaicService;
use App\Services\PaymentService;
use App\Services\ReservationService;
use App\Services\StripeService;
use App\Services\SubmissionService;
use App\Services\ImageProcessor;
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
            'draft' => $this->draft(),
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
        $draft = $this->draft();
        $type = $_GET['type'] ?? ($draft['type'] ?? '');
        if (!in_array($type, ['photo', 'selfie', 'text'], true)) {
            View::render('pages/contribute-choose', [
                'title' => 'Choose a contribution',
                'tile' => $tile,
                'config' => (new MosaicService())->config(),
                'draft' => $draft,
            ]);
            return;
        }
        if ($draft && ($draft['type'] ?? '') !== $type) {
            $draft = null;
        }
        View::render('pages/contribute-' . $type, [
            'title' => 'Sponsor a tile',
            'tile' => $tile,
            'config' => (new MosaicService())->config(),
            'type' => $type,
            'mode' => $type,
            'draft' => $draft,
        ]);
    }

    public function submit(string $id): void
    {
        require_post_csrf();
        if (!empty($_POST['change_square'])) {
            try {
                $this->saveDraft((int) $id);
                flash('success', 'Your tile is saved. Choose a different square.');
            } catch (\Throwable $e) {
                flash('error', $e->getMessage());
                redirect('/mosaic/contribute/' . (int) $id . '?type=' . urlencode((string) ($_POST['type'] ?? 'photo')));
            }
            redirect('/mosaic');
        }
        $this->handleSubmission((int) $id, null);
    }

    public function draftImage(): void
    {
        $draft = $this->draft();
        $path = (string) ($draft['original_path'] ?? '');
        $abs = PUBLIC_ROOT . '/' . ltrim($path, '/');
        if ($path === '' || !is_file($abs)) {
            http_response_code(404);
            exit;
        }
        $mime = mime_content_type($abs) ?: 'image/jpeg';
        header('Content-Type: ' . $mime);
        header('Cache-Control: private, no-store');
        readfile($abs);
        exit;
    }

    public function imagePreview(): void
    {
        if (!\App\Csrf::check($_POST['_csrf'] ?? '')) {
            json_response(['error' => 'Invalid form token'], 400);
        }
        $section = in_array($_POST['section'] ?? '', ['green', 'white', 'red'], true) ? $_POST['section'] : 'white';
        $crop = [
            'x' => (float) ($_POST['crop_x'] ?? 0),
            'y' => (float) ($_POST['crop_y'] ?? 0),
            'w' => (float) ($_POST['crop_w'] ?? 1),
            'h' => (float) ($_POST['crop_h'] ?? 1),
        ];
        try {
            $file = $_FILES['image'] ?? null;
            if (!empty($_POST['selfie_data'])) {
                $file = $this->fileFromDataUrl((string) $_POST['selfie_data']);
            }
            if ((!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) && !empty($_POST['draft_image'])) {
                $draft = $this->draft();
                $path = PUBLIC_ROOT . '/' . ltrim((string) ($draft['original_path'] ?? ''), '/');
                if (!is_file($path)) {
                    throw new \RuntimeException('Please add an image.');
                }
            } else {
                if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    throw new \RuntimeException('Please add an image.');
                }
                $path = (string) $file['tmp_name'];
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
                if (!in_array($mime, config('uploads.allowed_mimes', []), true) || @getimagesize($path) === false) {
                    throw new \RuntimeException('Please upload a JPEG, PNG, WebP, or GIF image.');
                }
            }
            $processor = new ImageProcessor();
            $uri = $processor->previewDataUri($path, $section, $crop, (new MosaicService())->config());
            json_response([
                'preview' => $uri,
                'transparent' => $processor->hasTransparency($path),
            ]);
        } catch (\Throwable $e) {
            json_response(['error' => $e->getMessage()], 422);
        }
    }

    public function changeSquare(string $ref): void
    {
        require_post_csrf();
        $payment = (new PaymentService())->findByRef($ref);
        if ($payment && $payment['status'] === 'pending' && $payment['reservation_id']) {
            (new ReservationService())->release((int) $payment['reservation_id']);
            Database::exec('UPDATE payments SET status = "expired", updated_at = NOW() WHERE id = ? AND status = "pending"', [$payment['id']]);
        }
        flash('success', 'Choose a different square. Your image and details are still saved.');
        redirect('/mosaic');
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
            $this->rememberDraftFromPayload($payload, $tileId);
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
        $draft = $this->draft();
        if ((!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) && !empty($draft['original_path'])) {
            $payload['original_path'] = $draft['original_path'];
            $payload['mime'] = $draft['mime'] ?? 'image/jpeg';
            $payload['width'] = $draft['width'] ?? null;
            $payload['height'] = $draft['height'] ?? null;
            $payload['crop'] = $this->cropFromRequest();
            return $payload;
        }
        if (!$file) {
            throw new \RuntimeException('Please add an image.');
        }
        $stored = (new UploadService())->storeOriginal($file);
        $payload['original_path'] = $stored['path'];
        $payload['mime'] = $stored['mime'];
        $payload['width'] = $stored['width'];
        $payload['height'] = $stored['height'];
        $payload['crop'] = $this->cropFromRequest();
        return $payload;
    }

    private function cropFromRequest(): array
    {
        return [
            'x' => (float) ($_POST['crop_x'] ?? 0),
            'y' => (float) ($_POST['crop_y'] ?? 0),
            'w' => (float) ($_POST['crop_w'] ?? 1),
            'h' => (float) ($_POST['crop_h'] ?? 1),
        ];
    }

    private function draft(): ?array
    {
        $draft = $_SESSION['tile_draft'] ?? null;
        return is_array($draft) ? $draft : null;
    }

    private function saveDraft(int $tileId): void
    {
        $type = (string) ($_POST['type'] ?? 'photo');
        $draft = [
            'type' => $type,
            'from_tile_id' => $tileId,
            'display_name' => trim((string) ($_POST['display_name'] ?? '')),
            'contact_name' => trim((string) ($_POST['contact_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'website_url' => trim((string) ($_POST['website_url'] ?? '')),
            'is_public' => !empty($_POST['is_public']),
            'consent' => !empty($_POST['consent']),
            'message' => (string) ($_POST['message'] ?? ''),
            'crop' => $this->cropFromRequest(),
        ];
        $existing = $this->draft();
        if (!empty($existing['original_path'])) {
            $draft['original_path'] = $existing['original_path'];
            $draft['mime'] = $existing['mime'] ?? null;
            $draft['width'] = $existing['width'] ?? null;
            $draft['height'] = $existing['height'] ?? null;
        }
        if (in_array($type, ['photo', 'selfie'], true)) {
            $file = $_FILES['image'] ?? null;
            if ($type === 'selfie' && !empty($_POST['selfie_data'])) {
                $file = $this->fileFromDataUrl((string) $_POST['selfie_data']);
            }
            if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $stored = (new UploadService())->storeOriginal($file);
                $draft['original_path'] = $stored['path'];
                $draft['mime'] = $stored['mime'];
                $draft['width'] = $stored['width'];
                $draft['height'] = $stored['height'];
            }
            if (empty($draft['original_path'])) {
                throw new \RuntimeException('Upload an image before choosing a different square.');
            }
            $draft['image_url'] = '/mosaic/draft-image';
        }
        $_SESSION['tile_draft'] = $draft;
    }

    private function rememberDraftFromPayload(array $payload, int $tileId): void
    {
        $_SESSION['tile_draft'] = [
            'type' => $payload['type'],
            'from_tile_id' => $tileId,
            'display_name' => $payload['display_name'],
            'contact_name' => $payload['contact_name'],
            'email' => $payload['email'],
            'phone' => $payload['phone'],
            'website_url' => $payload['website_url'],
            'is_public' => $payload['is_public'],
            'consent' => true,
            'message' => $payload['text']['message'] ?? '',
            'crop' => $payload['crop'] ?? ['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1],
            'original_path' => $payload['original_path'] ?? null,
            'mime' => $payload['mime'] ?? null,
            'width' => $payload['width'] ?? null,
            'height' => $payload['height'] ?? null,
            'image_url' => !empty($payload['original_path']) ? '/mosaic/draft-image' : null,
        ];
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
