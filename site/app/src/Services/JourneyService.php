<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;

final class JourneyService
{
    public function overview(): array
    {
        $updates = Database::all('SELECT * FROM journey_updates WHERE is_published = 1 ORDER BY created_at DESC');
        return ['updates' => $updates];
    }
}
