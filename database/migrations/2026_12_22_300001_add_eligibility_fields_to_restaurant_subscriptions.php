<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->boolean('is_complimentary')->default(false)->after('status');
            $table->text('suspension_reason')->nullable()->after('ends_at');
            $table->json('notified_milestones')->nullable()->after('suspension_reason');
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_subscriptions', function (Blueprint $table) {
            $table->dropColumn(['is_complimentary', 'suspension_reason', 'notified_milestones']);
        });
    }
};
