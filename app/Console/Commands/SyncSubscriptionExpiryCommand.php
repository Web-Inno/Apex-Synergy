<?php

namespace App\Console\Commands;

use App\Models\Advertisement;
use App\Models\AuditLog;
use App\Models\RestaurantSubscription;
use App\Notifications\GrowthActivityNotification;
use App\Notifications\SubscriptionExpiryNotification;
use App\Services\RestaurantMarketplaceEligibilityService;
use App\Services\Subscription\SubscriptionBenefitService;
use Illuminate\Console\Command;

class SyncSubscriptionExpiryCommand extends Command
{
    protected $signature = 'subscriptions:sync-expiry';

    protected $description = 'Expire overdue restaurant subscriptions, pause dependent ads, and send deduplicated expiry reminders.';

    public function handle(
        RestaurantMarketplaceEligibilityService $eligibility,
        SubscriptionBenefitService $benefits
    ): int {
        $now = now();

        // 1. Expire overdue active subscriptions
        $overdue = RestaurantSubscription::query()
            ->with(['restaurantProfile.user', 'plan'])
            ->where('status', 'active')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $now)
            ->get();

        foreach ($overdue as $subscription) {
            $subscription->forceFill(['status' => 'expired'])->save();
            $eligibility->invalidateCache($subscription->restaurant_profile_id);

            if ($subscription->restaurantProfile !== null) {
                $successor = $eligibility->activeValidSubscription($subscription->restaurantProfile);

                $benefits->handleSubscriptionDowngrade($subscription->restaurantProfile);

                if ($successor !== null) {
                    continue;
                }

                $pausedCount = Advertisement::query()
                    ->where('restaurant_profile_id', $subscription->restaurant_profile_id)
                    ->where('is_house_ad', false)
                    ->where('publication_status', Advertisement::PUB_ACTIVE)
                    ->update(['publication_status' => Advertisement::PUB_PAUSED]);

                if ($pausedCount > 0 && $subscription->restaurantProfile->user !== null) {
                    AuditLog::create([
                        'user_id' => null,
                        'action' => 'advertisement.paused_on_subscription_expiry',
                        'module' => 'advertisements',
                        'auditable_type' => RestaurantSubscription::class,
                        'auditable_id' => $subscription->id,
                        'new_values' => ['paused_count' => $pausedCount, 'restaurant_profile_id' => $subscription->restaurant_profile_id],
                        'created_at' => $now,
                    ]);

                    $subscription->restaurantProfile->user->notify(new GrowthActivityNotification(
                        'advertisements',
                        'Paid Advertisements Paused',
                        "We paused {$pausedCount} active paid advertisement(s) because your subscription expired. Your campaign records and billing history are preserved."
                    ));
                }

                $this->notifyOnce(
                    $subscription,
                    'expired',
                    'Subscription Expired',
                    'Your restaurant subscription has expired. Renew your plan to restore marketplace visibility and new orders.'
                );
            }
        }

        // 2. Upcoming expiry reminders (7d, 3d, 1d, 0d)
        $upcoming = RestaurantSubscription::query()
            ->with(['restaurantProfile.user', 'plan'])
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->whereNotNull('ends_at')
            ->where('ends_at', '>', $now)
            ->where('ends_at', '<=', $now->copy()->addDays(7))
            ->get();

        foreach ($upcoming as $subscription) {
            if ($eligibility->hasActiveOrScheduledCoverageAfter($subscription)) {
                continue;
            }

            $daysLeft = (int) $now->startOfDay()->diffInDays($subscription->ends_at->startOfDay(), false);

            $milestone = match (true) {
                $daysLeft <= 0 => 'expiry_day',
                $daysLeft === 1 => '1_day',
                $daysLeft <= 3 => '3_days',
                $daysLeft <= 7 => '7_days',
                default => null,
            };

            if ($milestone === null) {
                continue;
            }

            $title = $daysLeft <= 0
                ? 'Subscription Expires Today'
                : "Subscription Expiring in {$daysLeft} Day(s)";
            $message = $daysLeft <= 0
                ? 'Your subscription expires today. Renew now to avoid marketplace interruption.'
                : "Your subscription will expire in {$daysLeft} day(s). Renew early to maintain uninterrupted marketplace visibility.";

            $this->notifyOnce($subscription, $milestone, $title, $message);
        }

        $this->info('Subscription expiry sync complete.');

        return self::SUCCESS;
    }

    private function notifyOnce(
        RestaurantSubscription $subscription,
        string $milestone,
        string $title,
        string $message
    ): void {
        $notified = $subscription->notified_milestones ?? [];
        if (in_array($milestone, $notified, true)) {
            return;
        }

        $owner = $subscription->restaurantProfile?->user;
        if ($owner === null) {
            return;
        }

        $owner->notify(new SubscriptionExpiryNotification($subscription, $milestone, $title, $message));

        $notified[] = $milestone;
        $subscription->forceFill(['notified_milestones' => array_values(array_unique($notified))])->save();
    }
}
