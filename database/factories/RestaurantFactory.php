<?php

namespace Database\Factories;

use App\Models\Restaurant;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->company().' Restaurant';

        return [
            'tenant_id' => Tenant::factory(),
            'name' => $name,
            'slug' => str($name)->slug()->toString().'-'.fake()->unique()->numberBetween(1, 9999),
            'email' => fake()->unique()->companyEmail(),
            'phone' => '+255'.fake()->unique()->numerify('#########'),
            'is_active' => true,
        ];
    }
}
