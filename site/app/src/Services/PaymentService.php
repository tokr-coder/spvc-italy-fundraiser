<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;
use RuntimeException;

final class PaymentService
{
    public function createPending(array $fields): array
    {
        $ref = random_token(16);
        $id = Database::insert(
            'INSERT INTO payments
             (public_ref, purpose, amount_cents, currency, status, stripe_customer_email, tile_id, reservation_id, segment_id, sponsor_id, km_amount, metadata_json, created_at, updated_at)
             VALUES (?, ?, ?, ?, "pending", ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
            [
                $ref,
                $fields['purpose'],
                $fields['amount_cents'],
                $fields['currency'] ?? 'CAD',
                $fields['email'] ?? null,
                $fields['tile_id'] ?? null,
                $fields['reservation_id'] ?? null,
                $fields['segment_id'] ?? null,
                $fields['sponsor_id'] ?? null,
                $fields['km_amount'] ?? null,
                isset($fields['metadata']) ? json_encode($fields['metadata']) : null,
            ]
        );
        return Database::one('SELECT * FROM payments WHERE id = ?', [$id]);
    }

    public function findByRef(string $ref): ?array
    {
        return Database::one('SELECT * FROM payments WHERE public_ref = ?', [$ref]);
    }

    public function markPaidFromSession(object $session, ?int $paymentId = null): void
    {
        $ref = $session->client_reference_id ?? ($session->metadata->payment_ref ?? null);
        $payment = $paymentId
            ? Database::one('SELECT * FROM payments WHERE id = ?', [$paymentId])
            : Database::one('SELECT * FROM payments WHERE public_ref = ? OR stripe_checkout_session_id = ?', [$ref, $session->id ?? '']);
        if (!$payment) {
            throw new RuntimeException('Payment record not found for checkout session.');
        }
        if (in_array($payment['status'], ['paid', 'refunded', 'partially_refunded'], true)) {
            return;
        }
        Database::transaction(function () use ($payment, $session) {
            $locked = Database::one('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$payment['id']]);
            if (!$locked || $locked['status'] === 'paid') {
                return;
            }
            Database::exec(
                'UPDATE payments SET status = "paid", paid_at = NOW(), stripe_checkout_session_id = COALESCE(stripe_checkout_session_id, ?),
                 stripe_payment_intent_id = ?, stripe_customer_email = COALESCE(?, stripe_customer_email), updated_at = NOW()
                 WHERE id = ?',
                [$session->id ?? null, $session->payment_intent ?? null, $session->customer_details->email ?? ($session->customer_email ?? null), $locked['id']]
            );
            if ($locked['purpose'] === 'tile' && $locked['tile_id'] && $locked['reservation_id']) {
                Database::exec('UPDATE tile_reservations SET status = "converted" WHERE id = ?', [$locked['reservation_id']]);
                Database::exec(
                    'UPDATE mosaic_tiles SET status = "paid_pending", payment_id = ?, public_visible = 0 WHERE id = ?',
                    [$locked['id'], $locked['tile_id']]
                );
            }
            if ($locked['purpose'] === 'journey_segment' && $locked['segment_id']) {
                Database::exec(
                    'UPDATE journey_segments SET status = "sponsored", sponsor_id = ?, payment_id = ? WHERE id = ? AND status <> "sponsored"',
                    [$locked['sponsor_id'], $locked['id'], $locked['segment_id']]
                );
                Database::insert(
                    'INSERT INTO journey_contributions (payment_id, segment_id, km_amount, created_at) VALUES (?, ?, NULL, NOW())',
                    [$locked['id'], $locked['segment_id']]
                );
            }
            if ($locked['purpose'] === 'journey_distance') {
                Database::insert(
                    'INSERT INTO journey_contributions (payment_id, segment_id, km_amount, created_at) VALUES (?, NULL, ?, NOW())',
                    [$locked['id'], $locked['km_amount']]
                );
            }
        });
        if ($payment['purpose'] === 'tile') {
            (new SubmissionService())->afterPayment((int) $payment['id']);
            unset($_SESSION['tile_draft']);
        }
        log_activity('payment_paid', $payment['public_ref']);
    }

    public function markFailed(string $sessionId): void
    {
        $payment = Database::one('SELECT * FROM payments WHERE stripe_checkout_session_id = ?', [$sessionId]);
        if (!$payment || $payment['status'] !== 'pending') {
            return;
        }
        Database::exec('UPDATE payments SET status = "failed", updated_at = NOW() WHERE id = ?', [$payment['id']]);
        if ($payment['reservation_id']) {
            (new ReservationService())->release((int) $payment['reservation_id']);
        }
    }

    public function recordRefund(int $paymentId, string $notes, ?int $adminId = null): void
    {
        $payment = Database::one('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        if (!$payment) {
            throw new RuntimeException('Payment not found.');
        }
        Database::exec(
            'UPDATE payments SET status = "refunded", refunded_at = NOW(), resolution_notes = ?, updated_at = NOW() WHERE id = ?',
            [$notes, $paymentId]
        );
        if ($payment['tile_id']) {
            Database::exec(
                'UPDATE mosaic_tiles SET public_visible = 0, status = "removed" WHERE id = ?',
                [$payment['tile_id']]
            );
            (new ImageProcessor())->unpublish((int) $payment['tile_id']);
        }
        log_activity('payment_refund_recorded', $notes, 'admin', $adminId);
    }

    public function processEvent(object $event): void
    {
        $existing = Database::one('SELECT id FROM payment_events WHERE stripe_event_id = ?', [$event->id]);
        if ($existing) {
            return;
        }
        Database::insert(
            'INSERT INTO payment_events (stripe_event_id, event_type, payment_id, payload_json, processed_at) VALUES (?, ?, NULL, ?, NOW())',
            [$event->id, $event->type, json_encode($event)]
        );
        if ($event->type === 'checkout.session.completed') {
            $this->markPaidFromSession($event->data->object);
        } elseif (in_array($event->type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
            $this->markFailed((string) $event->data->object->id);
        }
    }
}
