<?php

namespace Database\Factories;

use App\Enums\CashierShiftStatus;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CashierShift>
 */
class CashierShiftFactory extends Factory
{
    protected $model = CashierShift::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'user_id' => User::factory(),
            'shift_number' => 'SHF-'.fake()->unique()->numerify('######'),
            'status' => CashierShiftStatus::Open,
            'opening_cash' => '0.00',
            'expected_cash' => '0.00',
            'opened_at' => now(),
            'opened_by' => User::factory(),
        ];
    }
}
