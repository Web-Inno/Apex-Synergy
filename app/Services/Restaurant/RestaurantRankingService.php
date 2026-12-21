<?php

namespace App\Services\Restaurant;

use App\Models\RestaurantProfile;
use App\Services\Subscription\SubscriptionBenefitService;
use Illuminate\Support\Collection;

class RestaurantRankingService
{
    public function __construct(
        private readonly SubscriptionBenefitService $benefits
    ) {}

    /**
     * Rank eligible branch results using configurable normalized weights.
     *
     * @param  Collection<int, array<string, mixed>>  $branches
     * @return Collection<int, array<string, mixed>>
     */
    public function rank(Collection $branches, string $sortBy = 'recommended'): Collection
    {
        if ($branches->isEmpty()) {
            return $branches;
        }

        $weights = config('location.ranking_weights', [
            'distance' => 0.30,
            'rating' => 0.20,
            'eta' => 0.15,
            'reliability' => 0.15,
            'subscription' => 0.10,
            'promotions' => 0.05,
            'popularity' => 0.05,
        ]);

        $maxDistance = max(1.0, (float) $branches->max('distance_km'));
        $maxEta = max(1.0, (float) $branches->max('estimated_minutes'));

        $scored = $branches->map(function (array $row) use ($weights, $maxDistance, $maxEta): array {
            $distanceScore = 1.0 - min(1.0, ((float) ($row['distance_km'] ?? 0)) / $maxDistance);
            $ratingScore = min(1.0, max(0.0, ((float) ($row['average_rating'] ?? 4.0)) / 5.0));
            $etaScore = 1.0 - min(1.0, ((float) ($row['estimated_minutes'] ?? 30)) / $maxEta);
            $reliabilityScore = min(1.0, max(0.0, (float) ($row['reliability_score'] ?? 0.9)));

            $restaurant = isset($row['_restaurant_model']) && $row['_restaurant_model'] instanceof RestaurantProfile
                ? $row['_restaurant_model']
                : null;
            $subBoost = $restaurant !== null ? $this->benefits->getRankingBoost($restaurant) : 0.0;

            $promoScore = ! empty($row['has_active_promotions']) ? 1.0 : 0.0;
            $popularityScore = min(1.0, ((float) ($row['completed_orders_count'] ?? 0)) / 100.0);

            $score = ($distanceScore * ($weights['distance'] ?? 0.30))
                + ($ratingScore * ($weights['rating'] ?? 0.20))
                + ($etaScore * ($weights['eta'] ?? 0.15))
                + ($reliabilityScore * ($weights['reliability'] ?? 0.15))
                + ($subBoost * ($weights['subscription'] ?? 0.10))
                + ($promoScore * ($weights['promotions'] ?? 0.05))
                + ($popularityScore * ($weights['popularity'] ?? 0.05));

            unset($row['_restaurant_model']);
            $row['ranking_score'] = round($score * 100, 2);

            return $row;
        });

        return match ($sortBy) {
            'distance' => $scored->sortBy('distance_km')->values(),
            'fastest' => $scored->sortBy('estimated_minutes')->values(),
            'rating' => $scored->sortByDesc('average_rating')->values(),
            'lowest_fee' => $scored->sortBy('delivery_fee')->values(),
            default => $scored->sortByDesc('ranking_score')->values(),
        };
    }
}
