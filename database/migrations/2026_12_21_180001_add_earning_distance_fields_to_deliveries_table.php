<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->decimal('distance_km', 8, 2)->nullable()->after('delivery_earning');
            $table->string('distance_source', 40)->nullable()->after('distance_km');
            $table->timestamp('earning_settled_at')->nullable()->after('distance_source');
        });
    }

    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropColumn(['distance_km', 'distance_source', 'earning_settled_at']);
        });
    }
};
