<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

/**
 * Global permission catalogue (SS-DDD-003 §19.1).
 * Slugs are the authoritative permission keys used by policies.
 */
class PermissionSeeder extends Seeder
{
    /**
     * permission slug => [module, description]
     */
    protected array $permissions = [
        'orders.view' => ['orders', 'View orders'],
        'orders.create' => ['orders', 'Create orders'],
        'orders.update' => ['orders', 'Update order status and details'],
        'orders.cancel' => ['orders', 'Cancel orders with reason'],
        'orders.send_to_kitchen' => ['orders', 'Send orders to kitchen'],
        'orders.complete' => ['orders', 'Complete orders'],
        'payments.view' => ['payments', 'View payment records'],
        'payments.record' => ['payments', 'Record payments'],
        'payments.refund' => ['payments', 'Record refunds'],
        'menu.view' => ['menu', 'View menu'],
        'menu.manage' => ['menu', 'Create and edit categories, items and modifiers'],
        'menu.price.manage' => ['menu', 'Change menu prices'],
        'menu.publish' => ['menu', 'Publish menu changes to branches'],
        'tables.view' => ['tables', 'View tables and floor status'],
        'tables.manage' => ['tables', 'Manage tables and service areas'],
        'reports.view' => ['reports', 'View operational reports'],
        'reports.export' => ['reports', 'Export reports'],
        'reports.financial.view' => ['reports', 'View financial reports'],
        'reports.categories.view' => ['reports', 'View category performance reports'],
        'reports.cashiers.view' => ['reports', 'View cashier performance reports'],
        'reports.discounts.view' => ['reports', 'View discount reports'],
        'reports.cancelled.view' => ['reports', 'View cancelled order reports'],
        'reports.refunds.view' => ['reports', 'View refund reports'],
        'reports.shifts.view' => ['reports', 'View cashier shift reports'],
        'reports.branches.view' => ['reports', 'View branch comparison reports'],
        'reports.advanced.view' => ['reports', 'View advanced analytics'],
        'staff.view' => ['staff', 'View staff accounts'],
        'staff.manage' => ['staff', 'Invite, edit and deactivate staff'],
        'branches.view' => ['branches', 'View branches'],
        'branches.manage' => ['branches', 'Create and edit branches'],
        'settings.view' => ['settings', 'View settings'],
        'settings.manage' => ['settings', 'Change restaurant settings'],
        'subscriptions.view' => ['subscriptions', 'View subscription details'],
        'subscriptions.manage' => ['subscriptions', 'Manage subscription and billing'],
        'shifts.open' => ['shifts', 'Open cashier shifts'],
        'shifts.close' => ['shifts', 'Close cashier shifts'],
        'discounts.apply' => ['discounts', 'Apply discounts within policy limits'],
        'discounts.approve' => ['discounts', 'Approve discounts above policy limits'],
        'coupons.manage' => ['discounts', 'Create and manage discount coupons'],
    ];

    public function run(): void
    {
        foreach ($this->permissions as $slug => [$module, $description]) {
            Permission::query()->firstOrCreate(
                ['name' => $slug, 'guard_name' => 'web'],
                ['module' => $module, 'description' => $description],
            );
        }
    }
}
