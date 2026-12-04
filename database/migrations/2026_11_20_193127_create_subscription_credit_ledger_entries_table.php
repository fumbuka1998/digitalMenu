<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_credit_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('tenant_id');
            $table->foreign('tenant_id', 'sub_credit_ledger_tenant_fk')
                ->references('id')->on('tenants')->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable();
            $table->foreign('subscription_id', 'sub_credit_ledger_sub_fk')
                ->references('id')->on('subscriptions')->nullOnDelete();
            $table->foreignId('subscription_invoice_id')->nullable();
            $table->foreign('subscription_invoice_id', 'sub_credit_ledger_inv_fk')
                ->references('id')->on('subscription_invoices')->nullOnDelete();
            $table->foreignId('subscription_credit_note_id')->nullable();
            $table->foreign('subscription_credit_note_id', 'sub_credit_ledger_cn_fk')
                ->references('id')->on('subscription_credit_notes')->nullOnDelete();
            $table->foreignId('subscription_transaction_id')->nullable();
            $table->foreign('subscription_transaction_id', 'sub_credit_ledger_txn_fk')
                ->references('id')->on('subscription_transactions')->nullOnDelete();
            $table->string('entry_type', 30);
            $table->decimal('amount', 15, 2);
            $table->char('currency', 3)->default('TZS');
            $table->decimal('balance_after', 15, 2)->default(0);
            $table->string('description')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by_user_id')->nullable();
            $table->foreign('created_by_user_id', 'sub_credit_ledger_user_fk')
                ->references('id')->on('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'entry_type'], 'sub_credit_ledger_tenant_type_idx');
            $table->index(['tenant_id', 'created_at'], 'sub_credit_ledger_tenant_created_idx');
            $table->index('subscription_invoice_id', 'sub_credit_ledger_invoice_idx');
            $table->index('subscription_credit_note_id', 'sub_credit_ledger_cn_idx');
            $table->index('subscription_transaction_id', 'sub_credit_ledger_txn_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_credit_ledger_entries');
    }
};
