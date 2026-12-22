<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class UploadService
{
    public function storeOriginal(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The image could not be uploaded.');
        }
        $max = (int) config('uploads.max_bytes', 8 * 1024 * 1024);
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $max) {
            throw new RuntimeException('Please upload an image smaller than ' . round($max / 1048576, 1) . ' MB.');
        }
        $tmp = (string) $file['tmp_name'];
        $real = realpath($tmp) ?: $tmp;
        $fromTemp = str_starts_with($real, sys_get_temp_dir());
        if (!is_uploaded_file($tmp) && PHP_SAPI !== 'cli' && !$fromTemp) {
            throw new RuntimeException('The upload was not accepted.');
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp) ?: '';
        $allowed = config('uploads.allowed_mimes', []);
        if (!in_array($mime, $allowed, true)) {
            throw new RuntimeException('Please upload a JPEG, PNG, WebP, or GIF image.');
        }
        $info = @getimagesize($tmp);
        if ($info === false) {
            throw new RuntimeException('That file is not a readable image.');
        }
        [$width, $height] = $info;
        if ($width < (int) config('uploads.min_width', 200) || $height < (int) config('uploads.min_height', 200)) {
            throw new RuntimeException('Please use an image at least 200 by 200 pixels.');
        }
        if ($width > (int) config('uploads.max_width', 6000) || $height > (int) config('uploads.max_height', 6000)) {
            throw new RuntimeException('Please use an image no larger than 6000 pixels on a side.');
        }
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'bin',
        };
        $dir = PUBLIC_ROOT . '/storage/originals/' . date('Y/m');
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('The image could not be stored.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($tmp, $dest) && !rename($tmp, $dest) && !copy($tmp, $dest)) {
            throw new RuntimeException('The image could not be saved.');
        }
        @chmod($dest, 0640);
        return [
            'path' => 'storage/originals/' . date('Y/m') . '/' . $name,
            'mime' => $mime,
            'width' => $width,
            'height' => $height,
        ];
    }

    public function absolute(string $relative): string
    {
        $relative = ltrim(str_replace(['..', '\\'], '', $relative), '/');
        return PUBLIC_ROOT . '/' . $relative;
    }
}
