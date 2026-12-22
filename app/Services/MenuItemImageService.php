<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class MenuItemImageService
{
    public const DISK = 'public';

    public const DIRECTORY = 'menu-items';

    public function store(UploadedFile $file): string
    {
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = Storage::disk(self::DISK)->putFileAs(self::DIRECTORY, $file, $filename);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Failed to store menu item image.');
        }

        return $storedPath;
    }

    public function isManagedStoragePath(?string $path): bool
    {
        if (! is_string($path)) {
            return false;
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return false;
        }

        if (preg_match('/^(https?:\/\/|\/\/|data:|\/)/i', $trimmed) === 1) {
            return false;
        }

        if (str_contains($trimmed, '..') || str_contains($trimmed, '\\')) {
            return false;
        }

        return preg_match('#^'.preg_quote(self::DIRECTORY, '#').'/[A-Za-z0-9._-]+$#', $trimmed) === 1;
    }

    public function deleteIfManaged(?string $path): bool
    {
        if (! $this->isManagedStoragePath($path)) {
            return false;
        }

        $normalized = trim((string) $path);

        try {
            $disk = Storage::disk(self::DISK);
            if (! $disk->exists($normalized)) {
                return false;
            }

            return $disk->delete($normalized);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    public function publicUrl(?string $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);
        if (preg_match('/^(https?:\/\/|data:|\/)/i', $trimmed) === 1) {
            return $trimmed;
        }

        return '/storage/'.ltrim($trimmed, '/');
    }
}
