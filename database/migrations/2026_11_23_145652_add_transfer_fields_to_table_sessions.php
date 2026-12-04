<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->foreignId('transferred_from_session_id')->nullable()->after('notes');
            $table->foreignId('transferred_to_session_id')->nullable()->after('transferred_from_session_id');
            $table->foreignId('merged_from_session_id')->nullable()->after('transferred_to_session_id');
            $table->foreignId('transferred_by_user_id')->nullable()->after('merged_from_session_id');
            $table->timestamp('transferred_at')->nullable()->after('transferred_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('table_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'transferred_from_session_id',
                'transferred_to_session_id',
                'merged_from_session_id',
                'transferred_by_user_id',
                'transferred_at',
            ]);
        });
    }
};
