<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MenuItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuModerationController extends Controller
{
    public function pending(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.menu-items.pending');
        }

        $items = MenuItem::query()
            ->where('moderation_status', MenuItem::MODERATION_PENDING)
            ->with([
                'restaurantProfile:id,name,slug',
                'category:id,name',
                'variants:id,menu_item_id,name,price,is_available',
            ])
            ->orderBy('created_at')
            ->get();

        return response()->json(['data' => $items]);
    }

    public function moderate(Request $request, MenuItem $menuItem): JsonResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in([
                    MenuItem::MODERATION_APPROVED,
                    MenuItem::MODERATION_REJECTED,
                    MenuItem::MODERATION_SUSPENDED,
                ]),
            ],
            'reason' => [
                Rule::requiredIf(fn () => in_array($request->input('status'), [
                    MenuItem::MODERATION_REJECTED,
                    MenuItem::MODERATION_SUSPENDED,
                ], true)),
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $updated = DB::transaction(function () use ($request, $menuItem, $validated) {
            $locked = MenuItem::query()->whereKey($menuItem->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'moderation_status' => $locked->moderation_status,
                'moderation_reason' => $locked->moderation_reason,
                'reviewed_by' => $locked->reviewed_by,
                'reviewed_at' => $locked->reviewed_at?->toIso8601String(),
            ];

            $newStatus = $validated['status'];
            $newReason = $newStatus === MenuItem::MODERATION_APPROVED
                ? null
                : ($validated['reason'] ?? null);

            $locked->forceFill([
                'moderation_status' => $newStatus,
                'moderation_reason' => $newReason,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ])->save();

            AuditLog::create([
                'user_id' => $request->user()->id,
                'action' => "menu_item.{$newStatus}",
                'module' => 'menu',
                'auditable_type' => MenuItem::class,
                'auditable_id' => $locked->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'moderation_status' => $locked->moderation_status,
                    'moderation_reason' => $locked->moderation_reason,
                    'reviewed_by' => $locked->reviewed_by,
                    'reviewed_at' => $locked->reviewed_at?->toIso8601String(),
                ],
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);

            return $locked->refresh()->load(['restaurantProfile:id,name,slug', 'category:id,name', 'variants']);
        });

        return response()->json(['data' => $updated]);
    }
}
