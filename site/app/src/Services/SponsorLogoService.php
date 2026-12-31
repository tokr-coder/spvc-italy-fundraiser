<?php
declare(strict_types=1);

namespace App\Services;

use App\Database;
use RuntimeException;

final class SponsorLogoService
{
    public function publicSponsors(): array
    {
        $this->backfillMissingMosaicLogos();
        $rows = Database::all(
            'SELECT id, display_name, website_url, recognition_blurb, logo_path
             FROM sponsors WHERE is_public = 1 ORDER BY display_name'
        );
        foreach ($rows as &$row) {
            $row['logo_path'] = $this->displayPath($row);
        }
        unset($row);
        return $rows;
    }

    public function withDisplayLogo(array $sponsor): array
    {
        $sponsor['logo_path'] = $this->displayPath($sponsor);
        $sponsor['logo_source'] = $this->logoSource($sponsor);
        return $sponsor;
    }

    public function displayPath(array $sponsor): string
    {
        $stored = $this->existingPublicPath((string) ($sponsor['logo_path'] ?? ''));
        if ($stored !== '') {
            return $stored;
        }
        $sponsorId = (int) ($sponsor['id'] ?? 0);
        if ($sponsorId < 1) {
            return '';
        }
        return $this->mosaicLogoPath($sponsorId);
    }

