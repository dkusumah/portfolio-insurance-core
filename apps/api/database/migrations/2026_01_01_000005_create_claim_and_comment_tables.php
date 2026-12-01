<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_no', 80)->unique();
            $table->string('insurer_claim_no', 80)->nullable();
            $table->string('loss_adj_claim_no', 80)->nullable();
            $table->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('cause_of_loss_id')->constrained('causes_of_loss');
            $table->foreignId('currency_id')->constrained('currencies');
            $table->date('date_of_loss');
            $table->date('date_advised');
            $table->string('location', 255)->nullable();
            $table->string('insured_pic', 120)->nullable();
            $table->string('loss_adjuster_name', 140)->nullable();
            $table->string('status', 30)->default('notification')->index(); // notification, open, under_review, settled, closed, rejected
            $table->decimal('claim_amount', 18, 2)->default(0);
            $table->decimal('reserve_amount', 18, 2)->default(0);
            $table->decimal('deductible_amount', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->text('loss_description');
            $table->text('claim_detail')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('claim_reserves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_id')->constrained('claims')->cascadeOnDelete();
            $table->string('entry_type', 60); // Initial Reserve, Reserve Adjustment, Partial Settlement, Final Settlement
            $table->decimal('reserve_delta', 18, 2)->default(0);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->string('notes', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('module_comments', function (Blueprint $table) {
            $table->id();
            $table->string('commentable_type', 30); // policy, claim
            $table->unsignedBigInteger('commentable_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['commentable_type', 'commentable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_comments');
        Schema::dropIfExists('claim_reserves');
        Schema::dropIfExists('claims');
    }
};
