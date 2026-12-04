<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('table_sessions')
            ->whereNotIn('status', ['open', 'closing', 'closed', 'cancelled'])
            ->update(['status' => 'open']);

        if (DB::getDriverName() === 'sqlite') {
            DB::statement("CREATE UNIQUE INDEX table_sessions_one_active_per_table ON table_sessions (dining_table_id) WHERE status = 'open'");

            return;
        }

        DB::statement("ALTER TABLE table_sessions ADD active_dining_table_id BIGINT UNSIGNED GENERATED ALWAYS AS (CASE WHEN status = 'open' THEN dining_table_id ELSE NULL END) STORED");
        DB::statement('CREATE UNIQUE INDEX table_sessions_one_active_per_table ON table_sessions (active_dining_table_id)');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS table_sessions_one_active_per_table');

            return;
        }

        DB::statement('DROP INDEX table_sessions_one_active_per_table ON table_sessions');
        DB::statement('ALTER TABLE table_sessions DROP COLUMN active_dining_table_id');
    }
};
