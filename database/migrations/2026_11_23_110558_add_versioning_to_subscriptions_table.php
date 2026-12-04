<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('plan_version_id')->nullable()->after('plan_id')->constrained('subscription_plan_versions')->nullOnDelete();
            $table->string('change_type', 30)->nullable()->after('billing_cycle');
            $table->timestamp('cancellation_effective_at')->nullable()->after('cancelled_at');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_version_id');
            $table->dropColumn(['change_type', 'cancellation_effective_at']);
        });
    }
};
