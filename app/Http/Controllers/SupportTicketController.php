<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupportTicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = SupportTicket::query()->with(['messages.sender:id,name'])->latest();

        if (! ($user->hasRole('admin') || $user->hasPermission('support.view'))) {
            $query->where('user_id', $user->id);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['nullable', 'string', Rule::in(['low', 'normal', 'high', 'urgent'])],
        ]);

        $user = $request->user();

        if (! empty($validated['order_id']) && ! ($user->hasRole('admin') || $user->hasPermission('support.manage'))) {
            $ownsOrder = Order::query()
                ->whereKey($validated['order_id'])
                ->where('customer_id', $user->id)
                ->exists();

            abort_unless($ownsOrder, 403, 'You can only link support tickets to your own orders.');
        }

        $ticket = SupportTicket::create([
            'user_id' => $user->id,
            'order_id' => $validated['order_id'] ?? null,
            'subject' => $validated['subject'],
            'description' => $validated['description'],
            'priority' => $validated['priority'] ?? 'normal',
            'status' => 'open',
        ]);

        return response()->json(['data' => $ticket], 201);
    }

    public function reply(Request $request, SupportTicket $supportTicket): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || $user->hasPermission('support.manage') || $supportTicket->user_id === $user->id, 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $message = $supportTicket->messages()->create([
            'sender_id' => $user->id,
            'message' => $validated['message'],
        ]);

        return response()->json(['data' => $message], 201);
    }

    public function updateStatus(Request $request, SupportTicket $supportTicket): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || $user->hasPermission('support.manage'), 403);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['open', 'in_progress', 'resolved', 'closed'])],
        ]);

        $supportTicket->forceFill([
            'status' => $validated['status'],
            'assigned_to' => $supportTicket->assigned_to ?? $request->user()->id,
        ])->save();

        return response()->json(['data' => $supportTicket->refresh()]);
    }
}
