<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * TamuTap customer business accounts (SS-DDD-003 §5.1.2).
     * Tenant status: pending, trial, active, past_due, suspended, cancelled, archived.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('name', 180);
            $table->string('slug', 120)->unique();
            $table->string('legal_name', 200)->nullable();
            $table->string('business_type', 50)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->char('country_code', 2)->default('TZ');
            $table->char('default_currency', 3)->default('TZS');
            $table->string('timezone', 64)->default('Africa/Dar_es_Salaam');
            $table->string('status', 30)->default('pending');
            $table->timestamp('onboarding_completed_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
