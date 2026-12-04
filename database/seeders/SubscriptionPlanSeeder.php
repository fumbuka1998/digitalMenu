<?php

namespace Database\Seeders;

use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Support\Subscriptions\SubscriptionPlanService;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $features = SubscriptionFeature::query()->pluck('id', 'code');

        $plans = [
            [
                'code' => 'free',
                'name' => 'Free',
                'description' => 'Starter access for a small single-branch setup.',
                'monthly_price' => '0.00',
                'annual_price' => '0.00',
                'currency' => 'TZS',
                'trial_days' => 0,
                'is_active' => true,
                'sort_order' => 10,
                'values' => [
                    'max_branches' => 1,
                    'max_staff' => 3,
                    'max_menu_items' => 30,
                    'qr_menu' => true,
                    'pos' => true,
                    'kitchen_display' => false,
                    'reports' => false,
                    'priority_support' => false,
                ],
            ],
            [
                'code' => 'starter',
                'name' => 'Starter',
                'description' => 'Core QR menu, POS and kitchen operations for one branch.',
                'monthly_price' => '15000.00',
                'annual_price' => '150000.00',
                'currency' => 'TZS',
                'trial_days' => 14,
                'is_active' => true,
                'sort_order' => 20,
                'values' => [
                    'max_branches' => 1,
                    'max_staff' => 8,
                    'max_menu_items' => 100,
                    'qr_menu' => true,
                    'pos' => true,
                    'kitchen_display' => true,
                    'reports' => true,
                    'priority_support' => false,
                ],
            ],
            [
                'code' => 'growth',
                'name' => 'Growth',
                'description' => 'Multi-branch growth with expanded limits and reporting.',
                'monthly_price' => '35000.00',
                'annual_price' => '350000.00',
                'currency' => 'TZS',
                'trial_days' => 14,
                'is_active' => true,
                'sort_order' => 30,
                'values' => [
                    'max_branches' => 3,
                    'max_staff' => 20,
                    'max_menu_items' => 300,
                    'qr_menu' => true,
                    'pos' => true,
                    'kitchen_display' => true,
                    'reports' => true,
                    'priority_support' => false,
                ],
            ],
            [
                'code' => 'business',
                'name' => 'Business',
                'description' => 'Higher operational limits for established restaurant groups.',
                'monthly_price' => '65000.00',
                'annual_price' => '650000.00',
                'currency' => 'TZS',
                'trial_days' => 14,
                'is_active' => true,
                'sort_order' => 40,
                'values' => [
                    'max_branches' => 10,
                    'max_staff' => 50,
                    'max_menu_items' => 1000,
                    'qr_menu' => true,
                    'pos' => true,
                    'kitchen_display' => true,
                    'reports' => true,
                    'priority_support' => true,
                ],
            ],
        ];

        foreach ($plans as $data) {
            $values = $data['values'];
            unset($data['values']);

            $plan = SubscriptionPlan::query()->updateOrCreate(
                ['code' => $data['code']],
                $data,
            );

            $sync = [];
            foreach ($values as $code => $value) {
                if (! isset($features[$code])) {
                    continue;
                }
                $sync[$features[$code]] = ['feature_value' => json_encode($value)];
            }
            $plan->features()->sync($sync);

            if ($plan->versions()->doesntExist()) {
                app(SubscriptionPlanService::class)->createVersion($plan, [
                    'monthly_price' => $data['monthly_price'],
                    'annual_price' => $data['annual_price'],
                    'currency' => $data['currency'],
                    'trial_days' => $data['trial_days'],
                    'feature_configuration' => $values,
                    'effective_from' => now(),
                    'notes' => 'Initial seeded version.',
                ]);

                $plan->update(['current_version_id' => $plan->versions()->latest('id')->value('id')]);
            }
        }
    }
}
