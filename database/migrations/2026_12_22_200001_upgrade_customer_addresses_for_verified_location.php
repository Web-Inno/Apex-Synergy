<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->string('state_region', 100)->nullable()->after('township');
            $table->string('postal_code', 20)->nullable()->after('state_region');
            $table->string('landmark', 200)->nullable()->after('postal_code');
            $table->string('building_name', 150)->nullable()->after('landmark');
            $table->string('floor', 50)->nullable()->after('building_name');
            $table->string('apartment', 50)->nullable()->after('floor');
            $table->decimal('location_accuracy', 8, 2)->nullable()->after('longitude');
            $table->string('location_source', 30)->default('manual_pin')->after('location_accuracy');
            $table->timestamp('verified_at')->nullable()->after('is_default');
        });
    }

    public function down(): void
    {
        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropColumn([
                'state_region',
                'postal_code',
                'landmark',
                'building_name',
                'floor',
                'apartment',
                'location_accuracy',
                'location_source',
                'verified_at',
            ]);
        });
    }
};
