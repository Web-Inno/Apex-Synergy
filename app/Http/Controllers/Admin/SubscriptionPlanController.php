<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubscriptionPlanController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit
    ) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SubscriptionPlan::query()
                ->withCount('subscriptions')
                ->orderBy('price')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:subscription_plans,name'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:subscription_plans,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'billing_cycle' => ['required', 'string', Rule::in(['monthly', 'yearly', 'lifetime'])],
            'is_lifetime' => ['boolean'],
            'max_branches' => ['required', 'integer', 'min:1'],
            'max_menu_items' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'analytics_enabled' => ['boolean'],
            'promotional_tools_enabled' => ['boolean'],
            'priority_support' => ['boolean'],
        ]);

        $validated['slug'] = $validated['slug'] ?? Str::slug($validated['name']);
        $plan = SubscriptionPlan::create($validated);

        $this->audit->record($request, 'subscription_plan.created', 'subscription_plans', $plan, null, $plan->toArray());

        return response()->json(['data' => $plan], 201);
    }

    public function update(Request $request, SubscriptionPlan $plan): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:100', Rule::unique('subscription_plans', 'name')->ignore($plan->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'commission_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'billing_cycle' => ['sometimes', 'string', Rule::in(['monthly', 'yearly', 'lifetime'])],
            'is_lifetime' => ['sometimes', 'boolean'],
            'max_branches' => ['sometimes', 'integer', 'min:1'],
            'max_menu_items' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
            'analytics_enabled' => ['sometimes', 'boolean'],
            'promotional_tools_enabled' => ['sometimes', 'boolean'],
            'priority_support' => ['sometimes', 'boolean'],
        ]);

        $old = $plan->toArray();
        $plan->update($validated);

        $this->audit->record($request, 'subscription_plan.updated', 'subscription_plans', $plan, $old, $plan->refresh()->toArray());

        return response()->json(['data' => $plan]);
    }
}
