<?php

use App\Models\Delivery;
use App\Models\DeliveryPartnerProfile;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RestaurantBranch;
use App\Models\RestaurantProfile;
use App\Models\User;

test('delivery and payment batch 3 tables and relationships work', function () {
    $admin = User::factory()->create();
    $customer = User::factory()->create();
    $owner = User::factory()->create();
    $bikerUser = User::factory()->create();

    $restaurant = RestaurantProfile::create([
        'user_id' => $owner->id,
        'name' => 'Harbor Grill',
        'slug' => 'harbor-grill',
        'phone' => '09500111222',
        'approval_status' => 'approved',
    ]);

    $branch = RestaurantBranch::create([
        'restaurant_profile_id' => $restaurant->id,
        'name' => 'Main Branch',
        'slug' => 'harbor-grill-main',
        'phone' => '09500111223',
        'address' => 'Main Rd',
        'latitude' => 16.80,
        'longitude' => 96.15,
        'approval_status' => 'approved',
        'operating_status' => 'online',
    ]);

    $partner = DeliveryPartnerProfile::create([
        'user_id' => $bikerUser->id,
        'vehicle_type' => 'motorcycle',
        'verification_status' => 'approved',
        'availability_status' => 'available',
    ]);

    $order = Order::create([
        'order_number' => 'ORD-20261221-000100',
        'customer_id' => $customer->id,
        'restaurant_branch_id' => $branch->id,
        'subtotal' => 10000,
        'delivery_fee' => 2000,
        'total_amount' => 12000,
        'commission_rate' => 15,
        'commission_amount' => 1500,
        'recipient_name' => 'Customer',
        'recipient_phone' => '09999000111',
        'delivery_address' => 'Yangon',
    ]);

    $delivery = Delivery::create([
        'order_id' => $order->id,
        'tracking_token' => 'TRK-TESTBATCH30001',
        'delivery_partner_id' => $partner->id,
        'assigned_by' => $admin->id,
        'status' => 'assigned',
        'delivery_earning' => 2000,
        'cash_collected' => 12000,
    ]);

    $payment = Payment::create([
        'order_id' => $order->id,
        'payment_method' => 'cash_on_delivery',
        'amount' => 12000,
        'status' => 'pending',
        'verified_by' => $admin->id,
    ]);

    expect($order->delivery->id)->toBe($delivery->id)
        ->and($delivery->deliveryPartner->id)->toBe($partner->id)
        ->and($delivery->assigner->id)->toBe($admin->id)
        ->and($partner->deliveries)->toHaveCount(1)
        ->and($order->payments)->toHaveCount(1)
        ->and($order->payments->first()->id)->toBe($payment->id)
        ->and($payment->verifier->id)->toBe($admin->id)
        ->and((float) $delivery->delivery_earning)->toBe(2000.0)
        ->and((float) $payment->amount)->toBe(12000.0);
});
