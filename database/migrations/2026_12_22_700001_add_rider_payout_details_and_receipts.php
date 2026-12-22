<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('delivery_partner_profiles', function (Blueprint $table) {
            $table->string('payout_method', 40)->nullable();
            $table->text('payout_details')->nullable();
        });
        Schema::table('settlements', function (Blueprint $table) {
            $table->string('receipt_path')->nullable();
            $table->string('receipt_original_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('settlements', fn (Blueprint $table) => $table->dropColumn(['receipt_path', 'receipt_original_name']));
        Schema::table('delivery_partner_profiles', fn (Blueprint $table) => $table->dropColumn(['payout_method', 'payout_details']));
    }
};
