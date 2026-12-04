<?php

namespace Database\Factories;

use App\Enums\ReceiptType;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Receipt;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    protected $model = Receipt::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'order_id' => Order::factory(),
            'receipt_number' => 'RCT-'.fake()->unique()->numerify('######'),
            'receipt_type' => ReceiptType::Standard,
            'content_snapshot' => [],
            'issued_at' => now(),
            'created_at' => now(),
        ];
    }
}
