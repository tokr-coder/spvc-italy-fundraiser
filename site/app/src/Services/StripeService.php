<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Stripe\StripeClient;
use Stripe\Webhook;

final class StripeService
{
    public const PAYMENT_DESCRIPTION = 'SPVC Italy Trip Donation';
    public const CAMPAIGN_METADATA_KEY = 'campaign';
    public const CAMPAIGN_METADATA_VALUE = 'SPVC Italy';

    public function configured(): bool
    {
        return (string) config('stripe.secret_key', '') !== '';
    }

    public function simulateEnabled(): bool
    {
        return config('app.env') === 'local' && (bool) config('stripe.simulate', false);
    }

    public function createCheckout(array $payment, string $successPath, string $cancelPath): string
    {
        if ($this->simulateEnabled()) {
            return '/checkout/simulate/' . $payment['public_ref'];
        }
        if (!$this->configured()) {
            throw new RuntimeException('Online payments are not configured yet.');
        }
        $client = new StripeClient((string) config('stripe.secret_key'));
        $session = $client->checkout->sessions->create(
            $this->checkoutSessionParams($payment, $successPath, $cancelPath)
        );
        \App\Database::exec(
            'UPDATE payments SET stripe_checkout_session_id = ?, updated_at = NOW() WHERE id = ?',
            [$session->id, $payment['id']]
        );
        return $session->url;
    }

    public function checkoutSessionParams(array $payment, string $successPath, string $cancelPath): array
    {
        $metadata = $this->paymentMetadata($payment);
        return [
            'mode' => 'payment',
            'success_url' => url($successPath) . '?ref=' . urlencode($payment['public_ref']),
            'cancel_url' => url($cancelPath) . '?ref=' . urlencode($payment['public_ref']),
            'customer_email' => $payment['stripe_customer_email'] ?: null,
            'client_reference_id' => $payment['public_ref'],
            'metadata' => $metadata,
            'payment_intent_data' => [
                'description' => self::PAYMENT_DESCRIPTION,
                'metadata' => $metadata,
            ],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower((string) $payment['currency']),
                    'unit_amount' => (int) $payment['amount_cents'],
                    'product_data' => [
                        'name' => $this->productName($payment['purpose']),
                    ],
                ],
            ]],
        ];
    }

    public function constructEvent(string $payload, string $signature)
    {
        $secret = (string) config('stripe.webhook_secret', '');
        if ($secret === '') {
            throw new RuntimeException('Webhook secret is not configured.');
        }
        return Webhook::constructEvent($payload, $signature, $secret);
    }

    public function paymentMetadata(array $payment): array
    {
        $metadata = [
            self::CAMPAIGN_METADATA_KEY => self::CAMPAIGN_METADATA_VALUE,
            'payment_ref' => (string) $payment['public_ref'],
            'purpose' => (string) $payment['purpose'],
        ];
        if (!empty($payment['tile_id'])) {
            $metadata['tile_id'] = (string) $payment['tile_id'];
        }
        if (!empty($payment['segment_id'])) {
            $metadata['segment_id'] = (string) $payment['segment_id'];
        }
        $stored = [];
        if (!empty($payment['metadata_json'])) {
            $decoded = json_decode((string) $payment['metadata_json'], true);
            $stored = is_array($decoded) ? $decoded : [];
        }
        foreach (['journey_blurb', 'journey_aspect', 'journey_label'] as $key) {
            if (!empty($stored[$key])) {
                $metadata[$key] = substr((string) $stored[$key], 0, 450);
            }
        }
        return $metadata;
    }

    private function productName(string $purpose): string
    {
        return match ($purpose) {
            'tile' => 'Italian Flag mosaic tile',
            'journey_segment' => 'Journey to Italy segment sponsorship',
            'journey_distance' => 'Journey to Italy sponsorship',
            default => 'Italy trip donation',
        };
    }
}
