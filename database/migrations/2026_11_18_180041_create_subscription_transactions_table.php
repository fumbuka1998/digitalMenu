<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_transactions', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_id')->constrained('subscriptions')->restrictOnDelete();
            $table->string('transaction_number', 60);
            $table->string('transaction_type', 20);
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('TZS');
            $table->string('status', 20)->default('pending');
            $table->string('payment_provider', 60)->nullable();
            $table->string('provider_reference', 150)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'transaction_number']);
            $table->index(['tenant_id', 'subscription_id', 'status'], 'sub_txn_tenant_sub_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_transactions');
    }
};
