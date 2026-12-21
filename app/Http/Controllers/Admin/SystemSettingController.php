<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditLogService;
use App\Services\SiteSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SystemSettingController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function publicIndex(SiteSettingsService $settingsService): JsonResponse
    {
        return response()->json([
            'data' => $settingsService->publicSettings(),
        ]);
    }

    public function index(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.settings.index');
        }

        $existing = SystemSetting::query()
            ->whereIn('key', array_keys(SystemSetting::ALLOWLIST))
            ->get()
            ->keyBy('key');

        $items = [];
        foreach (SystemSetting::ALLOWLIST as $key => $meta) {
            $row = $existing->get($key);

            $items[] = [
                'key' => $key,
                'value' => $row ? $row->typedValue() : $meta['default'],
                'group' => $meta['group'],
                'type' => $meta['type'],
                'is_public' => $meta['is_public'],
                'updated_by' => $row?->updated_by,
                'updated_at' => $row?->updated_at?->toIso8601String(),
            ];
        }

        return response()->json(['data' => $items]);
    }

    public function upsert(Request $request, SiteSettingsService $settingsService): JsonResponse
    {
        $base = $request->validate([
            'key' => ['required', 'string', Rule::in(array_keys(SystemSetting::ALLOWLIST))],
        ]);

        $key = $base['key'];
        $meta = SystemSetting::ALLOWLIST[$key];

        $rawValue = $request->input('value');
        if ($meta['type'] === 'json' && is_string($rawValue)) {
            $decoded = json_decode($rawValue, true);
            $rawValue = is_array($decoded) ? $decoded : $rawValue;
        }

        $valueRules = ['value' => $meta['rules']];
        if ($key === 'social_links') {
            $valueRules['value.facebook'] = ['nullable', 'url', 'max:255'];
            $valueRules['value.instagram'] = ['nullable', 'url', 'max:255'];
            $valueRules['value.tiktok'] = ['nullable', 'url', 'max:255'];
        }

        $validated = Validator::make(['value' => $rawValue], $valueRules)->validate();

        $storedValue = $meta['type'] === 'json'
            ? json_encode($validated['value'])
            : ($validated['value'] !== null ? (string) $validated['value'] : null);

        $setting = DB::transaction(function () use ($request, $key, $meta, $storedValue) {
            $existing = SystemSetting::query()->where('key', $key)->first();
            $oldValue = $existing?->typedValue();

            $setting = SystemSetting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $storedValue,
                    'group' => $meta['group'],
                    'type' => $meta['type'],
                    'is_public' => $meta['is_public'],
                    'updated_by' => $request->user()->id,
                ]
            );

            $this->audit->record(
                $request,
                'setting.updated',
                'settings',
                $setting,
                $existing ? ['key' => $key, 'value' => $oldValue] : null,
                ['key' => $key, 'value' => $setting->typedValue()]
            );

            return $setting;
        });

        $settingsService->forgetCache();

        return response()->json([
            'data' => [
                'id' => $setting->id,
                'key' => $setting->key,
                'value' => $setting->typedValue(),
                'group' => $setting->group,
                'type' => $setting->type,
                'is_public' => $setting->is_public,
            ],
        ]);
    }

    public function uploadLogo(Request $request, SiteSettingsService $settingsService): JsonResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $previous = SystemSetting::query()->where('key', 'site_logo_path')->value('value');
        $path = $request->file('logo')->store('site/logo', 'public');

        try {
            $setting = DB::transaction(function () use ($request, $path, $previous) {
                $setting = SystemSetting::updateOrCreate(
                    ['key' => 'site_logo_path'],
                    [
                        'value' => $path,
                        'group' => 'identity',
                        'type' => 'string',
                        'is_public' => true,
                        'updated_by' => $request->user()->id,
                    ]
                );

                $this->audit->record(
                    $request,
                    'setting.logo.updated',
                    'settings',
                    $setting,
                    $previous ? ['site_logo_path' => $previous] : null,
                    ['site_logo_path' => $path]
                );

                return $setting;
            });
        } catch (Throwable $e) {
            try {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            } catch (Throwable $cleanupException) {
                Log::warning('Failed to clean up newly uploaded site logo after DB failure.', [
                    'path' => $path,
                    'error' => $cleanupException->getMessage(),
                ]);
            }

            throw $e;
        }

        $settingsService->forgetCache();

        if ($previous && $previous !== $path) {
            try {
                if (Storage::disk('public')->exists($previous)) {
                    Storage::disk('public')->delete($previous);
                }
            } catch (Throwable $cleanupException) {
                Log::warning('Failed to delete previous site logo after update.', [
                    'previous_path' => $previous,
                    'error' => $cleanupException->getMessage(),
                ]);
            }
        }

        return response()->json([
            'data' => [
                'site_logo_path' => $path,
                'site_logo_url' => Storage::disk('public')->url($path),
            ],
        ]);
    }
}
