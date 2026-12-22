<?php

namespace App\Http\Controllers\GrowthHub;

use App\Http\Controllers\Controller;
use App\Http\Requests\GrowthHub\StoreGrowthDisplayRequest;
use App\Http\Requests\GrowthHub\UpdateGrowthDisplayRequest;
use App\Models\GrowthProposal;
use App\Models\GrowthPublicDisplay;
use App\Services\AuditLogService;
use App\Services\GrowthHub\GrowthDisplayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class AdminGrowthDisplayController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        $query = GrowthPublicDisplay::query()
            ->with('proposal:id,reference_number,title,business_name,status')
            ->latest('id');

        if ($request->filled('display_type')) {
            $query->where('display_type', $request->string('display_type')->toString());
        }

        if ($request->filled('placement')) {
            $query->where('placement', $request->string('placement')->toString());
        }

        $items = $query->paginate(20)->through(function (GrowthPublicDisplay $display): array {
            return [
                ...$display->toArray(),
                'effective_status' => $display->effectiveStatus(),
            ];
        });

        return response()->json(['data' => $items]);
    }

    public function store(
        StoreGrowthDisplayRequest $request,
        GrowthDisplayService $displays
    ): JsonResponse {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        $proposal = GrowthProposal::query()->findOrFail($request->validated('proposal_id'));

        try {
            $display = $displays->createDisplay(
                $proposal,
                $request->user(),
                $request->validated(),
                $request->file('image')
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record(
            $request,
            'growth_public_display.created',
            'growth_public_displays',
            $display,
            null,
            $display->only(['proposal_id', 'display_type', 'placement', 'is_enabled'])
        );

        return response()->json([
            'data' => [
                ...$display->toArray(),
                'effective_status' => $display->effectiveStatus(),
            ],
        ], 201);
    }

    public function update(
        UpdateGrowthDisplayRequest $request,
        GrowthPublicDisplay $display,
        GrowthDisplayService $displays
    ): JsonResponse {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        try {
            $updated = $displays->updateDisplay(
                $display,
                $request->user(),
                $request->validated(),
                $request->file('image')
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->audit->record(
            $request,
            'growth_public_display.updated',
            'growth_public_displays',
            $updated,
            null,
            $updated->only(['placement', 'priority', 'starts_at', 'ends_at', 'is_enabled'])
        );

        return response()->json([
            'data' => [
                ...$updated->toArray(),
                'effective_status' => $updated->effectiveStatus(),
            ],
        ]);
    }

    public function toggle(
        Request $request,
        GrowthPublicDisplay $display,
        GrowthDisplayService $displays
    ): JsonResponse {
        Gate::authorize('manageAdmin', GrowthProposal::class);

        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
        ]);

        $old = ['is_enabled' => $display->is_enabled];
        $updated = $displays->toggleDisplay($display, $request->user(), (bool) $validated['is_enabled']);

        $this->audit->record(
            $request,
            'growth_public_display.toggled',
            'growth_public_displays',
            $updated,
            $old,
            ['is_enabled' => $updated->is_enabled]
        );

        return response()->json([
            'data' => [
                ...$updated->toArray(),
                'effective_status' => $updated->effectiveStatus(),
            ],
        ]);
    }
}
