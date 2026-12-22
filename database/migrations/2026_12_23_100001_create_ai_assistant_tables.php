<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_token_hash', 64)->nullable()->index();
            $table->string('locale', 16)->default('en');
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'last_activity_at']);
        });

        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('role', 20); // user | assistant
            $table->text('content');
            $table->json('structured_payload')->nullable();
            $table->json('tool_calls')->nullable();
            $table->timestamps();

            $table->index(['ai_conversation_id', 'id']);
        });

        Schema::create('ai_pending_actions', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->string('action_type', 50); // add_to_cart | create_support_ticket
            $table->json('payload');
            $table->string('summary', 500);
            $table->timestamp('expires_at')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'action_type', 'expires_at']);
        });

        Schema::create('ai_security_events', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('ai_conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('severity', 16)->index(); // info | low | medium | high | critical
            $table->string('category', 64)->index();
            $table->string('action_taken', 120);
            $table->string('redacted_summary', 500);
            $table->json('metadata')->nullable();
            $table->string('review_status', 24)->default('new')->index(); // new | investigating | resolved | dismissed
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->timestamps();

            $table->index(['severity', 'review_status', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->string('request_reference', 40)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_type', 20)->default('guest'); // guest | customer
            $table->string('provider', 32)->default('groq');
            $table->string('model', 100)->nullable();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->json('tool_names')->nullable();
            $table->string('status', 32)->index(); // success | refused | rate_limited | provider_error | timeout | disabled
            $table->string('error_code', 64)->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_security_events');
        Schema::dropIfExists('ai_pending_actions');
        Schema::dropIfExists('ai_messages');
        Schema::dropIfExists('ai_conversations');
    }
};
