<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    public function definition(): array
    {
        // Branches hang off a restaurant which belongs to the same tenant,
        // so the trio is created together to keep tenant_id consistent.
        $tenant = Tenant::factory()->create();
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);

        $city = fake()->unique()->city();

        return [
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'name' => $city.' Branch',
            'code' => strtoupper(fake()->unique()->bothify('BR-###')),
            'slug' => str($city)->slug()->toString().'-'.fake()->unique()->numberBetween(1, 9999),
            'address_line' => fake()->streetAddress(),
            'city' => $city,
            'phone' => '+255'.fake()->numerify('#########'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
