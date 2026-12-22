<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\BulkActionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BulkActionController extends Controller
{
    public function __construct(private readonly BulkActionService $bulk) {}

    public function restaurants(Request $request): JsonResponse
    {
        return $this->handle($request, 'restaurants', ['approve', 'reject', 'suspend', 'reactivate']);
    }

    public function branches(Request $request): JsonResponse
    {
        return $this->handle($request, 'branches', ['approve', 'reject', 'suspend', 'restore']);
    }

    public function deliveryPartners(Request $request): JsonResponse
    {
        return $this->handle($request, 'delivery_partners', ['verify', 'reject', 'suspend', 'reactivate']);
    }

    public function subscriptions(Request $request): JsonResponse
    {
        return $this->handle($request, 'subscriptions', ['suspend', 'resume']);
    }

    public function orders(Request $request): JsonResponse
    {
        return $this->handle($request, 'orders', ['cancel']);
    }

    public function advertisements(Request $request): JsonResponse
    {
        $action = $request->string('action')->toString();
        $requiredPermission = match ($action) {
            'approve', 'resume' => 'advertisements.approve',
            'reject' => 'advertisements.reject',
            'pause' => 'advertisements.pause',
            default => null,
        };

        if ($requiredPermission !== null && ! $request->user()?->hasPermission($requiredPermission)) {
            abort(403, 'You are not authorized to perform this action.');
        }

        return $this->handle($request, 'advertisements', ['approve', 'reject', 'pause', 'resume']);
    }

    /**
     * @param  list<string>  $allowedActions
     */
    private function handle(Request $request, string $resource, array $allowedActions): JsonResponse
    {
        $action = $request->input('action');
        $requiresReason = is_string($action) && in_array($action, BulkActionService::CONSEQUENTIAL_ACTIONS, true);

        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in($allowedActions)],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'reason' => [$requiresReason ? 'required' : 'nullable', 'string', 'min:3', 'max:500'],
        ]);

        $result = $this->bulk->execute(
            $request,
            $resource,
            $validated['action'],
            $validated['ids'],
            $validated['reason'] ?? null
        );

        return response()->json($result);
    }
}
