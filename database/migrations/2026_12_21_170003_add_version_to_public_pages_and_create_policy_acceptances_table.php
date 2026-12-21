<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_pages', function (Blueprint $table) {
            $table->string('version', 30)->default('1.0.0')->after('slug');
        });

        Schema::create('merchant_policy_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_profile_id')->constrained('restaurant_profiles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('public_page_id')->constrained('public_pages')->cascadeOnDelete();
            $table->string('policy_version', 30);
            $table->timestamp('accepted_at');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->unique(
                ['restaurant_profile_id', 'public_page_id', 'policy_version'],
                'merchant_policy_unique_idx'
            );
            $table->index(['restaurant_profile_id', 'policy_version'], 'merchant_policy_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_policy_acceptances');

        Schema::table('public_pages', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
