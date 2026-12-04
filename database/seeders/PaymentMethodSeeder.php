<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['code' => 'cash', 'name' => 'Cash', 'requires_reference' => false, 'sort_order' => 1],
            ['code' => 'mobile_money', 'name' => 'Mobile Money (Manual)', 'provider_code' => 'manual_mobile_money', 'requires_reference' => true, 'sort_order' => 2],
            ['code' => 'bank_transfer', 'name' => 'Bank Transfer', 'provider_code' => 'manual_bank_transfer', 'requires_reference' => true, 'sort_order' => 3],
        ];

        foreach ($defaults as $method) {
            PaymentMethod::query()->firstOrCreate(
                ['tenant_id' => null, 'code' => $method['code']],
                $method + ['tenant_id' => null, 'is_active' => true]
            );
        }
    }
}
