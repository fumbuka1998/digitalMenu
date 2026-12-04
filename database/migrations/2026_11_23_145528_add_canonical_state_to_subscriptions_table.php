<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->boolean('is_current')->default(false)->after('id');
            $table->index(['tenant_id', 'is_current']);
        });

        DB::table('subscriptions')->update(['is_current' => false]);

        DB::table('subscriptions')
            ->select('tenant_id')
            ->distinct()
            ->orderBy('tenant_id')
            ->chunk(100, function ($tenantRows): void {
                foreach ($tenantRows as $tenantRow) {
                    $canonicalId = DB::table('subscriptions')
                        ->where('tenant_id', $tenantRow->tenant_id)
                        ->where(function ($query): void {
                            $query->whereNull('change_type')
                                ->orWhere('change_type', '!=', 'downgrade_scheduled');
                        })
                        ->orderByRaw("CASE WHEN status = 'expired' THEN 1 ELSE 0 END")
                        ->orderByDesc('id')
                        ->value('id');

                    if (! $canonicalId) {
                        $canonicalId = DB::table('subscriptions')
                            ->where('tenant_id', $tenantRow->tenant_id)
                            ->orderByDesc('id')
                            ->value('id');
                    }

                    if ($canonicalId) {
                        DB::table('subscriptions')->where('id', $canonicalId)->update(['is_current' => true]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'is_current']);
            $table->dropColumn('is_current');
        });
    }
};
