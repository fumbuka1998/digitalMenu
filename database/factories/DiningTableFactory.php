<?php

namespace Database\Factories;

use App\Enums\TableStatus;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiningTable>
 */
class DiningTableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'table_number' => (string) fake()->unique()->numberBetween(1, 200),
            'capacity' => 4,
            'area' => 'Indoor',
            'status' => TableStatus::Available,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
