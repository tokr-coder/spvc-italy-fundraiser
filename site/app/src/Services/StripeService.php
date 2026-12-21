<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Stripe\StripeClient;
use Stripe\Webhook;

final class StripeService
{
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
        $session = $client->checkout->sessions->create([
            'mode' => 'payment',
            'success_url' => url($successPath) . '?ref=' . urlencode($payment['public_ref']),
            'cancel_url' => url($cancelPath) . '?ref=' . urlencode($payment['public_ref']),
            'customer_email' => $payment['stripe_customer_email'] ?: null,
            'client_reference_id' => $payment['public_ref'],
            'metadata' => [
                'payment_ref' => $payment['public_ref'],
                'purpose' => $payment['purpose'],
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
        ]);
        \App\Database::exec(
            'UPDATE payments SET stripe_checkout_session_id = ?, updated_at = NOW() WHERE id = ?',
            [$session->id, $payment['id']]
        );
        return $session->url;
    }

    public function constructEvent(string $payload, string $signature)
    {
        $secret = (string) config('stripe.webhook_secret', '');
        if ($secret === '') {
            throw new RuntimeException('Webhook secret is not configured.');
        }
        return Webhook::constructEvent($payload, $signature, $secret);
    }

    private function productName(string $purpose): string
    {
        return match ($purpose) {
            'tile' => 'Italian Flag mosaic tile',
            'journey_segment' => 'Journey to Italy segment sponsorship',
            'journey_distance' => 'Journey to Italy distance contribution',
            default => 'Italy trip donation',
        };
    }
}
