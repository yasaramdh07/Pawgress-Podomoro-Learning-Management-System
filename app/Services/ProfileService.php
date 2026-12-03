<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class ProfileService
{
    private const AVATAR_SIZE = 256;
    private const AVATAR_DIR = 'uploads/avatars';

    public function updateProfile(User $user, string $name, string $username): void
    {
        $user->update([
            'name' => trim($name),
            'username' => trim($username),
        ]);
    }

    public function updatePassword(User $user, string $newPassword): void
    {
        $user->update([
            'password' => $newPassword,
        ]);
    }

    /**
     * Resize uploaded JPG/PNG/WebP image to 256x256 square via GD and save with random name.
     */
    public function updateAvatar(User $user, UploadedFile $file): string
    {
        $raw = @file_get_contents($file->getRealPath());
        if ($raw === false) {
            throw new RuntimeException('Gagal membaca file gambar.');
        }

        $source = @imagecreatefromstring($raw);
        if ($source === false) {
            throw new RuntimeException('File gambar tidak valid atau rusak.');
        }

        $source = $this->applyExifOrientation($source, $file->getRealPath(), $file->getMimeType());

        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $side = min($srcW, $srcH);
        $srcX = (int) floor(($srcW - $side) / 2);
        $srcY = (int) floor(($srcH - $side) / 2);

        $target = imagecreatetruecolor(self::AVATAR_SIZE, self::AVATAR_SIZE);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        imagefilledrectangle($target, 0, 0, self::AVATAR_SIZE, self::AVATAR_SIZE, $transparent);

        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            $srcX,
            $srcY,
            self::AVATAR_SIZE,
            self::AVATAR_SIZE,
            $side,
            $side
        );

        $directory = public_path(self::AVATAR_DIR);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = Str::random(32) . '.webp';
        $relativePath = self::AVATAR_DIR . '/' . $filename;
        $fullPath = public_path($relativePath);

        $saved = function_exists('imagewebp')
            ? imagewebp($target, $fullPath, 88)
            : imagepng($target, $fullPath);

        imagedestroy($source);
        imagedestroy($target);

        if (! $saved) {
            throw new RuntimeException('Gagal menyimpan foto profil.');
        }

        $this->deleteOldAvatar($user->avatar_path);

        $user->update(['avatar_path' => $relativePath]);

        return $relativePath;
    }

    private function applyExifOrientation(\GdImage $image, string $path, ?string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = $exif['Orientation'] ?? null;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => null,
        };

        if ($rotated instanceof \GdImage) {
            imagedestroy($image);
            return $rotated;
        }

        return $image;
    }

    private function deleteOldAvatar(?string $oldPath): void
    {
        if (! $oldPath || ! str_starts_with($oldPath, self::AVATAR_DIR . '/')) {
            return;
        }

        $fullOldPath = public_path($oldPath);
        if (is_file($fullOldPath)) {
            @unlink($fullOldPath);
        }
    }
}
