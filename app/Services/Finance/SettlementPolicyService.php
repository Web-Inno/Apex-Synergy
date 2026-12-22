<?php

namespace App\Services\Finance;

use App\Models\SettlementPreference;
use App\Models\SettlementSetting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\SettlementSettingSeeder;
use InvalidArgumentException;

class SettlementPolicyService
{
    public function ensureDefaultsExist(): void
    {
        if (SettlementSetting::query()->count() === 0) {
            (new SettlementSettingSeeder)->run();
        }
    }

    public function getSetting(string $recipientType, string $frequency): SettlementSetting
    {
        $this->ensureDefaultsExist();

        if (! in_array($frequency, SettlementSetting::allowedFrequenciesFor($recipientType), true)) {
            throw new InvalidArgumentException("Frequency [{$frequency}] is not permitted for {$recipientType}.");
        }

        return SettlementSetting::query()
            ->where('recipient_type', $recipientType)
            ->where('frequency', $frequency)
            ->firstOrFail();
    }

    public function getOrCreatePreference(string $recipientType, int $recipientId): SettlementPreference
    {
        $this->ensureDefaultsExist();

        $pref = SettlementPreference::query()
            ->where('recipient_type', $recipientType)
            ->where('recipient_id', $recipientId)
            ->first();

        if ($pref !== null) {
            return $pref;
        }

        $defaultFreq = $recipientType === SettlementSetting::RECIPIENT_RESTAURANT
            ? SettlementSetting::FREQ_WEEKLY
            : SettlementSetting::FREQ_MONTHLY;

        return SettlementPreference::create([
            'recipient_type' => $recipientType,
            'recipient_id' => $recipientId,
            'frequency' => $defaultFreq,
            'status' => 'active',
        ]);
    }

    public function updatePreference(
        string $recipientType,
        int $recipientId,
        string $newFrequency,
        User $actor
    ): SettlementPreference {
        if (! in_array($newFrequency, SettlementSetting::allowedFrequenciesFor($recipientType), true)) {
            throw new InvalidArgumentException(
                $recipientType === SettlementSetting::RECIPIENT_BIKER && $newFrequency === SettlementSetting::FREQ_DAILY
                    ? 'Delivery partners cannot select daily settlements. Allowed frequencies: weekly or monthly.'
                    : "Frequency [{$newFrequency}] is not allowed for {$recipientType}."
            );
        }

        $setting = $this->getSetting($recipientType, $newFrequency);
        if (! $setting->is_enabled) {
            throw new InvalidArgumentException("The [{$newFrequency}] settlement frequency is currently disabled by administrator.");
        }

        if (! $setting->allow_recipient_selection && ! $actor->hasRole('admin')) {
            throw new InvalidArgumentException("Recipients cannot change to [{$newFrequency}] frequency.");
        }

        $pref = $this->getOrCreatePreference($recipientType, $recipientId);
        $nextBoundary = $this->nextCycleWindow($pref->effectiveFrequencyAt(), $setting->timezone, $setting->cutoff_time)['start'];

        $pref->forceFill([
            'pending_frequency' => $newFrequency,
            'effective_from' => $nextBoundary,
            'updated_by' => $actor->id,
        ])->save();

        return $pref->refresh();
    }

    /**
     * Resolve the completed cycle window for generation (previous completed day/week/month).
     *
     * @return array{cycle_key: string, start: CarbonImmutable, end: CarbonImmutable}
     */
    public function previousCompletedCycleWindow(string $frequency, string $timezone = 'Asia/Yangon'): array
    {
        $now = CarbonImmutable::now($timezone);

        return match ($frequency) {
            SettlementSetting::FREQ_DAILY => [
                'cycle_key' => $now->subDay()->format('Y-m-d'),
                'start' => $now->subDay()->startOfDay()->utc(),
                'end' => $now->subDay()->endOfDay()->utc(),
            ],
            SettlementSetting::FREQ_WEEKLY => [
                'cycle_key' => $now->subWeek()->startOfWeek()->format('o-\WW'),
                'start' => $now->subWeek()->startOfWeek()->utc(),
                'end' => $now->subWeek()->endOfWeek()->utc(),
            ],
            SettlementSetting::FREQ_MONTHLY => [
                'cycle_key' => $now->subMonthNoOverflow()->format('Y-m'),
                'start' => $now->subMonthNoOverflow()->startOfMonth()->utc(),
                'end' => $now->subMonthNoOverflow()->endOfMonth()->utc(),
            ],
            default => throw new InvalidArgumentException("Unsupported frequency [{$frequency}]."),
        };
    }

    /**
     * Resolve the next upcoming cycle boundary.
     *
     * @return array{cycle_key: string, start: CarbonImmutable, end: CarbonImmutable}
     */
    public function nextCycleWindow(string $frequency, string $timezone = 'Asia/Yangon', string $cutoffTime = '23:59:59'): array
    {
        $now = CarbonImmutable::now($timezone);

        return match ($frequency) {
            SettlementSetting::FREQ_DAILY => [
                'cycle_key' => $now->addDay()->format('Y-m-d'),
                'start' => $now->addDay()->startOfDay()->utc(),
                'end' => $now->addDay()->endOfDay()->utc(),
            ],
            SettlementSetting::FREQ_WEEKLY => [
                'cycle_key' => $now->addWeek()->startOfWeek()->format('o-\WW'),
                'start' => $now->addWeek()->startOfWeek()->utc(),
                'end' => $now->addWeek()->endOfWeek()->utc(),
            ],
            SettlementSetting::FREQ_MONTHLY => [
                'cycle_key' => $now->addMonthNoOverflow()->format('Y-m'),
                'start' => $now->addMonthNoOverflow()->startOfMonth()->utc(),
                'end' => $now->addMonthNoOverflow()->endOfMonth()->utc(),
            ],
            default => throw new InvalidArgumentException("Unsupported frequency [{$frequency}]."),
        };
    }
}
