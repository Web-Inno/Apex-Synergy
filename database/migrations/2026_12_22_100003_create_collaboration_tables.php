<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collaborations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 60)->unique();
            $table->string('title', 180);
            $table->string('collaboration_type', 50);
            $table->text('description')->nullable();
            $table->foreignId('promotional_campaign_id')->nullable()->constrained('promotional_campaigns')->nullOnDelete();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->decimal('commission_rate_override', 5, 2)->nullable();
            $table->decimal('fixed_fee', 12, 2)->default(0);
            $table->decimal('revenue_share_pct', 5, 2)->nullable();
            $table->decimal('shared_budget', 12, 2)->default(0);
            $table->string('currency', 10)->default('MMK');
            $table->string('status', 30)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['status', 'starts_at', 'ends_at'], 'collab_status_sched_idx');
        });

        Schema::create('collaboration_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collaboration_id')->constrained('collaborations')->cascadeOnDelete();
            $table->string('participant_type', 30); // platform | restaurant | business_partner
            $table->foreignId('restaurant_profile_id')->nullable()->constrained('restaurant_profiles')->cascadeOnDelete();
            $table->foreignId('business_partner_id')->nullable()->constrained('business_partners')->cascadeOnDelete();
            $table->string('role', 50)->default('partner');
            $table->string('invitation_status', 30)->default('invited');
            $table->timestamp('invited_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index(['collaboration_id', 'invitation_status'], 'collab_part_status_idx');
        });

        Schema::create('collaboration_proposals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_profile_id')->constrained('restaurant_profiles')->cascadeOnDelete();
            $table->foreignId('promotional_campaign_id')->nullable()->constrained('promotional_campaigns')->nullOnDelete();
            $table->string('title', 180);
            $table->string('collaboration_type', 50);
            $table->text('description');
            $table->text('business_objective')->nullable();
            $table->text('expected_benefits')->nullable();
            $table->json('proposed_participants')->nullable();
            $table->timestamp('proposed_starts_at')->nullable();
            $table->timestamp('proposed_ends_at')->nullable();
            $table->decimal('proposed_budget', 12, 2)->default(0);
            $table->decimal('proposed_discount_pct', 5, 2)->nullable();
            $table->decimal('proposed_contribution', 12, 2)->default(0);
            $table->string('supporting_document', 255)->nullable();
            $table->string('status', 30)->default('submitted');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('collaboration_id')->nullable()->constrained('collaborations')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('collaboration_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collaboration_id')->constrained('collaborations')->cascadeOnDelete();
            $table->string('agreement_reference', 60)->unique();
            $table->unsignedBigInteger('current_version_id')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('effective_from')->nullable();
            $table->timestamp('effective_to')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('collaboration_agreement_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('collaboration_agreement_id');
            $table->foreign('collaboration_agreement_id', 'cav_agreement_fk')
                ->references('id')
                ->on('collaboration_agreements')
                ->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->text('terms_text');
            $table->decimal('commission_rate_override', 5, 2)->nullable();
            $table->json('discount_arrangement')->nullable();
            $table->json('revenue_share_arrangement')->nullable();
            $table->json('financial_responsibilities')->nullable();
            $table->string('supporting_document', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['collaboration_agreement_id', 'version_number'], 'cav_agree_ver_uniq');
        });

        Schema::create('collaboration_acceptances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('collaboration_agreement_id');
            $table->unsignedBigInteger('collaboration_agreement_version_id');
            $table->unsignedBigInteger('collaboration_participant_id');
            $table->foreign('collaboration_agreement_id', 'ca_agreement_fk')
                ->references('id')
                ->on('collaboration_agreements')
                ->cascadeOnDelete();
            $table->foreign('collaboration_agreement_version_id', 'ca_version_fk')
                ->references('id')
                ->on('collaboration_agreement_versions')
                ->cascadeOnDelete();
            $table->foreign('collaboration_participant_id', 'ca_participant_fk')
                ->references('id')
                ->on('collaboration_participants')
                ->cascadeOnDelete();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('notes')->nullable();

            $table->unique(
                ['collaboration_agreement_version_id', 'collaboration_participant_id'],
                'ca_ver_part_uniq'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('collaboration_acceptances');
        Schema::dropIfExists('collaboration_agreement_versions');
        Schema::dropIfExists('collaboration_agreements');
        Schema::dropIfExists('collaboration_proposals');
        Schema::dropIfExists('collaboration_participants');
        Schema::dropIfExists('collaborations');
    }
};
