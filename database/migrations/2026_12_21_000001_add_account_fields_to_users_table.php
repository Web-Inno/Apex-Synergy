<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('email');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->string('status', 20)->default('active')->index()->after('avatar');
            $table->timestamp('last_login_at')->nullable()->after('status');
        });

        // One OAuth identity must map to exactly one account. Without this,
        // a race between two concurrent callbacks can create duplicates.
        // MySQL allows multiple NULLs here, so password-only users are fine.
        Schema::table('users', function (Blueprint $table) {
            $table->unique(['provider', 'provider_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['provider', 'provider_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'phone_verified_at', 'status', 'last_login_at']);
        });
    }
};
