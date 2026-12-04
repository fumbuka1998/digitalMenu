<?php

namespace App\Support\Numbering;

use Illuminate\Support\Facades\DB;

class NumberSequenceService
{
    /**
     * Allocate next number in a concurrency-safe way (row lock). Assumes called inside a DB transaction.
     */
    public function next(int $tenantId, int $branchId, string $type, string $periodKey = '', string $prefix = ''): string
    {
        $row = DB::table('number_sequences')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('sequence_type', $type)
            ->where('period_key', $periodKey)
            ->lockForUpdate()
            ->first();

        if ($row) {
            $next = ((int) $row->last_number) + 1;
            DB::table('number_sequences')->where('id', $row->id)->update([
                'last_number' => $next,
                'updated_at' => now(),
            ]);
        } else {
            $next = 1;
            DB::table('number_sequences')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'sequence_type' => $type,
                'period_key' => $periodKey,
                'last_number' => $next,
                'updated_at' => now(),
            ]);
        }

        $formatted = str_pad((string) $next, 4, '0', STR_PAD_LEFT);

        return $prefix !== '' ? $prefix.'-'.$formatted : $formatted;
    }
}
