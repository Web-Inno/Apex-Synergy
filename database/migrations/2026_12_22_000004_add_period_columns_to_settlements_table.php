<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settlements', function (Blueprint $table) {
            $table->timestamp('period_start')->nullable()->after('reference');
            $table->timestamp('period_end')->nullable()->after('period_start');
            $table->text('notes')->nullable()->after('processed_at');
        });
    }

    public function down(): void
    {
        Schema::table('settlements', function (Blueprint $table) {
            $table->dropColumn(['period_start', 'period_end', 'notes']);
        });
    }
};
