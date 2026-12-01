<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 80);
            $table->string('symbol', 12)->default('$');
            $table->decimal('exchange_rate_to_usd', 14, 6)->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 120);
            $table->timestamps();
        });

        Schema::create('industries', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->timestamps();
        });

        Schema::create('risk_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('risk_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_group_id')->constrained('risk_groups')->cascadeOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 140);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('causes_of_loss', function (Blueprint $table) {
            $table->id();
            $table->foreignId('risk_group_id')->nullable()->constrained('risk_groups')->nullOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name', 140);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('causes_of_loss');
        Schema::dropIfExists('risk_types');
        Schema::dropIfExists('risk_groups');
        Schema::dropIfExists('industries');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('currencies');
    }
};
