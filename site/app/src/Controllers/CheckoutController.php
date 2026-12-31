<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Database;
use App\Services\JourneyService;
use App\Services\PaymentService;
use App\Services\ReservationService;
use App\Services\StripeService;
use App\Services\SubmissionService;
use App\View;

final class CheckoutController
{
    public function donate(): void
    {
        require_post_csrf();
        $amount = (int) round(((float) ($_POST['amount'] ?? 0)) * 100);
        $email = trim((string) ($_POST['email'] ?? ''));
        $name = trim((string) ($_POST['display_name'] ?? 'Supporter'));
        if ($amount < 500 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Enter a donation of at least $5 and a valid email.');
            redirect('/donate');
        }
        $sponsorId = (new SubmissionService())->createSponsor([
            'display_name' => $name,
            'email' => $email,
            'is_public' => !empty($_POST['is_public']),
        ]);
        $payment = (new PaymentService())->createPending([
            'purpose' => 'donation',
            'amount_cents' => $amount,
            'currency' => 'CAD',
            'email' => $email,
            'sponsor_id' => $sponsorId,
        ]);
        $this->startCheckout($payment, '/donate');
    }

    public function segment(): void
    {
        require_post_csrf();
        $segmentId = (int) ($_POST['segment_id'] ?? 0);
        $email = trim((string) ($_POST['email'] ?? ''));
        $name = trim((string) ($_POST['display_name'] ?? ''));
        $segment = Database::one('SELECT * FROM journey_segments WHERE id = ?', [$segmentId]);
        if (!$segment || $segment['status'] === 'sponsored' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'That segment cannot be sponsored right now.');
            redirect('/journey');
        }
        $sponsorId = (new SubmissionService())->createSponsor([
            'display_name' => $name,
            'email' => $email,
            'is_public' => !empty($_POST['is_public']),
        ]);
        $payment = (new PaymentService())->createPending([
            'purpose' => 'journey_segment',
            'amount_cents' => (int) $segment['sponsorship_cents'],
            'currency' => 'CAD',
            'email' => $email,
            'segment_id' => $segmentId,
            'sponsor_id' => $sponsorId,
        ]);
        $this->startCheckout($payment, '/journey');
    }

    public function distance(): void
    {
        require_post_csrf();
        $km = (float) ($_POST['km'] ?? 0);
        $email = trim((string) ($_POST['email'] ?? ''));
        $name = trim((string) ($_POST['display_name'] ?? ''));
        $price = (int) config('fundraising.journey_km_price_cents', 100);
        $amount = (int) round($km * $price);
        if ($km < 1 || $amount < 100 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Choose at least 1 km and enter your name and email.');
            redirect('/journey');
        }
        $sponsorId = (new SubmissionService())->createSponsor([
            'display_name' => $name,
            'email' => $email,
            'is_public' => !empty($_POST['is_public']),
        ]);
        $payment = (new PaymentService())->createPending([
            'purpose' => 'journey_distance',
            'amount_cents' => $amount,
            'currency' => 'CAD',
            'email' => $email,
            'sponsor_id' => $sponsorId,
            'km_amount' => $km,
        ]);
        $this->startCheckout($payment, '/journey');
    }

    public function support(): void
    {
        require_post_csrf();
        $blurbId = trim((string) ($_POST['blurb'] ?? ''));
        $aspect = trim((string) ($_POST['aspect'] ?? ''));
        $amount = (int) round(((float) ($_POST['custom_amount'] ?? 0)) * 100);
        $choiceRaw = trim((string) ($_POST['choice'] ?? ''));
        if ($choiceRaw !== '' && str_contains($choiceRaw, ':')) {
            [$aspect, $amountValue] = explode(':', $choiceRaw, 2);
            $aspect = trim($aspect);
            $amount = (int) round(((float) $amountValue) * 100);
        }
        $email = trim((string) ($_POST['email'] ?? ''));
        $name = trim((string) ($_POST['display_name'] ?? ''));
        $choice = journey_sponsorship_choice($blurbId, $aspect);
        if (!$choice || $amount < 500 || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Choose a journey sponsorship of at least $5 and enter your name and a valid email.');
            redirect('/journey');
        }
        $sponsorId = (new SubmissionService())->createSponsor([
            'display_name' => $name,
            'email' => $email,
            'is_public' => !empty($_POST['is_public']),
        ]);
        $payment = (new PaymentService())->createPending([
            'purpose' => 'journey_distance',
            'amount_cents' => $amount,
            'currency' => 'CAD',
            'email' => $email,
            'sponsor_id' => $sponsorId,
            'metadata' => [
                'journey_blurb' => $choice['blurb_id'],
                'journey_aspect' => $choice['aspect'],
                'journey_label' => $choice['blurb_title'] . ' · ' . $choice['aspect_label'],
            ],
        ]);
        $this->startCheckout($payment, '/journey');
    }

    public function success(): void
    {
        $ref = (string) ($_GET['ref'] ?? '');
        $payment = (new PaymentService())->findByRef($ref);
        View::render('pages/checkout-success', ['title' => 'Thank you', 'payment' => $payment]);
    }

    public function cancel(): void
    {
        $ref = (string) ($_GET['ref'] ?? '');
        $payment = $ref ? (new PaymentService())->findByRef($ref) : null;
        if ($payment && $payment['status'] === 'pending' && $payment['reservation_id']) {
            (new ReservationService())->release((int) $payment['reservation_id']);
            Database::exec('UPDATE payments SET status = "expired", updated_at = NOW() WHERE id = ? AND status = "pending"', [$payment['id']]);
            flash('success', 'Your tile details are still saved. You can return to the flag and continue.');
        }
        View::render('pages/checkout-cancel', ['title' => 'Payment cancelled', 'payment' => $payment]);
    }

    public function simulate(string $ref): void
    {
        $stripe = new StripeService();
        if (!$stripe->simulateEnabled()) {
            http_response_code(404);
            echo 'Not found';
            return;
        }
        $payment = (new PaymentService())->findByRef($ref);
        View::render('pages/simulate', ['title' => 'Simulate payment', 'payment' => $payment], 'plain');
    }

    public function simulatePay(string $ref): void
    {
        require_post_csrf();
        $stripe = new StripeService();
        if (!$stripe->simulateEnabled()) {
            http_response_code(404);
            echo 'Not found';
            return;
        }
        $payment = (new PaymentService())->findByRef($ref);
        if (!$payment) {
            redirect('/');
        }
        $session = (object) [
            'id' => 'sim_' . $ref,
            'client_reference_id' => $ref,
            'payment_intent' => 'pi_sim_' . $ref,
            'customer_email' => $payment['stripe_customer_email'],
            'customer_details' => (object) ['email' => $payment['stripe_customer_email']],
            'metadata' => (object) ['payment_ref' => $ref],
        ];
        (new PaymentService())->markPaidFromSession($session, (int) $payment['id']);
        unset($_SESSION['tile_draft']);
        redirect('/checkout/success?ref=' . urlencode($ref));
    }

    public function status(string $ref): void
    {
        $payment = (new PaymentService())->findByRef($ref);
        json_response([
            'status' => $payment['status'] ?? 'missing',
            'purpose' => $payment['purpose'] ?? null,
        ]);
    }

    private function startCheckout(array $payment, string $cancel): void
    {
        try {
            $url = (new StripeService())->createCheckout($payment, '/checkout/success', $cancel);
            redirect($url);
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            redirect($cancel);
        }
    }
}
