<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('discount_reason', 500)->nullable()->after('discount_value');
            $table->unsignedBigInteger('discount_approved_by_user_id')->nullable()->after('discount_reason');
            $table->timestamp('discount_approved_at')->nullable()->after('discount_approved_by_user_id');
            $table->unsignedBigInteger('coupon_id')->nullable()->after('discount_approved_at');
            $table->string('coupon_code', 50)->nullable()->after('coupon_id');

            $table->index(['tenant_id', 'coupon_id']);
            $table->index(['tenant_id', 'discount_approved_by_user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['tenant_id', 'coupon_id']);
            $table->dropIndex(['tenant_id', 'discount_approved_by_user_id']);
            $table->dropColumn([
                'discount_reason',
                'discount_approved_by_user_id',
                'discount_approved_at',
                'coupon_id',
                'coupon_code',
            ]);
        });
    }
};
