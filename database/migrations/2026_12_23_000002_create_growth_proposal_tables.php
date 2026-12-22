<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('growth_proposals', function (Blueprint $table): void {
            $table->id();
            $table->string('reference_number', 40)->unique();
            $table->foreignId('restaurant_id')->nullable()->constrained('restaurant_profiles')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('business_name', 150);
            $table->string('contact_name', 150);
            $table->string('email', 150);
            $table->string('phone', 40);
            $table->string('website', 255)->nullable();
            $table->string('proposal_type', 40)->index();
            $table->string('title', 200);
            $table->text('summary')->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 40)->default('submitted')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('agreement_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('agreement_confirmed_at')->nullable();
            $table->string('agreement_reference', 120)->nullable();
            $table->text('agreement_summary')->nullable();
            $table->string('agreed_duration', 150)->nullable();
            $table->string('agreement_document_path', 255)->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();

            $table->index(['restaurant_id', 'status']);
        });

        Schema::create('growth_proposal_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->constrained('growth_proposals')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('original_filename', 255);
            $table->string('private_file_path', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->text('revision_remarks')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['proposal_id', 'version_number']);
        });

        Schema::create('growth_proposal_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->constrained('growth_proposals')->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->text('internal_note')->nullable();
            $table->text('applicant_feedback')->nullable();
            $table->timestamps();

            $table->index(['proposal_id', 'created_at']);
        });

        Schema::create('growth_proposal_tracking_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->constrained('growth_proposals')->restrictOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at')->useCurrent();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['proposal_id', 'expires_at']);
        });

        Schema::create('growth_public_displays', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('proposal_id')->constrained('growth_proposals')->restrictOnDelete();
            $table->string('display_type', 40)->index();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('business_name', 150);
            $table->string('image_path', 255);
            $table->string('destination_url', 500)->nullable();
            $table->string('placement', 64)->index();
            $table->unsignedInteger('priority')->default(0);
            $table->timestamp('starts_at')->useCurrent();
            $table->timestamp('ends_at')->useCurrent();
            $table->boolean('is_enabled')->default(true);
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['placement', 'is_enabled', 'starts_at', 'ends_at'], 'growth_displays_schedule_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('growth_public_displays');
        Schema::dropIfExists('growth_proposal_tracking_tokens');
        Schema::dropIfExists('growth_proposal_reviews');
        Schema::dropIfExists('growth_proposal_documents');
        Schema::dropIfExists('growth_proposals');
    }
};
