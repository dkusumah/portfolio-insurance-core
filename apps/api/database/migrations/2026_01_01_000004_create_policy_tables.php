<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->string('policy_no', 80)->unique();
            $table->string('cover_note_no', 80)->nullable();
            $table->string('policy_type', 30)->default('Brokered'); // Direct, Brokered, Master
            $table->foreignId('client_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('broker_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('risk_group_id')->constrained('risk_groups');
            $table->foreignId('risk_type_id')->constrained('risk_types');
            $table->foreignId('currency_id')->constrained('currencies');
            $table->decimal('exchange_rate', 14, 6)->default(1);
            $table->date('period_from');
            $table->date('period_to')->index();
            $table->decimal('sum_insured', 18, 2)->default(0);
            $table->decimal('total_limit', 18, 2)->default(0);
            $table->decimal('gross_premium', 18, 2)->default(0);
            $table->decimal('net_premium', 18, 2)->default(0);
            $table->text('deductible_summary')->nullable();
            $table->string('account_executive', 120)->nullable();
            $table->string('location', 255)->nullable();
            $table->text('remarks')->nullable();
            $table->string('status', 30)->default('active')->index(); // active, draft, expired, cancelled, renewed
            $table->foreignId('parent_policy_id')->nullable()->constrained('policies')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('policy_insurers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->foreignId('underwriter_id')->constrained('companies')->cascadeOnDelete();
            $table->string('role', 30)->default('Co-Insurer'); // Lead, Co-Insurer
            $table->decimal('share_percentage', 5, 2)->default(100);
            $table->string('reference_no', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('policy_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->unsignedInteger('installment_no')->default(1);
            $table->date('due_date');
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('payment_status', 30)->default('pending'); // pending, paid, overdue
            $table->date('paid_at')->nullable();
            $table->string('remarks', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('policy_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('policies')->cascadeOnDelete();
            $table->string('asset_name', 160);
            $table->string('category', 80)->nullable();
            $table->string('location', 180)->nullable();
            $table->decimal('declared_value', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('policy_assets');
        Schema::dropIfExists('policy_installments');
        Schema::dropIfExists('policy_insurers');
        Schema::dropIfExists('policies');
    }
};
