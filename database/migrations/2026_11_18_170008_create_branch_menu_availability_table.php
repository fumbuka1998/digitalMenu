<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_menu_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_available')->default(true);
            $table->decimal('price_override', 15, 2)->nullable();
            $table->time('available_from')->nullable();
            $table->time('available_until')->nullable();
            $table->timestamps();

            $table->unique(['branch_id', 'menu_item_id']);
            $table->index(['tenant_id', 'branch_id', 'is_available']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_menu_availability');
    }
};
