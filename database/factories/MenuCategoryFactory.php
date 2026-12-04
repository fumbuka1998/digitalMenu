<?php

namespace Database\Factories;

use App\Models\MenuCategory;
use App\Models\Restaurant;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuCategory>
 */
class MenuCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'tenant_id' => Tenant::factory(),
            'restaurant_id' => Restaurant::factory(),
            'name' => ucfirst($name),
            'slug' => str($name)->slug().'-'.fake()->unique()->numberBetween(1, 9999),
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
