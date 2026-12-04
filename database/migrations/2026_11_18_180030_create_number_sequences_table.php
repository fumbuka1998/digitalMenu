<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('sequence_type', 40);
            $table->string('period_key', 20)->default('');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['tenant_id', 'branch_id', 'sequence_type', 'period_key'], 'number_sequences_scope_unique');
            $table->index(['tenant_id', 'sequence_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
    }
};
