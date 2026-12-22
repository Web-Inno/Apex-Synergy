<?php

namespace Database\Seeders;

use App\Models\SettlementSetting;
use Illuminate\Database\Seeder;

class SettlementSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [
                'recipient_type' => SettlementSetting::RECIPIENT_RESTAURANT,
                'frequency' => SettlementSetting::FREQ_DAILY,
                'minimum_amount' => 10000,
                'cutoff_time' => '23:59:59',
                'timezone' => 'Asia/Yangon',
                'is_enabled' => true,
                'requires_approval' => true,
                'allow_recipient_selection' => true,
                'allow_below_threshold_manual' => true,
            ],
            [
                'recipient_type' => SettlementSetting::RECIPIENT_RESTAURANT,
                'frequency' => SettlementSetting::FREQ_WEEKLY,
                'minimum_amount' => 25000,
                'cutoff_time' => '23:59:59',
                'timezone' => 'Asia/Yangon',
                'is_enabled' => true,
                'requires_approval' => true,
                'allow_recipient_selection' => true,
                'allow_below_threshold_manual' => true,
            ],
            [
                'recipient_type' => SettlementSetting::RECIPIENT_RESTAURANT,
                'frequency' => SettlementSetting::FREQ_MONTHLY,
                'minimum_amount' => 50000,
                'cutoff_time' => '23:59:59',
                'timezone' => 'Asia/Yangon',
                'is_enabled' => true,
                'requires_approval' => true,
                'allow_recipient_selection' => true,
                'allow_below_threshold_manual' => true,
            ],
            [
                'recipient_type' => SettlementSetting::RECIPIENT_BIKER,
                'frequency' => SettlementSetting::FREQ_WEEKLY,
                'minimum_amount' => 10000,
                'cutoff_time' => '23:59:59',
                'timezone' => 'Asia/Yangon',
                'is_enabled' => true,
                'requires_approval' => true,
                'allow_recipient_selection' => true,
                'allow_below_threshold_manual' => true,
            ],
            [
                'recipient_type' => SettlementSetting::RECIPIENT_BIKER,
                'frequency' => SettlementSetting::FREQ_MONTHLY,
                'minimum_amount' => 20000,
                'cutoff_time' => '23:59:59',
                'timezone' => 'Asia/Yangon',
                'is_enabled' => true,
                'requires_approval' => true,
                'allow_recipient_selection' => true,
                'allow_below_threshold_manual' => true,
            ],
        ];

        foreach ($defaults as $row) {
            SettlementSetting::firstOrCreate(
                [
                    'recipient_type' => $row['recipient_type'],
                    'frequency' => $row['frequency'],
                ],
                $row
            );
        }
    }
}
