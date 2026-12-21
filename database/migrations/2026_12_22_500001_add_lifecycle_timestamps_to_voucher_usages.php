<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_usages', function (Blueprint $table) {
            $table->timestamp('reserved_at')->nullable()->after('sponsor_funded_amount');
            $table->timestamp('redeemed_at')->nullable()->after('reserved_at');
            $table->timestamp('released_at')->nullable()->after('redeemed_at');
            $table->string('release_reason', 255)->nullable()->after('released_at');

            $table->index(['voucher_id', 'status'], 'vu_voucher_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('voucher_usages', function (Blueprint $table) {
            $table->dropIndex('vu_voucher_status_idx');
            $table->dropColumn(['reserved_at', 'redeemed_at', 'released_at', 'release_reason']);
        });
    }
};
