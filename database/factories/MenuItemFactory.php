<?php

namespace Database\Factories;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'tenant_id' => Tenant::factory(),
            'restaurant_id' => Restaurant::factory(),
            'category_id' => MenuCategory::factory(),
            'name' => ucfirst($name),
            'slug' => str($name)->slug().'-'.fake()->unique()->numberBetween(1, 9999),
            'base_price' => 1000,
            'currency' => 'TZS',
            'is_available' => true,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
