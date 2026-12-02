<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('reimbursement_claim_number_sequences')) {
            Schema::create('reimbursement_claim_number_sequences', function (Blueprint $table): void {
                $table->id();
                $table->char('period', 6);
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamps();
                $table->unique('period');
            });
        }

        if (! Schema::hasTable('reimbursement_claims')) {
            Schema::create('reimbursement_claims', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->string('number')->unique();
                $table->foreignId('claimant_user_id')->constrained('users')->restrictOnDelete();
                $table->string('status', 30)->default('submitted')->index();
                $table->timestamps();
                $table->index(['claimant_user_id', 'status', 'created_at'], 'reimbursement_claims_owner_status_created_idx');
            });
        }

        if (! Schema::hasTable('reimbursement_claim_submissions')) {
            Schema::create('reimbursement_claim_submissions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reimbursement_claim_id')->constrained()->restrictOnDelete();
                $table->unsignedSmallInteger('revision_number');
                $table->string('status', 30)->default('submitted');
                $table->uuid('submission_key')->unique();
                $table->text('notes')->nullable();
                $table->text('review_reason')->nullable();
                $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
                $table->dateTime('submitted_at');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
                $table->dateTime('reviewed_at')->nullable();
                $table->timestamps();
                $table->unique(['reimbursement_claim_id', 'revision_number'], 'reimbursement_submissions_claim_revision_unique');
                $table->index(['status', 'submitted_at'], 'reimbursement_submissions_status_submitted_idx');
            });
        }

        if (! Schema::hasTable('reimbursement_claim_items')) {
            Schema::create('reimbursement_claim_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('reimbursement_claim_submission_id');
                $table->dateTime('occurred_at');
                $table->text('description');
                $table->foreignId('category_id')->constrained()->restrictOnDelete();
                $table->foreignId('subcategory_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('activity_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('vendor_id')->nullable()->constrained()->restrictOnDelete();
                $table->decimal('amount', 19, 2);
                $table->timestamps();
                $table->index(['category_id', 'subcategory_id'], 'reimbursement_items_category_subcategory_idx');
                $table->index(['activity_id', 'occurred_at'], 'reimbursement_items_activity_date_idx');
                $table->foreign('reimbursement_claim_submission_id', 'rc_items_submission_fk')
                    ->references('id')->on('reimbursement_claim_submissions')->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('reimbursement_claim_attachments')) {
            Schema::create('reimbursement_claim_attachments', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->foreignId('reimbursement_claim_item_id');
                $table->string('original_name');
                $table->string('disk', 40);
                $table->string('path');
                $table->string('mime_type', 120);
                $table->unsignedBigInteger('size_bytes');
                $table->char('checksum', 64)->nullable();
                $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->index(['reimbursement_claim_item_id', 'created_at'], 'reimbursement_attachments_item_created_idx');
                $table->foreign('reimbursement_claim_item_id', 'rc_attachments_item_fk')
                    ->references('id')->on('reimbursement_claim_items')->restrictOnDelete();
            });
        }

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE reimbursement_claims ADD CONSTRAINT reimbursement_claims_status_valid CHECK (status IN ('submitted', 'revision_requested', 'approved', 'partially_paid', 'paid', 'rejected'))");
            DB::statement("ALTER TABLE reimbursement_claim_submissions ADD CONSTRAINT reimbursement_submissions_status_valid CHECK (status IN ('submitted', 'revision_requested', 'approved', 'rejected'))");
            DB::statement('ALTER TABLE reimbursement_claim_items ADD CONSTRAINT reimbursement_claim_items_amount_positive CHECK (amount > 0)');
            DB::statement('ALTER TABLE reimbursement_claim_attachments ADD CONSTRAINT reimbursement_claim_attachments_size_positive CHECK (size_bytes > 0)');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE reimbursement_claim_attachments DROP CONSTRAINT reimbursement_claim_attachments_size_positive');
            DB::statement('ALTER TABLE reimbursement_claim_items DROP CONSTRAINT reimbursement_claim_items_amount_positive');
            DB::statement('ALTER TABLE reimbursement_claim_submissions DROP CONSTRAINT reimbursement_submissions_status_valid');
            DB::statement('ALTER TABLE reimbursement_claims DROP CONSTRAINT reimbursement_claims_status_valid');
        }

        Schema::dropIfExists('reimbursement_claim_attachments');
        Schema::dropIfExists('reimbursement_claim_items');
        Schema::dropIfExists('reimbursement_claim_submissions');
        Schema::dropIfExists('reimbursement_claims');
        Schema::dropIfExists('reimbursement_claim_number_sequences');
    }
};
