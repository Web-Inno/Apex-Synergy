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
        // The base users table already defines these columns on fresh installs,
        // so only add whichever ones are missing on older databases.
        $missing = array_values(array_filter(
            ['phone', 'phone_verified_at', 'status', 'last_login_at'],
            fn (string $column) => ! Schema::hasColumn('users', $column)
        ));

        if ($missing !== []) {
            Schema::table('users', function (Blueprint $table) use ($missing) {
                if (in_array('phone', $missing, true)) {
                    $table->string('phone', 20)->nullable()->unique()->after('email');
                }
                if (in_array('phone_verified_at', $missing, true)) {
                    $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
                }
                if (in_array('status', $missing, true)) {
                    $table->string('status', 20)->default('active')->index()->after('avatar');
                }
                if (in_array('last_login_at', $missing, true)) {
                    $table->timestamp('last_login_at')->nullable()->after('status');
                }
            });
        }

        // One OAuth identity must map to exactly one account. Without this,
        // a race between two concurrent callbacks can create duplicates.
        // MySQL allows multiple NULLs here, so password-only users are fine.
        if (! Schema::hasIndex('users', ['provider', 'provider_id'], 'unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique(['provider', 'provider_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('users', ['provider', 'provider_id'], 'unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['provider', 'provider_id']);
            });
        }

        $existing = array_values(array_filter(
            ['phone', 'phone_verified_at', 'status', 'last_login_at'],
            fn (string $column) => Schema::hasColumn('users', $column)
        ));

        if ($existing !== []) {
            Schema::table('users', function (Blueprint $table) use ($existing) {
                $table->dropColumn($existing);
            });
        }
    }
};
