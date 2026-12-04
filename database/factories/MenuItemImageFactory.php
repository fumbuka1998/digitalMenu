<?php

namespace Database\Factories;

use App\Models\MenuItem;
use App\Models\MenuItemImage;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItemImage>
 */
class MenuItemImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'menu_item_id' => MenuItem::factory(),
            'path' => 'menu/items/'.$this->faker->uuid().'.jpg',
            'sort_order' => 0,
        ];
    }
}
