<?php

namespace Database\Factories;

use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModifierOption>
 */
class ModifierOptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'modifier_group_id' => ModifierGroup::factory(),
            'name' => fake()->unique()->word(),
            'price_adjustment' => 0,
            'is_available' => true,
            'sort_order' => 0,
        ];
    }
}
