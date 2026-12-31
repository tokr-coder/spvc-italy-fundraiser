<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;

final class SponsorBoardService
{
    public const MAJOR_THRESHOLD_CENTS = 50000;

    public function board(): array
    {
        if (!Database::available()) {
            return ['major' => [], 'smaller' => [], 'all' => []];
        }

        $sponsors = Database::all(
            'SELECT id, display_name, email, website_url, recognition_blurb, logo_path, is_public, updated_at
             FROM sponsors
             ORDER BY id ASC'
        );
        $paidBySponsor = [];
        foreach (Database::all(
            'SELECT sponsor_id, COALESCE(SUM(amount_cents), 0) AS paid_cents
             FROM payments
             WHERE sponsor_id IS NOT NULL AND status IN ("paid", "partially_refunded")
             GROUP BY sponsor_id'
        ) as $row) {
            $paidBySponsor[(int) $row['sponsor_id']] = (int) $row['paid_cents'];
        }

        $groups = [];
        foreach ($sponsors as $sponsor) {
            $key = $this->groupKey($sponsor);
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'display_name' => '',
                    'website_url' => '',
                    'recognition_blurb' => '',
                    'logo_path' => '',
                    'is_public' => false,
                    'paid_cents' => 0,
                    'updated_at' => '',
                ];
            }
            $groups[$key]['paid_cents'] += $paidBySponsor[(int) $sponsor['id']] ?? 0;
            if (empty($sponsor['is_public'])) {
                continue;
            }
            $name = trim((string) $sponsor['display_name']);
            if ($name === '') {
                continue;
            }
            $groups[$key]['is_public'] = true;
            $updated = (string) ($sponsor['updated_at'] ?? '');
            if ($groups[$key]['display_name'] === '' || $updated >= $groups[$key]['updated_at']) {
                $groups[$key]['display_name'] = $name;
                $groups[$key]['website_url'] = trim((string) ($sponsor['website_url'] ?? ''));
                $groups[$key]['recognition_blurb'] = trim((string) ($sponsor['recognition_blurb'] ?? ''));
                $groups[$key]['updated_at'] = $updated;
            }
            $logo = $this->publicLogoPath((string) ($sponsor['logo_path'] ?? ''));
            if ($logo !== '' && $groups[$key]['logo_path'] === '') {
                $groups[$key]['logo_path'] = $logo;
            }
        }

        $all = [];
        foreach ($groups as $group) {
            if (!$group['is_public'] || $group['display_name'] === '') {
                continue;
            }
            $all[] = [
                'display_name' => $group['display_name'],
                'website_url' => $group['website_url'],
                'recognition_blurb' => $group['recognition_blurb'],
                'logo_path' => $group['logo_path'],
                'paid_cents' => $group['paid_cents'],
                'is_major' => $group['paid_cents'] > self::MAJOR_THRESHOLD_CENTS,
            ];
        }

        usort($all, static function (array $left, array $right): int {
            return strcasecmp($left['display_name'], $right['display_name']);
        });

        $major = array_values(array_filter($all, static fn(array $sponsor): bool => $sponsor['is_major']));
        $smaller = array_values(array_filter($all, static fn(array $sponsor): bool => !$sponsor['is_major']));

        return [
            'major' => $major,
            'smaller' => $smaller,
            'all' => $all,
        ];
    }

    public function smallerRows(array $sponsors, int $rowCount = 3): array
    {
        $rowCount = max(1, $rowCount);
        if ($sponsors === []) {
            return [];
        }
        $rows = array_fill(0, min($rowCount, count($sponsors)), []);
        foreach (array_values($sponsors) as $index => $sponsor) {
            $rows[$index % count($rows)][] = $sponsor;
        }
        return $rows;
    }

    private function groupKey(array $sponsor): string
    {
        $email = strtolower(trim((string) ($sponsor['email'] ?? '')));
        if ($email !== '') {
            return 'email:' . $email;
        }
        return 'id:' . (int) $sponsor['id'];
    }

    private function publicLogoPath(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($path === '' || str_contains($path, '..')) {
            return '';
        }
        $file = PUBLIC_ROOT . '/' . $path;
        return is_file($file) ? $path : '';
    }
}
