<?php

namespace Tests\Feature\Payments;

use App\Enums\CashierShiftStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\TenantStatus;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentProcessingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
        $this->seed(PaymentMethodSeeder::class);
    }

    /**
     * @return array{0: Tenant, 1: Restaurant, 2: User, 3: Branch}
     */
    private function workspace(string $roleSlug = 'owner'): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        $restaurant = Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create();
        $membership = TenantMembership::factory()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
        ]);
        $membership->roles()->attach(
            Role::where('slug', $roleSlug)->first(),
            ['tenant_id' => $tenant->id],
        );

        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);

        if (! $membership->hasAllBranchesScope()) {
            $membership->branches()->attach($branch->id, ['tenant_id' => $tenant->id]);
        }

        return [$tenant, $restaurant, $user, $branch];
    }

    private function createOrder(Tenant $tenant, Branch $branch, string $total = '10000.00'): Order
    {
        return Order::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'restaurant_id' => $branch->restaurant_id,
            'order_number' => 'ORD-PAY-'.uniqid(),
            'order_type' => 'dine_in',
            'source' => 'pos',
            'status' => OrderStatus::Completed->value,
            'payment_status' => PaymentStatus::Unpaid->value,
            'subtotal' => $total,
            'discount_total' => 0,
            'tax_total' => 0,
            'service_charge_total' => 0,
            'delivery_fee' => 0,
            'grand_total' => $total,
            'amount_paid' => 0,
            'amount_refunded' => 0,
            'balance_due' => $total,
            'currency' => 'TZS',
        ]);
    }

    private function openShift(Tenant $tenant, Branch $branch, User $user): CashierShift
    {
        return CashierShift::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'user_id' => $user->id,
            'shift_number' => 'SHF-'.uniqid(),
            'status' => CashierShiftStatus::Open->value,
            'opening_cash' => '5000.00',
            'expected_cash' => '5000.00',
            'opened_at' => now(),
            'opened_by' => $user->id,
        ]);
    }

    public function test_cashier_can_record_full_payment_and_issue_receipt(): void
    {
        [$tenant, , $user, $branch] = $this->workspace('cashier');
        $order = $this->createOrder($tenant, $branch, '10000.00');
        $cash = PaymentMethod::where('code', 'cash')->whereNull('tenant_id')->firstOrFail();
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments", [
            'payment_method_id' => $cash->id,
            'amount' => '10000.00',
        ])->assertRedirect();

        $order = $order->fresh();
        $this->assertSame(PaymentStatus::Paid->value, $order->payment_status->value);
        $this->assertSame('10000.00', $order->amount_paid);
        $this->assertSame('0.00', $order->balance_due);

        $payment = Payment::withoutGlobalScope(TenantScope::class)->where('order_id', $order->id)->first();
        $this->assertNotNull($payment);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/receipt")->assertRedirect();
        $this->get("/{$tenant->slug}/orders/{$order->public_id}/receipt")
            ->assertOk()
            ->assertSee('operational receipt and not a TRA fiscal receipt');
    }

    public function test_partial_and_multiple_payments_update_balance(): void
    {
        [$tenant, , $user, $branch] = $this->workspace('owner');
        $order = $this->createOrder($tenant, $branch, '10000.00');
        $cash = PaymentMethod::where('code', 'cash')->whereNull('tenant_id')->firstOrFail();
        $mm = PaymentMethod::where('code', 'mobile_money')->whereNull('tenant_id')->firstOrFail();
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments", [
            'payment_method_id' => $cash->id,
            'amount' => '4000.00',
        ])->assertRedirect();

        $order = $order->fresh();
        $this->assertSame(PaymentStatus::PartiallyPaid->value, $order->payment_status->value);
        $this->assertSame('4000.00', $order->amount_paid);
        $this->assertSame('6000.00', $order->balance_due);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments", [
            'payment_method_id' => $mm->id,
            'amount' => '6000.00',
            'internal_reference' => 'MM-REF-123',
        ])->assertRedirect();

        $order = $order->fresh();
        $this->assertSame(PaymentStatus::Paid->value, $order->payment_status->value);
        $this->assertSame('10000.00', $order->amount_paid);
        $this->assertSame('0.00', $order->balance_due);
        $this->assertSame(2, Payment::withoutGlobalScope(TenantScope::class)->where('order_id', $order->id)->count());
    }

    public function test_overpayment_and_over_refund_are_rejected(): void
    {
        [$tenant, , $user, $branch] = $this->workspace('owner');
        $order = $this->createOrder($tenant, $branch, '5000.00');
        $cash = PaymentMethod::where('code', 'cash')->whereNull('tenant_id')->firstOrFail();
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments", [
            'payment_method_id' => $cash->id,
            'amount' => '6000.00',
        ])->assertSessionHasErrors('amount');

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments", [
            'payment_method_id' => $cash->id,
            'amount' => '5000.00',
        ])->assertRedirect();
        $payment = Payment::withoutGlobalScope(TenantScope::class)->where('order_id', $order->id)->firstOrFail();

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments/{$payment->public_id}/refund", [
            'amount' => '6000.00',
            'reason' => 'Too much',
        ])->assertSessionHasErrors('amount');

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments/{$payment->public_id}/refund", [
            'amount' => '2000.00',
            'reason' => 'Customer complaint',
        ])->assertRedirect();

        $order = $order->fresh();
        $this->assertSame(PaymentStatus::PartiallyRefunded->value, $order->payment_status->value);
        $this->assertSame('2000.00', $order->amount_refunded);
        $this->assertSame('2000.00', $order->balance_due);
    }

    public function test_unauthorized_user_cannot_record_or_refund_payments(): void
    {
        [$tenant, , $user, $branch] = $this->workspace('kitchen-staff');
        $order = $this->createOrder($tenant, $branch, '5000.00');
        $cash = PaymentMethod::where('code', 'cash')->whereNull('tenant_id')->firstOrFail();
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments", [
            'payment_method_id' => $cash->id,
            'amount' => '5000.00',
        ])->assertForbidden();
    }

    public function test_cashier_shift_open_close_and_summary_with_cash_payment(): void
    {
        [$tenant, , $user, $branch] = $this->workspace('cashier');
        $order = $this->createOrder($tenant, $branch, '8000.00');
        $cash = PaymentMethod::where('code', 'cash')->whereNull('tenant_id')->firstOrFail();
        $this->actingAs($user);

        $this->post("/{$tenant->slug}/shifts/open", [
            'branch_id' => $branch->id,
            'opening_cash' => '1000.00',
        ])->assertRedirect();

        $shift = CashierShift::withoutGlobalScope(TenantScope::class)->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(CashierShiftStatus::Open->value, $shift->status->value);

        $this->post("/{$tenant->slug}/orders/{$order->public_id}/payments", [
            'payment_method_id' => $cash->id,
            'amount' => '8000.00',
        ])->assertRedirect();

        $payment = Payment::withoutGlobalScope(TenantScope::class)->where('order_id', $order->id)->firstOrFail();
        $this->assertSame($shift->id, $payment->cashier_shift_id);

        $this->get("/{$tenant->slug}/shifts?branch_id={$branch->id}")
            ->assertOk()
            ->assertSee('Expected cash');

        $this->post("/{$tenant->slug}/shifts/{$shift->public_id}/close", [
            'counted_cash' => '9000.00',
        ])->assertRedirect();

        $shift = $shift->fresh();
        $this->assertSame(CashierShiftStatus::Closed->value, $shift->status->value);
        $this->assertSame('9000.00', $shift->expected_cash);
        $this->assertSame('9000.00', $shift->counted_cash);
        $this->assertSame('0.00', $shift->variance);
    }
}
