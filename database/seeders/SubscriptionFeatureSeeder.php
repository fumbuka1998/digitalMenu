<?php

namespace Database\Seeders;

use App\Models\SubscriptionFeature;
use Illuminate\Database\Seeder;

class SubscriptionFeatureSeeder extends Seeder
{
    /**
     * @var array<int, array{code:string,name:string,value_type:string,description?:string|null}>
     */
    protected array $features = [
        ['code' => 'max_branches', 'name' => 'Maximum branches', 'value_type' => 'integer', 'description' => 'Maximum active branches allowed.'],
        ['code' => 'max_staff', 'name' => 'Maximum staff accounts', 'value_type' => 'integer', 'description' => 'Maximum staff memberships allowed.'],
        ['code' => 'max_menu_items', 'name' => 'Maximum menu items', 'value_type' => 'integer', 'description' => 'Maximum menu items allowed.'],
        ['code' => 'qr_menu', 'name' => 'QR menu', 'value_type' => 'boolean', 'description' => 'Public QR menu access.'],
        ['code' => 'pos', 'name' => 'Point of Sale', 'value_type' => 'boolean', 'description' => 'POS operations.'],
        ['code' => 'kitchen_display', 'name' => 'Kitchen display', 'value_type' => 'boolean', 'description' => 'Kitchen display system.'],
        ['code' => 'reports', 'name' => 'Reports', 'value_type' => 'boolean', 'description' => 'Operational and financial reports.'],
        ['code' => 'priority_support', 'name' => 'Priority support', 'value_type' => 'boolean', 'description' => 'Priority customer support.'],
    ];

    public function run(): void
    {
        foreach ($this->features as $feature) {
            SubscriptionFeature::query()->updateOrCreate(
                ['code' => $feature['code']],
                [
                    'name' => $feature['name'],
                    'value_type' => $feature['value_type'],
                    'description' => $feature['description'] ?? null,
                ],
            );
        }
    }
}
