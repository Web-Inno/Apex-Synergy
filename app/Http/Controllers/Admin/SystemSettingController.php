<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemSettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SystemSetting::query()->orderBy('group')->orderBy('key')->get(),
        ]);
    }

    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:150'],
            'value' => ['nullable', 'string'],
            'group' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:30'],
        ]);

        $setting = SystemSetting::updateOrCreate(
            ['key' => $validated['key']],
            [
                'value' => $validated['value'] ?? null,
                'group' => $validated['group'] ?? 'general',
                'type' => $validated['type'] ?? 'string',
                'updated_by' => $request->user()->id,
            ]
        );

        return response()->json(['data' => $setting]);
    }
}
