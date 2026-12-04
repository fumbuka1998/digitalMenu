<?php

namespace Database\Seeders;

use App\Enums\BillingCycle;
use App\Enums\MembershipStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Branch;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Illuminate\Database\Seeder;

/**
 * Deterministic demo tenant with a restaurant, branches and staff accounts
 * for local development (SS-DDD-003 §19.3, SS-PD-003 dev-only seed data).
 *
 * All demo passwords are 'password'. Never seed this into production.
 */
class DemoTenantSeeder extends Seeder
{
    protected const PASSWORD = 'password';

    public function run(): void
    {
        $tenant = Tenant::query()->firstOrCreate(
            ['slug' => 'saola-bistro'],
            [
                'name' => 'The Saola Bistro',
                'status' => 'active',
                'timezone' => 'Africa/Dar_es_Salaam',
                'default_currency' => 'TZS',
            ],
        );

        $restaurant = Restaurant::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'saola-bistro-main'],
            [
                'name' => 'The Saola Bistro',
                'email' => 'hello@saolabistro.test',
                'phone' => '+255754000001',
                'is_active' => true,
            ],
        );

        $branches = collect([
            ['name' => 'Mikocheni Branch', 'slug' => 'mikocheni', 'code' => 'MIK', 'city' => 'Dar es Salaam'],
            ['name' => 'Masaki Branch', 'slug' => 'masaki', 'code' => 'MAS', 'city' => 'Dar es Salaam'],
        ])->map(fn (array $data) => Branch::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => $data['slug']],
            $data + [
                'restaurant_id' => $restaurant->id,
                'address_line' => 'Sample Address '.$data['code'],
                'is_active' => true,
            ],
        ));

        $staff = [
            // email => [name, membership role slug, platform?]
            'platform@saolaserve.test' => ['Saola Platform Admin', 'platform-super-admin', true],
            'owner@saolabistro.test' => ['Bistro Owner', 'owner', false],
            'manager@saolabistro.test' => ['Bistro Manager', 'restaurant-manager', false],
            'cashier@saolabistro.test' => ['Bistro Cashier', 'cashier', false],
            'kitchen@saolabistro.test' => ['Bistro Kitchen', 'kitchen-staff', false],
        ];

        foreach ($staff as $email => [$name, $roleSlug, $isPlatform]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => self::PASSWORD,
                    'status' => 'active',
                ],
            );

            if ($isPlatform) {
                $role = Role::query()->whereNull('tenant_id')->where('slug', $roleSlug)->first();
                if ($role && ! $user->platformRoles()->whereKey($role->id)->exists()) {
                    $user->platformRoles()->attach($role->id);
                }

                continue;
            }

            $membership = $user->memberships()->firstOrCreate(
                ['tenant_id' => $tenant->id],
                [
                    'status' => MembershipStatus::Active->value,
                    'joined_at' => now(),
                ],
            );

            $role = Role::query()->whereNull('tenant_id')->where('slug', $roleSlug)->firstOrFail();

            $membership->roles()->syncWithoutDetaching([
                $role->id => ['tenant_id' => $tenant->id],
            ]);

            // Owners/managers see all branches; staff get the first branch assigned.
            if (in_array($roleSlug, ['cashier', 'kitchen-staff'], true)) {
                $membership->branches()->syncWithoutDetaching([
                    $branches->first()->id => ['tenant_id' => $tenant->id],
                ]);
            }
        }

        $starter = SubscriptionPlan::query()->where('code', 'starter')->first();
        if ($starter && ! Subscription::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->exists()) {
            Subscription::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $starter->id,
                'status' => SubscriptionStatus::Active->value,
                'billing_cycle' => BillingCycle::Monthly->value,
                'currency' => $starter->currency,
                'price_amount' => $starter->monthly_price,
                'current_period_starts_at' => now()->startOfMonth(),
                'current_period_ends_at' => now()->startOfMonth()->addMonth(),
            ]);
        }
    }
}
