<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_changes', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_id')->constrained('subscriptions')->restrictOnDelete();
            $table->string('type', 30);
            $table->string('status', 20)->default('scheduled');
            $table->foreignId('from_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->foreignId('to_plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->foreignId('from_plan_version_id')->nullable()->constrained('subscription_plan_versions')->nullOnDelete();
            $table->foreignId('to_plan_version_id')->nullable()->constrained('subscription_plan_versions')->nullOnDelete();
            $table->string('billing_cycle', 20)->default('monthly');
            $table->timestamp('effective_at');
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'status', 'effective_at']);
            $table->index(['status', 'effective_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_changes');
    }
};
