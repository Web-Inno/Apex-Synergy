<?php

namespace App\Services\Admin;

use App\Models\Advertisement;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\RestaurantSubscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use App\Services\Advertising\AdvertisementService;
use App\Services\AuditLogService;
use App\Services\OrderStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

class BulkActionService
{
    public const CONSEQUENTIAL_ACTIONS = ['reject', 'suspend', 'cancel', 'pause'];

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly OrderStatusService $orderStatusService,
        private readonly AdvertisementService $advertisementService,
    ) {}

    /**
     * Execute a bulk action with per-record locking, validation, and audit logging.
     *
     * @param  list<int>  $ids
     * @return array{
     *     action: string,
     *     resource: string,
     *     summary: array{requested: int, succeeded: int, skipped: int, failed: int},
     *     results: array{
     *         succeeded: list<array{id: int, label: string, status: string}>,
     *         skipped: list<array{id: int, label: string, reason: string}>,
     *         failed: list<array{id: int, label: string, reason: string}>
     *     }
     * }
     */
    public function execute(
        Request $request,
        string $resource,
        string $action,
        array $ids,
        ?string $reason = null
    ): array {
        $uniqueIds = array_values(array_unique(array_map('intval', $ids)));
        $actor = $request->user();

        $succeeded = [];
        $skipped = [];
        $failed = [];

        foreach ($uniqueIds as $id) {
            try {
                $outcome = DB::transaction(function () use ($request, $actor, $resource, $action, $id, $reason): array {
                    return match ($resource) {
                        'restaurants' => $this->handleRestaurant($request, $actor, $action, $id, $reason),
                        'branches' => $this->handleBranch($request, $actor, $action, $id, $reason),
                        'delivery_partners' => $this->handleDeliveryPartner($request, $actor, $action, $id, $reason),
                        'subscriptions' => $this->handleSubscription($request, $actor, $action, $id, $reason),
                        'orders' => $this->handleOrder($request, $actor, $action, $id, $reason),
                        'advertisements' => $this->handleAdvertisement($request, $actor, $action, $id, $reason),
                        default => ['outcome' => 'failed', 'id' => $id, 'label' => "#{$id}", 'reason' => 'Unsupported resource.'],
                    };
                });

                if ($outcome['outcome'] === 'succeeded') {
                    $succeeded[] = [
                        'id' => $outcome['id'],
                        'label' => $outcome['label'],
                        'status' => $outcome['status'],
                    ];
                } elseif ($outcome['outcome'] === 'skipped') {
                    $skipped[] = [
                        'id' => $outcome['id'],
                        'label' => $outcome['label'],
                        'reason' => $outcome['reason'],
                    ];
                } else {
                    $failed[] = [
                        'id' => $outcome['id'],
                        'label' => $outcome['label'],
                        'reason' => $outcome['reason'],
                    ];
                }
            } catch (Throwable $e) {
                $failed[] = [
                    'id' => $id,
                    'label' => "#{$id}",
                    'reason' => $e->getMessage(),
                ];
            }
        }

        return [
            'action' => $action,
            'resource' => $resource,
            'summary' => [
                'requested' => count($uniqueIds),
                'succeeded' => count($succeeded),
                'skipped' => count($skipped),
                'failed' => count($failed),
            ],
            'results' => [
                'succeeded' => $succeeded,
                'skipped' => $skipped,
                'failed' => $failed,
            ],
        ];
    }

    private function handleRestaurant(Request $request, User $actor, string $action, int $id, ?string $reason): array
    {
        $restaurant = RestaurantProfile::query()->whereKey($id)->lockForUpdate()->first();
        if (! $restaurant) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => "Restaurant #{$id}", 'reason' => 'Record not found.'];
        }

        $label = $restaurant->name ?: "Restaurant #{$id}";
        $current = $restaurant->approval_status;

        $target = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'suspend' => 'suspended',
            'reactivate' => 'approved',
            default => null,
        };

        if ($target === null) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => "Unsupported action [{$action}]."];
        }

        if ($current === $target) {
            return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Already {$current}."];
        }

        $allowedFrom = match ($action) {
            'approve' => ['pending'],
            'reject' => ['pending'],
            'suspend' => ['approved'],
            'reactivate' => ['suspended', 'rejected'],
            default => [],
        };

        if (! in_array($current, $allowedFrom, true)) {
            return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Cannot {$action} from [{$current}] status."];
        }

        $old = $restaurant->only(['approval_status', 'approved_by', 'approved_at']);

        $restaurant->forceFill([
            'approval_status' => $target,
            'approved_by' => $actor->id,
            'approved_at' => $target === 'approved' ? now() : null,
        ])->save();

        $this->audit->record(
            $request,
            "restaurant.bulk.{$action}",
            'restaurants',
            $restaurant,
            $old,
            array_merge($restaurant->only(['approval_status', 'approved_by', 'approved_at']), ['reason' => $reason])
        );

        return ['outcome' => 'succeeded', 'id' => $id, 'label' => $label, 'status' => $target];
    }

    private function handleBranch(Request $request, User $actor, string $action, int $id, ?string $reason): array
    {
        $branch = RestaurantBranch::query()->whereKey($id)->lockForUpdate()->first();
        if (! $branch) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => "Branch #{$id}", 'reason' => 'Record not found.'];
        }

        $label = $branch->name ?: "Branch #{$id}";
        $current = $branch->approval_status;

        $target = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'suspend' => 'suspended',
            'restore' => 'approved',
            default => null,
        };

        if ($target === null) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => "Unsupported action [{$action}]."];
        }

        if ($current === $target) {
            return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Already {$current}."];
        }

        $allowedFrom = match ($action) {
            'approve' => ['pending'],
            'reject' => ['pending'],
            'suspend' => ['approved'],
            'restore' => ['suspended'],
            default => [],
        };

        if (! in_array($current, $allowedFrom, true)) {
            return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Cannot {$action} from [{$current}] status."];
        }

        $old = $branch->only(['approval_status', 'operating_status', 'approved_by', 'approved_at']);

        $updates = [
            'approval_status' => $target,
            'approved_by' => $actor->id,
            'approved_at' => $target === 'approved' ? now() : null,
        ];

        if ($action === 'suspend') {
            $updates['operating_status'] = 'offline';
        } elseif ($action === 'restore') {
            $updates['operating_status'] = 'online';
        }

        $branch->forceFill($updates)->save();

        $this->audit->record(
            $request,
            "branch.bulk.{$action}",
            'branches',
            $branch,
            $old,
            array_merge($branch->only(['approval_status', 'operating_status', 'approved_by', 'approved_at']), ['reason' => $reason])
        );

        return ['outcome' => 'succeeded', 'id' => $id, 'label' => $label, 'status' => $target];
    }

    private function handleDeliveryPartner(Request $request, User $actor, string $action, int $id, ?string $reason): array
    {
        $partner = DeliveryPartnerProfile::query()->with('user:id,name')->whereKey($id)->lockForUpdate()->first();
        if (! $partner) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => "Rider #{$id}", 'reason' => 'Record not found.'];
        }

        $label = $partner->user?->name ?: "Rider #{$id}";
        $current = $partner->verification_status;

        $target = match ($action) {
            'verify' => 'approved',
            'reject' => 'rejected',
            'suspend' => 'suspended',
            'reactivate' => 'approved',
            default => null,
        };

        if ($target === null) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => "Unsupported action [{$action}]."];
        }

        if ($current === $target) {
            return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Already {$current}."];
        }

        $allowedFrom = match ($action) {
            'verify' => ['pending'],
            'reject' => ['pending'],
            'suspend' => ['approved'],
            'reactivate' => ['suspended', 'rejected'],
            default => [],
        };

        if (! in_array($current, $allowedFrom, true)) {
            return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Cannot {$action} from [{$current}] status."];
        }

        $old = $partner->only(['verification_status', 'availability_status', 'verified_by', 'verified_at']);

        $updates = [
            'verification_status' => $target,
            'verified_by' => $actor->id,
            'verified_at' => $target === 'approved' ? now() : null,
        ];

        if ($action === 'suspend') {
            $updates['availability_status'] = 'offline';
        }

        $partner->forceFill($updates)->save();

        $this->audit->record(
            $request,
            "delivery_partner.bulk.{$action}",
            'delivery_partners',
            $partner,
            $old,
            array_merge($partner->only(['verification_status', 'availability_status', 'verified_by', 'verified_at']), ['reason' => $reason])
        );

        return ['outcome' => 'succeeded', 'id' => $id, 'label' => $label, 'status' => $target];
    }

    private function handleSubscription(Request $request, User $actor, string $action, int $id, ?string $reason): array
    {
        $subscription = RestaurantSubscription::query()
            ->with(['plan', 'invoice', 'restaurantProfile:id,name'])
            ->whereKey($id)
            ->lockForUpdate()
            ->first();

        if (! $subscription) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => "Subscription #{$id}", 'reason' => 'Record not found.'];
        }

        $label = $subscription->restaurantProfile?->name
            ? "{$subscription->restaurantProfile->name} (#{$id})"
            : "Subscription #{$id}";

        if (Gate::forUser($actor)->denies('update', $subscription)) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => 'Unauthorized for this subscription.'];
        }

        $current = $subscription->status;

        if ($action === 'suspend') {
            if ($current === 'suspended') {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => 'Already suspended.'];
            }
            if ($current !== 'active') {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Only active subscriptions can be suspended (current: {$current})."];
            }

            $old = $subscription->only(['status', 'suspension_reason']);
            $subscription->forceFill([
                'status' => 'suspended',
                'suspension_reason' => $reason,
            ])->save();

            $this->audit->record(
                $request,
                'subscription.bulk.suspend',
                'subscriptions',
                $subscription,
                $old,
                $subscription->only(['status', 'suspension_reason'])
            );

            return ['outcome' => 'succeeded', 'id' => $id, 'label' => $label, 'status' => 'suspended'];
        }

        if ($action === 'resume') {
            if ($current === 'active') {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => 'Already active.'];
            }
            if ($current !== 'suspended') {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Only suspended subscriptions can be resumed (current: {$current})."];
            }

            $plan = $subscription->plan;
            $invoice = $subscription->invoice;
            $isPaid = $invoice !== null && $invoice->status === SubscriptionInvoice::STATUS_PAID;
            $isFreeOrComp = (bool) $subscription->is_complimentary || (float) ($plan?->price ?? 0) <= 0;

            if (! $isFreeOrComp && ! $isPaid) {
                return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => 'Paid subscription invoice is not verified as paid.'];
            }

            if ($subscription->ends_at !== null && $subscription->ends_at->isPast()) {
                return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => 'Subscription end date has already passed.'];
            }

            $old = $subscription->only(['status', 'suspension_reason']);
            $subscription->forceFill([
                'status' => 'active',
                'suspension_reason' => null,
            ])->save();

            $this->audit->record(
                $request,
                'subscription.bulk.resume',
                'subscriptions',
                $subscription,
                $old,
                array_merge($subscription->only(['status', 'suspension_reason']), ['reason' => $reason])
            );

            return ['outcome' => 'succeeded', 'id' => $id, 'label' => $label, 'status' => 'active'];
        }

        return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => "Unsupported action [{$action}]."];
    }

    private function handleOrder(Request $request, User $actor, string $action, int $id, ?string $reason): array
    {
        if ($action !== 'cancel') {
            return ['outcome' => 'failed', 'id' => $id, 'label' => "Order #{$id}", 'reason' => "Unsupported action [{$action}]."];
        }

        $order = Order::query()->whereKey($id)->lockForUpdate()->first();
        if (! $order) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => "Order #{$id}", 'reason' => 'Record not found.'];
        }

        $label = $order->order_number ?: "Order #{$id}";

        if ($order->order_status === 'cancelled') {
            return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => 'Already cancelled.'];
        }

        if (! $this->orderStatusService->canTransition($order->order_status, 'cancelled')) {
            return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Cannot cancel order in [{$order->order_status}] status."];
        }

        if (in_array($order->payment_status, ['paid', 'partially_refunded'], true)) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => 'Paid orders require individual refund review before cancellation.'];
        }

        $old = $order->only(['order_status', 'cancellation_reason']);
        $updated = $this->orderStatusService->transition($order, 'cancelled', $actor, $reason);

        $this->audit->record(
            $request,
            'order.bulk.cancel',
            'orders',
            $updated,
            $old,
            $updated->only(['order_status', 'cancellation_reason'])
        );

        return ['outcome' => 'succeeded', 'id' => $id, 'label' => $label, 'status' => 'cancelled'];
    }

    private function handleAdvertisement(Request $request, User $actor, string $action, int $id, ?string $reason): array
    {
        $ad = Advertisement::query()->whereKey($id)->lockForUpdate()->first();
        if (! $ad) {
            return ['outcome' => 'failed', 'id' => $id, 'label' => "Ad #{$id}", 'reason' => 'Record not found.'];
        }

        $label = $ad->name ?: "Ad #{$id}";
        $old = $ad->only(['approval_status', 'publication_status', 'rejection_reason']);

        if ($action === 'approve') {
            if ($ad->approval_status === Advertisement::APPROVAL_APPROVED) {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => 'Already approved.'];
            }
            if (! in_array($ad->approval_status, [Advertisement::APPROVAL_SUBMITTED, Advertisement::APPROVAL_REVISION_REQUESTED], true)) {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Cannot approve from [{$ad->approval_status}] status."];
            }
            $updated = $this->advertisementService->review($ad, 'approve', $actor->id, $reason);
        } elseif ($action === 'reject') {
            if ($ad->approval_status === Advertisement::APPROVAL_REJECTED) {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => 'Already rejected.'];
            }
            if (! in_array($ad->approval_status, [Advertisement::APPROVAL_SUBMITTED, Advertisement::APPROVAL_REVISION_REQUESTED], true)) {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Cannot reject from [{$ad->approval_status}] status."];
            }
            $updated = $this->advertisementService->review($ad, 'reject', $actor->id, $reason);
        } elseif ($action === 'pause') {
            if ($ad->publication_status === Advertisement::PUB_PAUSED) {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => 'Already paused.'];
            }
            if ($ad->approval_status !== Advertisement::APPROVAL_APPROVED || $ad->publication_status !== Advertisement::PUB_ACTIVE) {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Only active approved ads can be paused (current: {$ad->publication_status})."];
            }
            $updated = $this->advertisementService->review($ad, 'pause', $actor->id, $reason);
        } elseif ($action === 'resume') {
            if ($ad->publication_status === Advertisement::PUB_ACTIVE) {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => 'Already active.'];
            }
            if ($ad->approval_status !== Advertisement::APPROVAL_APPROVED || $ad->publication_status !== Advertisement::PUB_PAUSED) {
                return ['outcome' => 'skipped', 'id' => $id, 'label' => $label, 'reason' => "Only paused approved ads can be resumed (current: {$ad->publication_status})."];
            }
            $updated = $this->advertisementService->review($ad, 'approve', $actor->id, $reason);
        } else {
            return ['outcome' => 'failed', 'id' => $id, 'label' => $label, 'reason' => "Unsupported action [{$action}]."];
        }

        $this->audit->record(
            $request,
            "advertisement.bulk.{$action}",
            'advertisements',
            $updated,
            $old,
            array_merge($updated->only(['approval_status', 'publication_status', 'rejection_reason']), ['reason' => $reason])
        );

        return [
            'outcome' => 'succeeded',
            'id' => $id,
            'label' => $label,
            'status' => $updated->publication_status,
        ];
    }
}