    public function storeUploadedLogo(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Please choose a logo image.');
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The logo could not be uploaded.');
        }
        $max = (int) config('uploads.max_bytes', 8 * 1024 * 1024);
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $max) {
            throw new RuntimeException('Please upload a logo smaller than ' . round($max / 1048576, 1) . ' MB.');
        }
        $tmp = (string) $file['tmp_name'];
        $real = realpath($tmp) ?: $tmp;
        $fromTemp = str_starts_with($real, sys_get_temp_dir());
        if (!is_uploaded_file($tmp) && PHP_SAPI !== 'cli' && !$fromTemp) {
            throw new RuntimeException('The logo upload was not accepted.');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp) ?: '';
        $allowed = config('uploads.allowed_mimes', []);
        if (!in_array($mime, $allowed, true)) {
            throw new RuntimeException('Please upload a JPEG, PNG, WebP, or GIF logo.');
        }
        $info = @getimagesize($tmp);
        if ($info === false) {
            throw new RuntimeException('That file is not a readable image.');
        }
        [$width, $height] = $info;
        if ($width < 40 || $height < 40) {
            throw new RuntimeException('Please use a logo at least 40 by 40 pixels.');
        }
        if ($width > (int) config('uploads.max_width', 6000) || $height > (int) config('uploads.max_height', 6000)) {
            throw new RuntimeException('Please use a logo no larger than 6000 pixels on a side.');
        }
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'bin',
        };
        $dir = PUBLIC_ROOT . '/media/sponsors';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('The logo could not be stored.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($tmp, $dest) && !rename($tmp, $dest) && !copy($tmp, $dest)) {
            throw new RuntimeException('The logo could not be saved.');
        }
        @chmod($dest, 0644);
        return 'media/sponsors/' . $name;
    }

    public function assignLogo(int $sponsorId, string $path): void
    {
        $path = $this->existingPublicPath($path);
        if ($sponsorId < 1 || $path === '') {
            throw new RuntimeException('The sponsor logo could not be saved.');
        }
        Database::exec(
            'UPDATE sponsors SET logo_path = ?, updated_at = NOW() WHERE id = ?',
            [$path, $sponsorId]
        );
    }

    public function clearLogo(int $sponsorId): void
    {
        if ($sponsorId < 1) {
            return;
        }
        Database::exec(
            'UPDATE sponsors SET logo_path = NULL, updated_at = NOW() WHERE id = ?',
            [$sponsorId]
        );
    }

    public function maybeStoreFromRequest(int $sponsorId): void
    {
        $file = $_FILES['logo'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return;
        }
        $this->assignLogo($sponsorId, $this->storeUploadedLogo($file));
    }

    public function adoptMosaicImage(int $sponsorId): void
    {
        if ($sponsorId < 1) {
            return;
        }
        $sponsor = Database::one('SELECT id, logo_path FROM sponsors WHERE id = ?', [$sponsorId]);
        if (!$sponsor) {
            return;
        }
        if ($this->existingPublicPath((string) ($sponsor['logo_path'] ?? '')) !== '') {
            return;
        }
        $copied = $this->copyMosaicImage($sponsorId);
        if ($copied !== '') {
            $this->assignLogo($sponsorId, $copied);
        }
    }

    public function backfillMissingMosaicLogos(): void
    {
        $sponsors = Database::all(
            'SELECT id, logo_path FROM sponsors WHERE logo_path IS NULL OR logo_path = ""'
        );
        foreach ($sponsors as $sponsor) {
            $this->adoptMosaicImage((int) $sponsor['id']);
        }
    }

    private function logoSource(array $sponsor): string
    {
        $stored = $this->existingPublicPath((string) ($sponsor['logo_path'] ?? ''));
        if ($stored !== '') {
            return str_starts_with($stored, 'media/tiles/') ? 'mosaic' : 'upload';
        }
        return $this->mosaicLogoPath((int) ($sponsor['id'] ?? 0)) !== '' ? 'mosaic' : '';
    }

    private function mosaicLogoPath(int $sponsorId): string
    {
        $row = $this->latestMosaicImage($sponsorId);
        if (!$row) {
            return '';
        }
        $tilePath = 'media/tiles/tile-' . (int) $row['tile_id'] . '.jpg';
        return $this->existingPublicPath($tilePath);
    }

    private function copyMosaicImage(int $sponsorId): string
    {
        $row = $this->latestMosaicImage($sponsorId);
        if (!$row) {
            return '';
        }
        $original = ltrim(str_replace(['..', '\\'], '', (string) ($row['original_path'] ?? '')), '/');
        $source = '';
        $ext = 'jpg';
        if ($original !== '' && is_file(PUBLIC_ROOT . '/' . $original)) {
            $source = PUBLIC_ROOT . '/' . $original;
            $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION) ?: 'jpg');
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $ext = 'jpg';
            }
            if ($ext === 'jpeg') {
                $ext = 'jpg';
            }
        } else {
            $tile = 'media/tiles/tile-' . (int) $row['tile_id'] . '.jpg';
            if (is_file(PUBLIC_ROOT . '/' . $tile)) {
                $source = PUBLIC_ROOT . '/' . $tile;
            }
        }
        if ($source === '') {
            return '';
        }
        $dir = PUBLIC_ROOT . '/media/sponsors';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return '';
        }
        $rel = 'media/sponsors/sponsor-' . $sponsorId . '.' . $ext;
        if (!copy($source, PUBLIC_ROOT . '/' . $rel)) {
            return $this->existingPublicPath('media/tiles/tile-' . (int) $row['tile_id'] . '.jpg');
        }
        @chmod(PUBLIC_ROOT . '/' . $rel, 0644);
        return $rel;
    }

    private function latestMosaicImage(int $sponsorId): ?array
    {
        return Database::one(
            'SELECT s.id AS submission_id, s.tile_id, m.original_path
             FROM submissions s
             JOIN mosaic_tiles t ON t.id = s.tile_id
             LEFT JOIN submission_media m ON m.submission_id = s.id
             WHERE s.sponsor_id = ?
               AND s.submission_type IN ("photo", "selfie")
               AND s.moderation_status = "approved"
               AND t.public_visible = 1
             ORDER BY s.id DESC, m.id DESC
             LIMIT 1',
            [$sponsorId]
        );
    }

    public function existingPublicPath(string $path): string
    {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($path === '' || str_contains($path, '..')) {
            return '';
        }
        if (!str_starts_with($path, 'media/sponsors/') && !str_starts_with($path, 'media/tiles/')) {
            return '';
        }
        return is_file(PUBLIC_ROOT . '/' . $path) ? $path : '';
    }
}
