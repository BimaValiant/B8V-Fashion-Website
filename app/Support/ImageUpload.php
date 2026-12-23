<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageUpload
{
    /**
     * Store an uploaded image on the public disk and return its asset-relative path.
     */
    public static function store(UploadedFile $file, string $directory, ?string $replacingPath = null): string
    {
        $storedPath = $file->store(trim($directory, '/'), 'public');

        if ($replacingPath !== null && $replacingPath !== '') {
            self::deleteIfManaged($replacingPath);
        }

        return 'storage/'.ltrim($storedPath, '/');
    }

    /**
     * Delete a previously uploaded file from the public disk when managed under storage/.
     */
    public static function deleteIfManaged(?string $path): void
    {
        $normalized = ltrim(str_replace('\\', '/', trim((string) $path)), '/');

        if (! str_starts_with($normalized, 'storage/')) {
            return;
        }

        $relative = substr($normalized, strlen('storage/'));

        if ($relative !== '' && Storage::disk('public')->exists($relative)) {
            Storage::disk('public')->delete($relative);
        }
    }
}
