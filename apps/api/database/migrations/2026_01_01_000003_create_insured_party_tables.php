<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->string('type', 30)->index(); // HOLDING, GROUP, INSUREDPARTY, BROKER, UNDERWRITER
            $table->foreignId('parent_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('industry_id')->nullable()->constrained('industries')->nullOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->string('contact_name', 120)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('address1', 255)->nullable();
            $table->string('address2', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('post_code', 30)->nullable();
            $table->unsignedInteger('no_of_employees')->nullable();
            $table->boolean('is_verified')->default(false)->index();
            $table->string('verification_status', 30)->default('unverified')->index(); // unverified, pending, verified, rejected
            $table->string('status', 20)->default('active')->index(); // active, inactive
            $table->timestamps();
        });

        Schema::create('company_user_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('access_role', 30)->default('Member'); // Owner, Admin, Member, Partner
            $table->string('status', 20)->default('active'); // active, invited
            $table->timestamps();

            $table->unique(['company_id', 'user_id']);
        });

        Schema::create('company_verification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('document_type', 100);
            $table->string('document_number', 100);
            $table->string('document_file_name', 180)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending, verified, rejected
            $table->text('rejection_reason')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_verification_requests');
        Schema::dropIfExists('company_user_access');
        Schema::dropIfExists('companies');
    }
};
