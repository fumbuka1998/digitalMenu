<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_credit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_credit_note_id');
            $table->foreign('subscription_credit_note_id', 'sub_cn_items_cn_fk')
                ->references('id')->on('subscription_credit_notes')->cascadeOnDelete();
            $table->foreignId('subscription_invoice_item_id')->nullable();
            $table->foreign('subscription_invoice_item_id', 'sub_cn_items_inv_item_fk')
                ->references('id')->on('subscription_invoice_items')->nullOnDelete();
            $table->string('description');
            $table->string('item_type', 30)->default('credit');
            $table->decimal('quantity', 12, 2)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('subscription_credit_note_id', 'sub_cn_items_cn_idx');
            $table->index('subscription_invoice_item_id', 'sub_cn_items_inv_item_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_credit_note_items');
    }
};
