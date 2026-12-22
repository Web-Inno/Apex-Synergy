<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            ['code' => 'kbzpay', 'name' => 'KBZPay', 'type' => 'mobile_wallet', 'requires_phone' => true, 'requires_account_number' => false, 'sort_order' => 1],
            ['code' => 'wavepay', 'name' => 'WavePay', 'type' => 'mobile_wallet', 'requires_phone' => true, 'requires_account_number' => false, 'sort_order' => 2],
            ['code' => 'ayapay', 'name' => 'AYA Pay', 'type' => 'mobile_wallet', 'requires_phone' => true, 'requires_account_number' => false, 'sort_order' => 3],
            ['code' => 'cbpay', 'name' => 'CB Pay', 'type' => 'mobile_wallet', 'requires_phone' => true, 'requires_account_number' => false, 'sort_order' => 4],
            ['code' => 'bank_transfer', 'name' => 'Bank Transfer', 'type' => 'bank', 'requires_phone' => false, 'requires_account_number' => true, 'sort_order' => 5],
        ];

        foreach ($methods as $method) {
            PaymentMethod::updateOrCreate(
                ['code' => $method['code']],
                array_merge($method, ['is_active' => true])
            );
        }
    }
}
