<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Platform and tenant system roles with permission mappings
 * (SS-DDD-003 §19.2, SS-SRS §5.2/5.3).
 *
 * System roles are tenant_id NULL and shared; tenants may add custom roles.
 * Refund, subscription and price-management permissions are deliberately NOT
 * granted to every role (SS-DDD-003 §19.2).
 */
class SystemRoleSeeder extends Seeder
{
    /**
     * role slug => [name, description, permission slugs]
     * 'ALL' grants every catalogue permission.
     */
    protected array $roles = [
        'platform-super-admin' => [
            'name' => 'Platform Super Admin',
            'description' => 'Full platform administration',
            'permissions' => 'ALL',
        ],
        'platform-support' => [
            'name' => 'Platform Support',
            'description' => 'Authorized tenant support access',
            'permissions' => ['staff.view', 'branches.view', 'settings.view', 'subscriptions.view'],
        ],
        'owner' => [
            'name' => 'Restaurant Owner',
            'description' => 'Full restaurant administration',
            'permissions' => 'ALL',
        ],
        'restaurant-administrator' => [
            'name' => 'Restaurant Administrator',
            'description' => 'Restaurant administration without subscription billing',
            'permissions' => 'ALL_EXCEPT_SUBSCRIPTIONS',
        ],
        'restaurant-manager' => [
            'name' => 'Restaurant Manager',
            'description' => 'Daily restaurant operational management',
            'permissions' => [
                'orders.view', 'orders.create', 'orders.update', 'orders.cancel',
                'orders.send_to_kitchen', 'orders.complete',
                'payments.view', 'payments.record',
                'menu.view', 'menu.manage', 'menu.price.manage',
                'tables.view', 'tables.manage',
                'reports.view', 'reports.export', 'reports.financial.view',
                'reports.categories.view', 'reports.cashiers.view', 'reports.discounts.view',
                'reports.cancelled.view', 'reports.refunds.view', 'reports.shifts.view',
                'reports.branches.view', 'reports.advanced.view',
                'staff.view', 'branches.view', 'branches.manage',
                'settings.view',
                'shifts.open', 'shifts.close', 'discounts.apply', 'discounts.approve',
                'coupons.manage', 'menu.publish',
            ],
        ],
        'branch-manager' => [
            'name' => 'Branch Manager',
            'description' => 'Branch operations management',
            'permissions' => [
                'orders.view', 'orders.create', 'orders.update', 'orders.cancel',
                'orders.send_to_kitchen', 'orders.complete',
                'payments.view', 'payments.record',
                'menu.view', 'tables.view', 'tables.manage',
                'reports.view', 'reports.export', 'reports.categories.view',
                'reports.cashiers.view', 'reports.shifts.view', 'reports.cancelled.view',
                'staff.view', 'branches.view',
                'settings.view',
                'shifts.open', 'shifts.close', 'discounts.apply',
            ],
        ],
        'cashier' => [
            'name' => 'Cashier',
            'description' => 'POS and cashier operations',
            'permissions' => [
                'orders.view', 'orders.create', 'orders.update', 'orders.complete',
                'orders.send_to_kitchen',
                'payments.view', 'payments.record',
                'menu.view', 'tables.view',
                'shifts.open', 'shifts.close', 'discounts.apply',
            ],
        ],
        'waiter' => [
            'name' => 'Waiter',
            'description' => 'Table and order service',
            'permissions' => [
                'orders.view', 'orders.create', 'orders.update', 'orders.send_to_kitchen',
                'menu.view', 'tables.view',
            ],
        ],
        'kitchen-staff' => [
            'name' => 'Kitchen Staff',
            'description' => 'Kitchen order preparation',
            'permissions' => ['orders.view', 'orders.update', 'menu.view'],
        ],
        'bar-staff' => [
            'name' => 'Bar Staff',
            'description' => 'Beverage preparation',
            'permissions' => ['orders.view', 'orders.update', 'menu.view'],
        ],
        'accountant' => [
            'name' => 'Accountant',
            'description' => 'Financial reporting access',
            'permissions' => [
                'reports.view', 'reports.export', 'reports.financial.view',
                'reports.categories.view', 'reports.cashiers.view', 'reports.discounts.view',
                'reports.cancelled.view', 'reports.refunds.view', 'reports.shifts.view',
                'reports.branches.view', 'reports.advanced.view',
                'payments.view', 'menu.view', 'staff.view',
            ],
        ],
        'auditor' => [
            'name' => 'Auditor',
            'description' => 'Read-only audit access',
            'permissions' => [
                'orders.view', 'payments.view', 'reports.view', 'reports.export',
                'reports.categories.view', 'reports.cashiers.view', 'reports.discounts.view',
                'reports.cancelled.view', 'reports.refunds.view', 'reports.shifts.view',
                'reports.branches.view', 'reports.advanced.view',
                'staff.view', 'branches.view', 'settings.view',
                'menu.view', 'tables.view',
            ],
        ],
    ];

    public function run(): void
    {
        $all = Permission::query()->pluck('name')->all();

        foreach ($this->roles as $slug => $definition) {
            $role = Role::query()->firstOrCreate(
                ['tenant_id' => null, 'slug' => $slug],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'guard_name' => 'web',
                    'is_system' => true,
                ],
            );

            $slugs = match ($definition['permissions']) {
                'ALL' => $all,
                'ALL_EXCEPT_SUBSCRIPTIONS' => array_values(array_filter(
                    $all,
                    fn (string $p) => ! str_starts_with($p, 'subscriptions.'),
                )),
                default => $definition['permissions'],
            };

            $permissionIds = Permission::query()
                ->whereIn('name', $slugs)
                ->pluck('id');

            $role->permissions()->sync($permissionIds, false);
        }
    }
}
