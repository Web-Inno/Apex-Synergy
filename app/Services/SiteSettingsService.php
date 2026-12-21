<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SiteSettingsService
{
    public const CACHE_KEY = 'site_settings.public';

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * @return array<string, mixed>
     */
    public function publicSettings(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
            $defaults = [];

            foreach (SystemSetting::publicKeys() as $key) {
                $defaults[$key] = SystemSetting::ALLOWLIST[$key]['default'];
            }

            try {
                $rows = SystemSetting::query()
                    ->whereIn('key', SystemSetting::publicKeys())
                    ->where('is_public', true)
                    ->get();

                foreach ($rows as $row) {
                    $defaults[$row->key] = $row->typedValue();
                }
            } catch (Throwable) {
                // Keep safe defaults when the table is not yet migrated.
            }

            $logoPath = $defaults['site_logo_path'] ?? null;
            $defaults['site_logo_url'] = $logoPath
                ? Storage::disk('public')->url($logoPath)
                : null;

            return $defaults;
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $settings = $this->publicSettings();

        return $settings[$key] ?? $default;
    }

    public function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
