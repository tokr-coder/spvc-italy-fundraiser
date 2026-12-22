<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;

final class JourneyService
{
    public function activeRoute(): ?array
    {
        return Database::one('SELECT * FROM journey_routes WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
    }

    public function overview(): array
    {
        $route = $this->activeRoute();
        if (!$route) {
            return ['route' => null, 'segments' => [], 'milestones' => [], 'updates' => [], 'sponsored_km' => 0, 'progress' => 0];
        }
        $segments = Database::all('SELECT s.*, sp.display_name, sp.is_public FROM journey_segments s LEFT JOIN sponsors sp ON sp.id = s.sponsor_id WHERE s.route_id = ? ORDER BY s.sort_order, s.start_km', [$route['id']]);
        $milestones = Database::all('SELECT * FROM journey_milestones WHERE route_id = ? ORDER BY sort_order, km_mark', [$route['id']]);
        $updates = Database::all('SELECT * FROM journey_updates WHERE is_published = 1 ORDER BY created_at DESC');
        $contrib = Database::one(
            'SELECT COALESCE(SUM(CASE WHEN c.segment_id IS NOT NULL THEN (seg.end_km - seg.start_km) ELSE c.km_amount END),0) AS km
             FROM journey_contributions c
             JOIN payments p ON p.id = c.payment_id
             LEFT JOIN journey_segments seg ON seg.id = c.segment_id
             WHERE p.status = "paid"'
        );
        $sponsoredKm = (float) ($contrib['km'] ?? 0);
        $total = max(0.01, (float) $route['total_km']);
        $raised = (new FundraisingService())->summary()['raised_cents'];
        foreach ($milestones as &$milestone) {
            $milestone['unlocked'] = ((int) $milestone['is_completed'] === 1) || $raised >= (int) $milestone['unlock_cents'] || $sponsoredKm >= (float) $milestone['km_mark'];
        }
        unset($milestone);
        return [
            'route' => $route,
            'segments' => $segments,
            'milestones' => $milestones,
            'updates' => $updates,
            'sponsored_km' => $sponsoredKm,
            'progress' => min(100, round($sponsoredKm / $total * 100, 1)),
        ];
    }
}
