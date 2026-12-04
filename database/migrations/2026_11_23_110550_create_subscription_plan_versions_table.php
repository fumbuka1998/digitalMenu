<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plan_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->decimal('monthly_price', 15, 2);
            $table->decimal('annual_price', 15, 2)->nullable();
            $table->char('currency', 3)->default('TZS');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->json('feature_configuration')->nullable();
            $table->timestamp('effective_from');
            $table->timestamp('effective_until')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['subscription_plan_id', 'version_number'], 'sub_plan_versions_plan_version_unique');
            $table->index(['subscription_plan_id', 'effective_from', 'effective_until'], 'sub_plan_versions_effective_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plan_versions');
    }
};
