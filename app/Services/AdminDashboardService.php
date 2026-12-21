<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\DeliveryFeeRule;
use App\Models\DeliveryPartnerProfile;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\ServiceZone;
use App\Models\Settlement;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AdminDashboardService
{
    /**
     * Build dashboard metrics using grouped aggregate queries (no per-row queries).
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $userRoles = User::query()
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->selectRaw('roles.slug as role_slug, count(*) as aggregate')
            ->groupBy('roles.slug')
            ->pluck('aggregate', 'role_slug')
            ->map(fn ($count) => (int) $count)
            ->all();

        $userStatuses = $this->groupCounts(User::query(), 'status');

        $restaurantStatuses = $this->groupCounts(RestaurantProfile::query(), 'approval_status');
        $branchStatuses = $this->groupCounts(RestaurantBranch::query(), 'approval_status');
        $branchOperatingStatuses = $this->groupCounts(RestaurantBranch::query(), 'operating_status');

        $partnerStatuses = $this->groupCounts(DeliveryPartnerProfile::query(), 'verification_status');
        $partnerAvailability = $this->groupCounts(DeliveryPartnerProfile::query(), 'availability_status');

        $subscriptionStatuses = $this->groupCounts(RestaurantSubscription::query(), 'status');

        $orderStatuses = $this->groupCounts(Order::query(), 'order_status');
        $orderPaymentStatuses = $this->groupCounts(Order::query(), 'payment_status');

        $paymentStatuses = $this->groupCounts(Payment::query(), 'status');
        $deliveryStatuses = $this->groupCounts(Delivery::query(), 'status');

        $menuItemStatuses = $this->groupCounts(MenuItem::query(), 'moderation_status');

        $refundSummary = $this->statusAmountSummary(Refund::query());
        $settlementSummary = $this->statusAmountSummary(Settlement::query());
        $ticketStatuses = $this->groupCounts(SupportTicket::query(), 'status');

        return [
            'users' => [
                'total' => (int) User::query()->count(),
                'by_role' => $this->withDefaults($userRoles, ['admin', 'restaurant', 'customer', 'delivery_partner']),
                'by_status' => $this->withDefaults($userStatuses, ['active', 'suspended', 'deactivated']),
            ],
            'restaurants' => [
                'total' => (int) RestaurantProfile::query()->count(),
                ...$this->withDefaults($restaurantStatuses, ['pending', 'approved', 'rejected', 'suspended']),
                'by_status' => $this->withDefaults($restaurantStatuses, ['pending', 'approved', 'rejected', 'suspended']),
            ],
            'branches' => [
                'total' => (int) RestaurantBranch::query()->count(),
                ...$this->withDefaults($branchStatuses, ['pending', 'approved', 'rejected', 'suspended']),
                ...$this->withDefaults($branchOperatingStatuses, ['online', 'offline', 'busy']),
                'by_approval_status' => $this->withDefaults($branchStatuses, ['pending', 'approved', 'rejected', 'suspended']),
                'by_operating_status' => $this->withDefaults($branchOperatingStatuses, ['online', 'offline', 'busy']),
            ],
            'delivery_partners' => [
                'total' => (int) DeliveryPartnerProfile::query()->count(),
                ...$this->withDefaults($partnerStatuses, ['pending', 'approved', 'rejected', 'suspended']),
                ...$this->withDefaults($partnerAvailability, ['available', 'busy', 'offline']),
                'by_status' => $this->withDefaults($partnerStatuses, ['pending', 'approved', 'rejected', 'suspended']),
                'by_availability_status' => $this->withDefaults($partnerAvailability, ['available', 'busy', 'offline']),
            ],
            'subscriptions' => [
                'total' => (int) RestaurantSubscription::query()->count(),
                ...$this->withDefaults($subscriptionStatuses, ['pending', 'active', 'cancelled', 'expired']),
                'by_status' => $this->withDefaults($subscriptionStatuses, ['pending', 'active', 'cancelled', 'expired']),
            ],
            'orders' => [
                'total' => (int) Order::query()->count(),
                'by_status' => $this->withDefaults($orderStatuses, [
                    'pending',
                    'accepted',
                    'preparing',
                    'ready_for_pickup',
                    'picked_up',
                    'on_the_way',
                    'delivered',
                    'completed',
                    'rejected',
                    'cancelled',
                    'failed',
                ]),
                'by_payment_status' => $this->withDefaults($orderPaymentStatuses, [
                    'unpaid',
                    'pending',
                    'paid',
                    'failed',
                    'partially_refunded',
                    'refunded',
                ]),
            ],
            'payments' => [
                'total' => (int) Payment::query()->count(),
                'by_status' => $this->withDefaults($paymentStatuses, [
                    'pending',
                    'paid',
                    'failed',
                    'partially_refunded',
                    'refunded',
                ]),
            ],
            'deliveries' => [
                'total' => (int) Delivery::query()->count(),
                'active' => $this->sumStatuses($deliveryStatuses, ['assigned', 'accepted', 'picked_up', 'on_the_way']),
                'by_status' => $this->withDefaults($deliveryStatuses, [
                    'assigned',
                    'accepted',
                    'picked_up',
                    'on_the_way',
                    'delivered',
                    'failed',
                ]),
            ],
            'menu_items' => [
                'total' => (int) MenuItem::query()->count(),
                'pending_moderation' => $menuItemStatuses[MenuItem::MODERATION_PENDING] ?? 0,
                'by_status' => $this->withDefaults($menuItemStatuses, [
                    MenuItem::MODERATION_PENDING,
                    MenuItem::MODERATION_APPROVED,
                    MenuItem::MODERATION_REJECTED,
                    MenuItem::MODERATION_SUSPENDED,
                ]),
            ],
            'refunds' => [
                'total' => (int) Refund::query()->count(),
                ...$this->withDefaults(array_map(fn ($row) => $row['count'], $refundSummary), [
                    'pending',
                    'approved',
                    'processed',
                    'rejected',
                ]),
                'by_status' => $refundSummary,
            ],
            'settlements' => [
                'total' => (int) Settlement::query()->count(),
                ...$this->withDefaults(array_map(fn ($row) => $row['count'], $settlementSummary), [
                    'pending',
                    'processed',
                    'cancelled',
                ]),
                'by_status' => $settlementSummary,
            ],
            'support_tickets' => [
                'total' => (int) SupportTicket::query()->count(),
                ...$this->withDefaults($ticketStatuses, ['open', 'in_progress', 'resolved', 'closed']),
                'by_status' => $this->withDefaults($ticketStatuses, ['open', 'in_progress', 'resolved', 'closed']),
            ],
            'service_zones' => [
                'total' => (int) ServiceZone::query()->count(),
                'active' => (int) ServiceZone::query()->where('is_active', true)->count(),
                'inactive' => (int) ServiceZone::query()->where('is_active', false)->count(),
                'active_fee_rules' => (int) DeliveryFeeRule::query()->where('is_active', true)->count(),
            ],
            'pending' => [
                'restaurants' => $restaurantStatuses['pending'] ?? 0,
                'branches' => $branchStatuses['pending'] ?? 0,
                'delivery_partners' => $partnerStatuses['pending'] ?? 0,
                'subscriptions' => $subscriptionStatuses['pending'] ?? 0,
                'menu_items' => $menuItemStatuses[MenuItem::MODERATION_PENDING] ?? 0,
                'refunds' => ($refundSummary['pending']['count'] ?? 0) + ($refundSummary['approved']['count'] ?? 0),
                'settlements' => $settlementSummary['pending']['count'] ?? 0,
                'support_tickets' => ($ticketStatuses['open'] ?? 0) + ($ticketStatuses['in_progress'] ?? 0),
                'orders_unassigned' => (int) Order::query()
                    ->whereIn('order_status', ['pending', 'accepted', 'preparing', 'ready_for_pickup'])
                    ->whereDoesntHave('delivery')
                    ->count(),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    private function groupCounts(Builder $query, string $column): array
    {
        return $query
            ->selectRaw("{$column} as group_key, count(*) as aggregate")
            ->groupBy($column)
            ->pluck('aggregate', 'group_key')
            ->map(fn ($count) => (int) $count)
            ->all();
    }

    /**
     * @return array<string, array{count: int, amount: float}>
     */
    private function statusAmountSummary(Builder $query, string $statusColumn = 'status', string $amountColumn = 'amount'): array
    {
        return $query
            ->selectRaw("{$statusColumn} as group_key, count(*) as aggregate, coalesce(sum({$amountColumn}), 0) as total_amount")
            ->groupBy($statusColumn)
            ->get()
            ->mapWithKeys(fn ($row) => [
                (string) $row->group_key => [
                    'count' => (int) $row->aggregate,
                    'amount' => round((float) $row->total_amount, 2),
                ],
            ])
            ->all();
    }

    /**
     * @param  array<string, int>  $counts
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    private function withDefaults(array $counts, array $keys): array
    {
        $result = [];

        foreach ($keys as $key) {
            $result[$key] = $counts[$key] ?? 0;
        }

        return $result;
    }

    /**
     * @param  array<string, int>  $counts
     * @param  list<string>  $keys
     */
    private function sumStatuses(array $counts, array $keys): int
    {
        $total = 0;

        foreach ($keys as $key) {
            $total += $counts[$key] ?? 0;
        }

        return $total;
    }
}
