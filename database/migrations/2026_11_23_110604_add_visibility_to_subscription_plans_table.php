<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->boolean('is_public')->default(true)->after('is_active');
            $table->foreignId('current_version_id')->nullable()->after('is_public')->constrained('subscription_plan_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_version_id');
            $table->dropColumn('is_public');
        });
    }
};
