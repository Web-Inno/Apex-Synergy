<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\RestaurantProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RestaurantProfileMediaController extends Controller
{
    private const DISK = 'public';

    private const LOGO_DIR = 'restaurants/logos';

    private const COVER_DIR = 'restaurants/covers';

    public function update(Request $request): JsonResponse
    {
        $profile = $request->user()?->restaurantProfile;
        abort_if(! $profile, 404, 'Restaurant profile not found.');

        $normalized = [];
        foreach (['remove_logo', 'remove_cover_image'] as $flag) {
            if ($request->has($flag) && is_string($request->input($flag))) {
                $parsed = filter_var($request->input($flag), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($parsed !== null) {
                    $normalized[$flag] = $parsed;
                }
            }
        }
        if ($normalized !== []) {
            $request->merge($normalized);
        }

        $validated = $request->validate([
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cover_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_cover_image' => ['sometimes', 'boolean'],
        ], [
            'logo.image' => 'Store logo must be a valid image file.',
            'logo.mimes' => 'Store logo must be a JPG, JPEG, PNG, or WEBP file.',
            'logo.max' => 'Store logo must not exceed 2MB.',
            'cover_image.image' => 'Cover banner must be a valid image file.',
            'cover_image.mimes' => 'Cover banner must be a JPG, JPEG, PNG, or WEBP file.',
            'cover_image.max' => 'Cover banner must not exceed 2MB.',
        ]);

        $logoFile = $request->hasFile('logo') ? $request->file('logo') : null;
        $coverFile = $request->hasFile('cover_image') ? $request->file('cover_image') : null;
        $removeLogo = (bool) ($validated['remove_logo'] ?? false);
        $removeCover = (bool) ($validated['remove_cover_image'] ?? false);

        if ($logoFile === null && $coverFile === null && ! $removeLogo && ! $removeCover) {
            return response()->json([
                'message' => 'Please select a logo or cover photo to upload or remove.',
            ], 422);
        }

        $newLogoPath = null;
        $newCoverPath = null;
        $previousLogo = null;
        $previousCover = null;
        $finalLogo = null;
        $finalCover = null;

        try {
            $updatedProfile = DB::transaction(function () use (
                $profile,
                $logoFile,
                $coverFile,
                $removeLogo,
                $removeCover,
                &$newLogoPath,
                &$newCoverPath,
                &$previousLogo,
                &$previousCover,
                &$finalLogo,
                &$finalCover
            ): RestaurantProfile {
                $locked = RestaurantProfile::query()
                    ->whereKey($profile->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $previousLogo = $locked->logo;
                $previousCover = $locked->cover_image;
                $finalLogo = $previousLogo;
                $finalCover = $previousCover;

                if ($logoFile !== null) {
                    $newLogoPath = $this->storeFile($logoFile, self::LOGO_DIR);
                    $finalLogo = $newLogoPath;
                    $locked->logo = $finalLogo;
                } elseif ($removeLogo) {
                    $finalLogo = null;
                    $locked->logo = null;
                }

                if ($coverFile !== null) {
                    $newCoverPath = $this->storeFile($coverFile, self::COVER_DIR);
                    $finalCover = $newCoverPath;
                    $locked->cover_image = $finalCover;
                } elseif ($removeCover) {
                    $finalCover = null;
                    $locked->cover_image = null;
                }

                $locked->save();

                return $locked->refresh();
            });
        } catch (RuntimeException $e) {
            $this->deleteIfManaged($newLogoPath, self::LOGO_DIR);
            $this->deleteIfManaged($newCoverPath, self::COVER_DIR);
            report($e);

            return response()->json(['message' => 'Unable to store profile image. Please try again.'], 500);
        } catch (Throwable $e) {
            $this->deleteIfManaged($newLogoPath, self::LOGO_DIR);
            $this->deleteIfManaged($newCoverPath, self::COVER_DIR);

            throw $e;
        }

        if ($previousLogo !== null && $previousLogo !== $finalLogo) {
            $this->deleteIfManaged($previousLogo, self::LOGO_DIR);
        }
        if ($previousCover !== null && $previousCover !== $finalCover) {
            $this->deleteIfManaged($previousCover, self::COVER_DIR);
        }

        return response()->json([
            'message' => 'Store profile images updated successfully.',
            'data' => [
                'id' => $updatedProfile->id,
                'logo' => $updatedProfile->logo,
                'logo_url' => $updatedProfile->logoUrl(),
                'cover_image' => $updatedProfile->cover_image,
                'cover_image_url' => $updatedProfile->coverImageUrl(),
            ],
        ]);
    }

    private function storeFile(UploadedFile $file, string $directory): string
    {
        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $filename = Str::uuid()->toString().'.'.$extension;
        $storedPath = Storage::disk(self::DISK)->putFileAs($directory, $file, $filename);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Failed to store restaurant profile image.');
        }

        return $storedPath;
    }

    private function deleteIfManaged(?string $path, string $directory): void
    {
        if (! is_string($path)) {
            return;
        }

        $trimmed = trim($path);
        if (
            $trimmed === ''
            || preg_match('/^(https?:\/\/|\/\/|data:|\/)/i', $trimmed) === 1
            || str_contains($trimmed, '..')
            || str_contains($trimmed, '\\')
            || preg_match('#^'.preg_quote($directory, '#').'/[A-Za-z0-9._-]+$#', $trimmed) !== 1
        ) {
            return;
        }

        try {
            $disk = Storage::disk(self::DISK);
            if ($disk->exists($trimmed)) {
                $disk->delete($trimmed);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
