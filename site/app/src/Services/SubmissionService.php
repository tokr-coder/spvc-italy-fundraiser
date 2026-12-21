<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;
use RuntimeException;

final class SubmissionService
{
    public function createSponsor(array $input): int
    {
        return Database::insert(
            'INSERT INTO sponsors (display_name, contact_name, email, phone, website_url, is_public, recognition_blurb, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
            [
                $input['display_name'],
                $input['contact_name'] ?? $input['display_name'],
                $input['email'] ?? null,
                $input['phone'] ?? null,
                $input['website_url'] ?? null,
                !empty($input['is_public']) ? 1 : 0,
                $input['recognition_blurb'] ?? null,
            ]
        );
    }

    public function attachToPayment(array $payment, array $payload): int
    {
        $tile = Database::one('SELECT * FROM mosaic_tiles WHERE id = ?', [$payment['tile_id']]);
        if (!$tile) {
            throw new RuntimeException('Tile missing for submission.');
        }
        $submissionId = Database::insert(
            'INSERT INTO submissions (tile_id, payment_id, sponsor_id, submission_type, moderation_status, consent_publish, created_at, updated_at)
             VALUES (?, ?, ?, ?, "pending", ?, NOW(), NOW())',
            [$tile['id'], $payment['id'], $payment['sponsor_id'], $payload['type'], !empty($payload['consent']) ? 1 : 0]
        );
        Database::exec('UPDATE mosaic_tiles SET submission_id = ? WHERE id = ?', [$submissionId, $tile['id']]);

        $config = (new MosaicService())->config();
        if ($payload['type'] === 'text') {
            $seed = random_int(1, 100000);
            $rel = (new TextTileRenderer())->render($payload['text'], $tile['flag_section'], $seed, (int) $config['tile_pixel_size']);
            Database::insert(
                'INSERT INTO text_tile_content (submission_id, headline, message, dedication, organization, rendered_path, style_seed, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $submissionId,
                    $payload['text']['headline'],
                    $payload['text']['message'],
                    $payload['text']['dedication'] ?? '',
                    $payload['text']['organization'] ?? '',
                    $rel,
                    $seed,
                ]
            );
        } else {
            $processed = (new ImageProcessor())->process(
                PUBLIC_ROOT . '/' . $payload['original_path'],
                $tile['flag_section'],
                $payload['crop'] ?? ['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1],
                $config
            );
            Database::insert(
                'INSERT INTO submission_media (submission_id, original_path, processed_path, mime_type, width, height, crop_json, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    $submissionId,
                    $payload['original_path'],
                    $processed,
                    $payload['mime'],
                    $payload['width'] ?? null,
                    $payload['height'] ?? null,
                    json_encode($payload['crop'] ?? []),
                ]
            );
        }
        return $submissionId;
    }

    public function afterPayment(int $paymentId): void
    {
        $submission = Database::one('SELECT * FROM submissions WHERE payment_id = ?', [$paymentId]);
        if ($submission) {
            (new ModerationService())->reviewSubmission((int) $submission['id']);
        }
    }

    public function approve(int $submissionId, int $adminId, string $notes = ''): void
    {
        $submission = Database::one('SELECT * FROM submissions WHERE id = ?', [$submissionId]);
        if (!$submission) {
            throw new RuntimeException('Submission not found.');
        }
        $payment = Database::one('SELECT * FROM payments WHERE id = ?', [$submission['payment_id']]);
        if (!$payment || $payment['status'] !== 'paid') {
            throw new RuntimeException('Only paid submissions can be approved.');
        }
        $path = $this->processedPath($submission);
        (new ImageProcessor())->publishCopy($path, (int) $submission['tile_id']);
        Database::exec('UPDATE submissions SET moderation_status = "approved", updated_at = NOW() WHERE id = ?', [$submissionId]);
        Database::exec('UPDATE mosaic_tiles SET status = "approved", public_visible = 1 WHERE id = ?', [$submission['tile_id']]);
        Database::insert(
            'INSERT INTO review_history (submission_id, administrator_id, action, notes, created_at) VALUES (?, ?, "approve", ?, NOW())',
            [$submissionId, $adminId, $notes]
        );
        log_activity('submission_approved', (string) $submissionId, 'admin', $adminId);
    }

    public function reject(int $submissionId, int $adminId, string $notes): void
    {
        $submission = Database::one('SELECT * FROM submissions WHERE id = ?', [$submissionId]);
        if (!$submission) {
            throw new RuntimeException('Submission not found.');
        }
        (new ImageProcessor())->unpublish((int) $submission['tile_id']);
        Database::exec('UPDATE submissions SET moderation_status = "rejected", revision_notes = ?, updated_at = NOW() WHERE id = ?', [$notes, $submissionId]);
        Database::exec('UPDATE mosaic_tiles SET status = "rejected", public_visible = 0 WHERE id = ?', [$submission['tile_id']]);
        Database::insert(
            'INSERT INTO review_history (submission_id, administrator_id, action, notes, created_at) VALUES (?, ?, "reject", ?, NOW())',
            [$submissionId, $adminId, $notes]
        );
    }

    public function requestRevision(int $submissionId, int $adminId, string $notes): string
    {
        $token = random_token();
        $submission = Database::one('SELECT * FROM submissions WHERE id = ?', [$submissionId]);
        if (!$submission) {
            throw new RuntimeException('Submission not found.');
        }
        (new ImageProcessor())->unpublish((int) $submission['tile_id']);
        Database::exec(
            'UPDATE submissions SET moderation_status = "revision_requested", revision_token = ?, revision_notes = ?, updated_at = NOW() WHERE id = ?',
            [$token, $notes, $submissionId]
        );
        Database::exec('UPDATE mosaic_tiles SET status = "revision_requested", public_visible = 0 WHERE id = ?', [$submission['tile_id']]);
        Database::insert(
            'INSERT INTO review_history (submission_id, administrator_id, action, notes, created_at) VALUES (?, ?, "request_revision", ?, NOW())',
            [$submissionId, $adminId, $notes]
        );
        return $token;
    }

    public function removeApproved(int $submissionId, int $adminId, string $notes): void
    {
        $submission = Database::one('SELECT * FROM submissions WHERE id = ?', [$submissionId]);
        if (!$submission) {
            throw new RuntimeException('Submission not found.');
        }
        (new ImageProcessor())->unpublish((int) $submission['tile_id']);
        Database::exec('UPDATE submissions SET moderation_status = "removed", updated_at = NOW() WHERE id = ?', [$submissionId]);
        Database::exec('UPDATE mosaic_tiles SET status = "removed", public_visible = 0 WHERE id = ?', [$submission['tile_id']]);
        Database::insert(
            'INSERT INTO review_history (submission_id, administrator_id, action, notes, created_at) VALUES (?, ?, "remove", ?, NOW())',
            [$submissionId, $adminId, $notes]
        );
    }

    public function regenerate(int $submissionId, int $adminId): void
    {
        $submission = Database::one('SELECT * FROM submissions WHERE id = ?', [$submissionId]);
        if (!$submission) {
            throw new RuntimeException('Submission not found.');
        }
        $tile = Database::one('SELECT * FROM mosaic_tiles WHERE id = ?', [$submission['tile_id']]);
        $config = (new MosaicService())->config();
        if ($submission['submission_type'] === 'text') {
            $text = Database::one('SELECT * FROM text_tile_content WHERE submission_id = ?', [$submissionId]);
            $rel = (new TextTileRenderer())->render($text, $tile['flag_section'], (int) $text['style_seed'], (int) $config['tile_pixel_size']);
            Database::exec('UPDATE text_tile_content SET rendered_path = ? WHERE submission_id = ?', [$rel, $submissionId]);
        } else {
            $media = Database::one('SELECT * FROM submission_media WHERE submission_id = ? ORDER BY id DESC', [$submissionId]);
            $crop = json_decode((string) $media['crop_json'], true) ?: ['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1];
            $rel = (new ImageProcessor())->process(PUBLIC_ROOT . '/' . $media['original_path'], $tile['flag_section'], $crop, $config);
            Database::exec('UPDATE submission_media SET processed_path = ? WHERE id = ?', [$rel, $media['id']]);
        }
        if ($submission['moderation_status'] === 'approved') {
            (new ImageProcessor())->publishCopy($this->processedPath($submission), (int) $submission['tile_id']);
        }
        Database::insert(
            'INSERT INTO review_history (submission_id, administrator_id, action, notes, created_at) VALUES (?, ?, "regenerate", "", NOW())',
            [$submissionId, $adminId]
        );
    }

    public function processedPath(array $submission): string
    {
        if ($submission['submission_type'] === 'text') {
            $text = Database::one('SELECT rendered_path FROM text_tile_content WHERE submission_id = ?', [$submission['id']]);
            return (string) ($text['rendered_path'] ?? '');
        }
        $media = Database::one('SELECT processed_path FROM submission_media WHERE submission_id = ? ORDER BY id DESC', [$submission['id']]);
        return (string) ($media['processed_path'] ?? '');
    }

    public function replaceContent(array $submission, array $payload): void
    {
        $tile = Database::one('SELECT * FROM mosaic_tiles WHERE id = ?', [$submission['tile_id']]);
        $config = (new MosaicService())->config();
        if ($payload['type'] === 'text') {
            $text = Database::one('SELECT * FROM text_tile_content WHERE submission_id = ?', [$submission['id']]);
            $seed = (int) ($text['style_seed'] ?? random_int(1, 100000));
            $rel = (new TextTileRenderer())->render($payload['text'], $tile['flag_section'], $seed, (int) $config['tile_pixel_size']);
            if ($text) {
                Database::exec(
                    'UPDATE text_tile_content SET headline = ?, message = ?, dedication = ?, organization = ?, rendered_path = ? WHERE submission_id = ?',
                    [$payload['text']['headline'], $payload['text']['message'], $payload['text']['dedication'] ?? '', $payload['text']['organization'] ?? '', $rel, $submission['id']]
                );
            }
        } else {
            $processed = (new ImageProcessor())->process(
                PUBLIC_ROOT . '/' . $payload['original_path'],
                $tile['flag_section'],
                $payload['crop'] ?? ['x' => 0, 'y' => 0, 'w' => 1, 'h' => 1],
                $config
            );
            Database::insert(
                'INSERT INTO submission_media (submission_id, original_path, processed_path, mime_type, width, height, crop_json, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [$submission['id'], $payload['original_path'], $processed, $payload['mime'], $payload['width'] ?? null, $payload['height'] ?? null, json_encode($payload['crop'] ?? [])]
            );
        }
        Database::exec(
            'UPDATE submissions SET submission_type = ?, moderation_status = "pending", revision_token = NULL, updated_at = NOW() WHERE id = ?',
            [$payload['type'], $submission['id']]
        );
        Database::exec('UPDATE mosaic_tiles SET status = "paid_pending", public_visible = 0 WHERE id = ?', [$submission['tile_id']]);
        (new ModerationService())->reviewSubmission((int) $submission['id']);
    }
}
