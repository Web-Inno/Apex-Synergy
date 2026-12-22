<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiSecurityEvent;
use App\Models\AiUsageLog;
use App\Models\SupportTicket;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AiOperationsController extends Controller
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Admin Support Tickets queue (reuses existing SupportTicket model & endpoints).
     */
    public function supportIndex(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.support.index');
        }

        $query = SupportTicket::query()
            ->with([
                'user:id,name,email',
                'order:id,order_number,order_status,total_amount',
                'assignee:id,name',
                'messages.sender:id,name',
            ])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->string('priority')->toString());
        }

        if ($request->filled('q')) {
            $q = trim($request->string('q')->toString());
            $query->where(function ($sub) use ($q) {
                $sub->where('subject', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        $perPage = max(5, min(50, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
            ],
            'counts' => [
                'open' => SupportTicket::query()->where('status', 'open')->count(),
                'in_progress' => SupportTicket::query()->where('status', 'in_progress')->count(),
                'resolved' => SupportTicket::query()->where('status', 'resolved')->count(),
                'closed' => SupportTicket::query()->where('status', 'closed')->count(),
            ],
        ]);
    }

    /**
     * Admin AI Security Events & Operational Health Center.
     * Never exposes API keys or internal secrets.
     */
    public function alertsIndex(Request $request): JsonResponse|View
    {
        if (! $request->expectsJson()) {
            return view('pages.admin.ai-alerts.index');
        }

        $query = AiSecurityEvent::query()
            ->with([
                'user:id,name,email',
                'order:id,order_number',
                'reviewer:id,name',
            ])
            ->latest('id');

        if ($request->filled('severity')) {
            $query->where('severity', $request->string('severity')->toString());
        }

        if ($request->filled('review_status')) {
            $query->where('review_status', $request->string('review_status')->toString());
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        $perPage = max(5, min(50, (int) $request->query('per_page', 15)));
        $paginator = $query->paginate($perPage);

        $todayStart = now()->startOfDay();
        $last24h = now()->subHours(24);
        $tokensToday = (int) AiUsageLog::query()->where('created_at', '>=', $todayStart)->sum('total_tokens');
        $dailyBudget = max(1, (int) config('ai.daily_token_budget', 500000));

        $health = [
            'ai_enabled' => (bool) config('ai.enabled', false),
            'provider' => (string) config('ai.provider', 'groq'),
            'configured_model' => (string) config('ai.model', ''),
            'api_key_configured' => trim((string) config('services.groq.api_key', '')) !== '',
            'escalation_email_configured' => filter_var(trim((string) config('ai.escalation_email', '')), FILTER_VALIDATE_EMAIL) !== false,
            'requests_today' => AiUsageLog::query()->where('created_at', '>=', $todayStart)->count(),
            'tokens_today' => $tokensToday,
            'daily_token_budget' => $dailyBudget,
            'budget_utilization_pct' => round(min(100, ($tokensToday / $dailyBudget) * 100), 1),
            'failed_requests_24h' => AiUsageLog::query()->where('created_at', '>=', $last24h)->whereIn('status', ['provider_error', 'timeout'])->count(),
            'rate_limited_24h' => AiUsageLog::query()->where('created_at', '>=', $last24h)->where('status', 'rate_limited')->count(),
            'last_success_at' => AiUsageLog::query()->where('status', 'success')->latest('created_at')->value('created_at'),
            'open_security_events' => AiSecurityEvent::query()->whereIn('review_status', [AiSecurityEvent::REVIEW_NEW, AiSecurityEvent::REVIEW_INVESTIGATING])->count(),
        ];

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
            ],
            'health' => $health,
        ]);
    }

    /**
     * Update an AI security event's review status and investigation notes.
     */
    public function reviewAlert(Request $request, AiSecurityEvent $event): JsonResponse
    {
        $validated = $request->validate([
            'review_status' => ['required', 'string', Rule::in([
                AiSecurityEvent::REVIEW_NEW,
                AiSecurityEvent::REVIEW_INVESTIGATING,
                AiSecurityEvent::REVIEW_RESOLVED,
                AiSecurityEvent::REVIEW_DISMISSED,
            ])],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $old = $event->only(['review_status', 'admin_notes']);

        $event->forceFill([
            'review_status' => $validated['review_status'],
            'admin_notes' => $validated['admin_notes'] ?? $event->admin_notes,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ])->save();

        $this->audit->record(
            $request,
            'ai_security_event.reviewed',
            'ai_assistant',
            $event,
            $old,
            $event->only(['review_status', 'admin_notes'])
        );

        return response()->json(['data' => $event->refresh()->load(['user:id,name,email', 'reviewer:id,name'])]);
    }
}
