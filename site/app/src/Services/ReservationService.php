<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;
use RuntimeException;

final class ReservationService
{
    public function expireStale(): void
    {
        Database::transaction(function () {
            $stale = Database::all(
                'SELECT r.id, r.tile_id FROM tile_reservations r
                 WHERE r.status = "held" AND r.expires_at < NOW() FOR UPDATE'
            );
            foreach ($stale as $row) {
                Database::exec('UPDATE tile_reservations SET status = "expired" WHERE id = ?', [$row['id']]);
                Database::exec(
                    'UPDATE mosaic_tiles SET status = "available", reservation_id = NULL
                     WHERE id = ? AND status = "reserved" AND reservation_id = ?',
                    [$row['tile_id'], $row['id']]
                );
                Database::exec(
                    'UPDATE payments SET status = "expired", updated_at = NOW()
                     WHERE reservation_id = ? AND status = "pending"',
                    [$row['id']]
                );
            }
        });
    }

    public function hold(int $tileId): array
    {
        $this->expireStale();
        $minutes = (int) (new MosaicService())->config()['reservation_minutes'];
        return Database::transaction(function () use ($tileId, $minutes) {
            $tile = Database::one('SELECT * FROM mosaic_tiles WHERE id = ? FOR UPDATE', [$tileId]);
            if (!$tile) {
                throw new RuntimeException('That tile could not be found.');
            }
            if ($tile['status'] !== 'available') {
                throw new RuntimeException('That tile is no longer available.');
            }
            $token = random_token();
            $id = Database::insert(
                'INSERT INTO tile_reservations (token, tile_id, status, expires_at, created_at)
                 VALUES (?, ?, "held", DATE_ADD(NOW(), INTERVAL ? MINUTE), NOW())',
                [$token, $tileId, $minutes]
            );
            Database::exec(
                'UPDATE mosaic_tiles SET status = "reserved", reservation_id = ? WHERE id = ?',
                [$id, $tileId]
            );
            return ['id' => $id, 'token' => $token, 'tile' => $tile];
        });
    }

    public function release(int $reservationId): void
    {
        Database::transaction(function () use ($reservationId) {
            $res = Database::one('SELECT * FROM tile_reservations WHERE id = ? FOR UPDATE', [$reservationId]);
            if (!$res || $res['status'] !== 'held') {
                return;
            }
            Database::exec('UPDATE tile_reservations SET status = "released" WHERE id = ?', [$reservationId]);
            Database::exec(
                'UPDATE mosaic_tiles SET status = "available", reservation_id = NULL
                 WHERE id = ? AND reservation_id = ? AND status = "reserved"',
                [$res['tile_id'], $reservationId]
            );
        });
    }
}
