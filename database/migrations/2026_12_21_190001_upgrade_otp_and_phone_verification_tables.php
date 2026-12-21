<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('role_slug', 30);
            $table->string('name', 150);
            $table->string('email')->index();
            $table->string('phone', 20)->nullable()->index();
            $table->string('password_hash');
            $table->json('payload')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamp('expires_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('otp_codes', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('channel', 20)->default('email')->after('id');
            $table->string('purpose', 50)->default('login-email')->after('channel');
            $table->string('destination', 255)->nullable()->after('purpose');
            $table->foreignId('user_id')->nullable()->after('destination')->constrained('users')->nullOnDelete();
            $table->foreignId('pending_registration_id')->nullable()->after('user_id')->constrained('pending_registrations')->cascadeOnDelete();
            $table->unsignedTinyInteger('attempts')->default(0)->after('code');
            $table->unsignedTinyInteger('max_attempts')->default(5)->after('attempts');
            $table->timestamp('last_sent_at')->nullable()->after('expires_at');

            $table->index(['channel', 'purpose', 'destination'], 'otp_lookup_idx');
        });

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->timestamp('phone_verified_at')->nullable()->after('contact_phone');
        });

        Schema::create('verified_order_phones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('phone', 20);
            $table->timestamp('verified_at')->useCurrent();
            $table->timestamp('expires_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'phone'], 'verified_order_phones_user_phone_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verified_order_phones');

        Schema::table('customer_addresses', function (Blueprint $table) {
            $table->dropColumn('phone_verified_at');
        });

        Schema::table('otp_codes', function (Blueprint $table) {
            $table->dropIndex('otp_lookup_idx');
            $table->dropConstrainedForeignId('pending_registration_id');
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'channel',
                'purpose',
                'destination',
                'attempts',
                'max_attempts',
                'last_sent_at',
            ]);
        });

        Schema::dropIfExists('pending_registrations');
    }
};
