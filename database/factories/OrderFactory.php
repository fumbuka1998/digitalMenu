<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Branch;
use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'branch_id' => Branch::factory(),
            'order_number' => 'ORD-'.fake()->unique()->numerify('######'),
            'order_type' => 'dine_in',
            'source' => 'qr',
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal' => 0,
            'discount_total' => 0,
            'tax_total' => 0,
            'service_charge_total' => 0,
            'delivery_fee' => 0,
            'grand_total' => 0,
            'amount_paid' => 0,
            'amount_refunded' => 0,
            'balance_due' => 0,
            'currency' => 'TZS',
        ];
    }
}
