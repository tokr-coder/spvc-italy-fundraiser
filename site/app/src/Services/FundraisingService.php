<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;

final class FundraisingService
{
    public function summary(): array
    {
        $paid = Database::one(
            'SELECT COALESCE(SUM(amount_cents),0) AS raised, COUNT(*) AS payments
             FROM payments WHERE status IN ("paid","partially_refunded")'
        );
        $pending = Database::one('SELECT COALESCE(SUM(amount_cents),0) AS pending FROM payments WHERE status = "pending"');
        $goal = (int) (setting('fundraising_goal_cents', (string) config('fundraising.goal_cents', 2500000)));
        $raised = (int) ($paid['raised'] ?? 0);
        return [
            'raised_cents' => $raised,
            'pending_cents' => (int) ($pending['pending'] ?? 0),
            'goal_cents' => $goal,
            'percent' => $goal > 0 ? min(100, round($raised / $goal * 100, 1)) : 0,
            'payment_count' => (int) ($paid['payments'] ?? 0),
        ];
    }

    public function dashboard(): array
    {
        $summary = $this->summary();
        $tiles = Database::one(
            'SELECT
                SUM(status = "available") AS available,
                SUM(status = "paid_pending") AS pending_approval,
                SUM(status = "approved") AS approved,
                SUM(status = "rejected") AS rejected,
                SUM(status = "revision_requested") AS revision
             FROM mosaic_tiles'
        );
        $summary['tiles'] = $tiles ?: [];
        $summary['recent_payments'] = Database::all('SELECT * FROM payments ORDER BY created_at DESC LIMIT 8');
        $summary['recent_activity'] = Database::all('SELECT * FROM activity_log ORDER BY created_at DESC LIMIT 10');
        return $summary;
    }
}
