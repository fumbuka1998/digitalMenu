<?php

namespace Database\Factories;

use App\Enums\PaymentTransactionStatus;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'public_id' => (string) Str::ulid(),
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'order_id' => Order::factory(),
            'payment_number' => 'PAY-'.fake()->unique()->numerify('######'),
            'amount' => '1000.00',
            'currency' => 'TZS',
            'status' => PaymentTransactionStatus::Succeeded,
            'payment_source' => 'cashier',
        ];
    }
}
