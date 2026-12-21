<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('moderation_status', 30)->default('pending')->after('is_featured');
            $table->text('moderation_reason')->nullable()->after('moderation_status');
            $table->foreignId('reviewed_by')->nullable()->after('moderation_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');

            $table->index(['restaurant_profile_id', 'moderation_status'], 'menu_item_profile_mod_idx');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropIndex('menu_item_profile_mod_idx');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['moderation_status', 'moderation_reason', 'reviewed_at']);
        });
    }
};
