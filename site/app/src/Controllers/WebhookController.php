<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\PaymentService;
use App\Services\StripeService;

final class WebhookController
{
    public function stripe(): void
    {
        $payload = file_get_contents('php://input') ?: '';
        $signature = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        try {
            $event = (new StripeService())->constructEvent($payload, $signature);
            (new PaymentService())->processEvent($event);
            http_response_code(200);
            echo 'ok';
        } catch (\Throwable $e) {
            http_response_code(400);
            echo 'invalid';
        }
    }
}
