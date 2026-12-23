<?php
declare(strict_types=1);

namespace App;

use App\Controllers\AdminController;
use App\Controllers\CheckoutController;
use App\Controllers\MosaicController;
use App\Controllers\PublicController;
use App\Controllers\WebhookController;

final class Router
{
    public function dispatch(string $method, string $path): void
    {
        if (!installed() && !str_starts_with($path, '/install') && !str_starts_with($path, '/assets')) {
            redirect('/install');
        }

        $public = new PublicController();
        $mosaic = new MosaicController();
        $checkout = new CheckoutController();
        $admin = new AdminController();
        $webhook = new WebhookController();

        $routes = [
            'GET /' => [$public, 'home'],
            'GET /journey' => [$public, 'journey'],
            'GET /team' => [$public, 'team'],
            'GET /why' => [$public, 'why'],
            'GET /italy' => [$public, 'italy'],
            'GET /sponsor' => [$public, 'sponsor'],
            'GET /sponsors' => [$public, 'sponsors'],
            'GET /contact' => [$public, 'contact'],
            'POST /contact' => [$public, 'contactSubmit'],
            'GET /donate' => [$public, 'donate'],
            'GET /mosaic' => [$mosaic, 'index'],
            'GET /mosaic/live' => [$mosaic, 'live'],
            'GET /mosaic/qr' => [$mosaic, 'qr'],
            'GET /api/mosaic/live' => [$mosaic, 'liveApi'],
            'GET /api/mosaic/tiles' => [$mosaic, 'tilesApi'],
            'POST /api/text-preview' => [$mosaic, 'textPreview'],
            'POST /api/image-preview' => [$mosaic, 'imagePreview'],
            'GET /mosaic/draft-image' => [$mosaic, 'draftImage'],
            'POST /mosaic/change-square/{ref}' => [$mosaic, 'changeSquare'],
            'GET /mosaic/tile/{id}' => [$mosaic, 'tile'],
            'GET /mosaic/contribute/{id}' => [$mosaic, 'contribute'],
            'POST /mosaic/contribute/{id}' => [$mosaic, 'submit'],
            'GET /mosaic/revise/{token}' => [$mosaic, 'revise'],
            'POST /mosaic/revise/{token}' => [$mosaic, 'reviseSubmit'],
            'POST /checkout/donate' => [$checkout, 'donate'],
            'POST /checkout/journey-segment' => [$checkout, 'segment'],
            'POST /checkout/journey-distance' => [$checkout, 'distance'],
            'GET /checkout/success' => [$checkout, 'success'],
            'GET /checkout/cancel' => [$checkout, 'cancel'],
            'GET /checkout/simulate/{ref}' => [$checkout, 'simulate'],
            'POST /checkout/simulate/{ref}' => [$checkout, 'simulatePay'],
            'GET /api/payment/{ref}' => [$checkout, 'status'],
            'POST /webhooks/stripe' => [$webhook, 'stripe'],
            'GET /install' => [$public, 'installForm'],
            'POST /install' => [$public, 'installSubmit'],
            'GET /media/private/{kind}/{id}' => [$admin, 'privateMedia'],
            'GET /admin/login' => [$admin, 'loginForm'],
            'POST /admin/login' => [$admin, 'login'],
            'POST /admin/logout' => [$admin, 'logout'],
            'GET /admin' => [$admin, 'dashboard'],
            'GET /admin/content' => [$admin, 'content'],
            'POST /admin/content' => [$admin, 'saveContent'],
            'GET /admin/team' => [$admin, 'team'],
            'POST /admin/team' => [$admin, 'saveTeam'],
            'GET /admin/journey' => [$admin, 'journey'],
            'POST /admin/journey' => [$admin, 'saveJourney'],
            'GET /admin/mosaic' => [$admin, 'mosaic'],
            'POST /admin/mosaic' => [$admin, 'saveMosaic'],
            'GET /admin/moderation' => [$admin, 'moderation'],
            'GET /admin/moderation/{id}' => [$admin, 'review'],
            'POST /admin/moderation/{id}' => [$admin, 'reviewAction'],
            'GET /admin/payments' => [$admin, 'payments'],
            'POST /admin/payments/{id}' => [$admin, 'paymentAction'],
            'GET /admin/sponsors' => [$admin, 'sponsors'],
            'POST /admin/sponsors' => [$admin, 'saveSponsors'],
            'GET /admin/announcements' => [$admin, 'announcements'],
            'POST /admin/announcements' => [$admin, 'saveAnnouncements'],
            'GET /admin/messages' => [$admin, 'messages'],
            'GET /admin/export' => [$admin, 'export'],
            'GET /admin/settings' => [$admin, 'settings'],
            'POST /admin/settings' => [$admin, 'saveSettings'],
        ];

        foreach ($routes as $route => $handler) {
            [$routeMethod, $pattern] = explode(' ', $route, 2);
            if ($routeMethod !== strtoupper($method)) {
                continue;
            }
            $regex = '#^' . preg_replace('#\{([a-z]+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
            if (preg_match($regex, $path, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $handler[0]->{$handler[1]}(...array_values($params));
                return;
            }
        }

        http_response_code(404);
        View::render('pages/not-found', ['title' => 'Page not found']);
    }
}
