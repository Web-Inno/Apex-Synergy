<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('pricing_service_zone_id')->nullable()->after('applied_pricing_rule_id')->constrained('service_zones')->nullOnDelete();
            $table->string('pricing_service_zone_name_snapshot', 150)->nullable()->after('pricing_service_zone_id');
            $table->json('pricing_rule_snapshot')->nullable()->after('pricing_service_zone_name_snapshot');
        });
    }
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pricing_service_zone_id');
            $table->dropColumn(['pricing_service_zone_name_snapshot', 'pricing_rule_snapshot']);
        });
    }
};
