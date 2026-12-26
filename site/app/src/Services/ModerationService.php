<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;

final class ModerationService
{
    public function reviewSubmission(int $submissionId): void
    {
        $submission = Database::one('SELECT * FROM submissions WHERE id = ?', [$submissionId]);
        if (!$submission) {
            return;
        }
        if ($submission['submission_type'] === 'text') {
            $text = Database::one('SELECT * FROM text_tile_content WHERE submission_id = ?', [$submissionId]);
            $blob = trim(implode("\n", [
                $text['headline'] ?? '',
                $text['organization'] ?? '',
                $text['message'] ?? '',
                $text['dedication'] ?? '',
            ]));
            $result = $this->moderateText($blob);
        } else {
            $media = Database::one('SELECT * FROM submission_media WHERE submission_id = ? ORDER BY id DESC', [$submissionId]);
            $result = $this->moderateImage($media['original_path'] ?? '');
        }
        Database::insert(
            'INSERT INTO moderation_results (submission_id, provider, model, flagged, categories_json, raw_response, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [
                $submissionId,
                $result['provider'],
                $result['model'],
                $result['flagged'] ? 1 : 0,
                json_encode($result['categories']),
                $result['raw'],
            ]
        );
        if ($result['flagged']) {
            Database::exec(
                'UPDATE submissions SET moderation_status = "flagged", updated_at = NOW() WHERE id = ? AND moderation_status IN ("pending","flagged")',
                [$submissionId]
            );
            return;
        }
        $current = Database::one('SELECT * FROM submissions WHERE id = ?', [$submissionId]);
        if (!$current || !in_array($current['moderation_status'], ['pending', 'flagged'], true)) {
            return;
        }
        $payment = Database::one('SELECT status FROM payments WHERE id = ?', [$current['payment_id']]);
        if (!$payment || $payment['status'] !== 'paid') {
            Database::exec(
                'UPDATE submissions SET moderation_status = "pending", updated_at = NOW() WHERE id = ? AND moderation_status IN ("pending","flagged")',
                [$submissionId]
            );
            return;
        }
        (new SubmissionService())->approve($submissionId, null, 'Auto-published after clean moderation.');
    }

    public function moderateText(string $text): array
    {
        $normalized = $this->normalize($text);
        $localFlags = $this->localTextFlags($normalized);
        $ai = $this->callOpenRouter(
            (string) config('openrouter.text_model'),
            'You moderate youth-sports fundraising messages. Return JSON only: {"flagged":boolean,"categories":[],"reason":""}. Flag hate, harassment, sexual content, threats, spam, scams, or attempts to hide abuse with spacing or symbols. If unsure, flag.',
            $text
        );
        $flagged = $localFlags !== [] || ($ai['flagged'] ?? true);
        return [
            'provider' => $ai['provider'],
            'model' => $ai['model'],
            'flagged' => $flagged,
            'categories' => array_values(array_unique(array_merge($localFlags, $ai['categories'] ?? []))),
            'raw' => $ai['raw'],
        ];
    }

    public function moderateImage(string $relativePath): array
    {
        $abs = PUBLIC_ROOT . '/' . ltrim($relativePath, '/');
        if (!is_file($abs)) {
            return $this->fallback('missing_image');
        }
        $mime = mime_content_type($abs) ?: 'image/jpeg';
        $data = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($abs));
        $ai = $this->callOpenRouter(
            (string) config('openrouter.image_model'),
            'You moderate images for a youth sports fundraiser. Return JSON only: {"flagged":boolean,"categories":[],"reason":""}. Flag nudity, sexual content, violence, hate symbols, harassment, or anything unsuitable around minors. If unsure, flag.',
            [
                ['type' => 'text', 'text' => 'Review this supporter image for public display.'],
                ['type' => 'image_url', 'image_url' => ['url' => $data]],
            ]
        );
        return [
            'provider' => $ai['provider'],
            'model' => $ai['model'],
            'flagged' => (bool) ($ai['flagged'] ?? true),
            'categories' => $ai['categories'] ?? ['needs_review'],
            'raw' => $ai['raw'],
        ];
    }

    public function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = strtr($text, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '@' => 'a', '$' => 's']);
        $text = preg_replace('/[^a-z]+/u', '', $text) ?? '';
        return $text;
    }

    private function localTextFlags(string $normalized): array
    {
        $needles = ['fuck', 'shit', 'bitch', 'asshole', 'nigger', 'faggot', 'rape', 'porn', 'kill yourself'];
        $flags = [];
        foreach ($needles as $needle) {
            $compact = preg_replace('/[^a-z]+/', '', $needle) ?? $needle;
            if ($compact !== '' && str_contains($normalized, $compact)) {
                $flags[] = 'local_filter';
                break;
            }
        }
        return $flags;
    }

    private function callOpenRouter(string $model, string $system, mixed $userContent): array
    {
        $key = (string) config('openrouter.api_key', '');
        if ($key === '') {
            return $this->fallback('openrouter_unconfigured');
        }
        $payload = [
            'model' => $model,
            'temperature' => 0,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $userContent],
            ],
        ];
        $ch = curl_init(rtrim((string) config('openrouter.base_url'), '/') . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $key,
                'Content-Type: application/json',
                'HTTP-Referer: ' . (string) config('app.url'),
                'X-Title: Italy Volleyball Trip Fundraiser',
            ],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) config('openrouter.timeout_seconds', 25),
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if (!is_string($raw) || $raw === '') {
            return $this->fallback($err ?: 'empty_response');
        }
        $decoded = json_decode($raw, true);
        $content = $decoded['choices'][0]['message']['content'] ?? '';
        if (is_array($content)) {
            $content = json_encode($content);
        }
        if (preg_match('/\{.*\}/s', (string) $content, $m)) {
            $json = json_decode($m[0], true);
        } else {
            $json = null;
        }
        if (!is_array($json)) {
            return [
                'provider' => 'openrouter',
                'model' => $model,
                'flagged' => true,
                'categories' => ['unparsed_ai_response'],
                'raw' => $raw,
            ];
        }
        return [
            'provider' => 'openrouter',
            'model' => $model,
            'flagged' => (bool) ($json['flagged'] ?? true),
            'categories' => $json['categories'] ?? [],
            'raw' => $raw,
        ];
    }

    private function fallback(string $reason): array
    {
        return [
            'provider' => 'fallback',
            'model' => null,
            'flagged' => true,
            'categories' => [$reason, 'needs_human_review'],
            'raw' => $reason,
        ];
    }
}
