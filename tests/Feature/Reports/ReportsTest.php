<?php

namespace Tests\Feature\Reports;

use App\Enums\CashierShiftStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\RefundStatus;
use App\Enums\TenantStatus;
use App\Http\Controllers\Restaurant\ReportController;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CashierShift;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Restaurant;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Support\Reports\Exports\ReportArrayExport;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PaymentMethodSeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
        $this->seed(PaymentMethodSeeder::class);

        $router = app('router');
        $router->middleware(['web', 'auth', 'tenant.workspace'])->group(function () use ($router): void {
            $router->get('/{tenant}/reports/catalogue', [ReportController::class, 'catalogue'])->name('reports.catalogue');
            $router->get('/{tenant}/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
            $router->get('/{tenant}/reports/{report}/export.{format}', [ReportController::class, 'export'])->name('reports.export.format');
        });
        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }

    /**
     * @return array{0: Tenant, 1: User, 2: Branch}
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
        $membership->roles()->attach(Role::where('slug', $roleSlug)->first(), ['tenant_id' => $tenant->id]);
        $branch = Branch::factory()->create([
            'tenant_id' => $tenant->id,
            'restaurant_id' => $restaurant->id,
            'is_active' => true,
        ]);

        return [$tenant, $user, $branch];
    }

    private function createOrder(Tenant $tenant, Branch $branch, array $overrides = []): Order
    {
        $order = Order::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'restaurant_id' => $branch->restaurant_id,
            'order_number' => 'ORD-RPT-'.uniqid(),
            'order_type' => 'dine_in',
            'source' => 'pos',
            'status' => $overrides['status'] ?? OrderStatus::Completed->value,
            'payment_status' => $overrides['payment_status'] ?? PaymentStatus::Paid->value,
            'subtotal' => $overrides['subtotal'] ?? '10000.00',
            'discount_total' => $overrides['discount_total'] ?? '0.00',
            'tax_total' => $overrides['tax_total'] ?? '0.00',
            'service_charge_total' => $overrides['service_charge_total'] ?? '0.00',
            'delivery_fee' => $overrides['delivery_fee'] ?? '0.00',
            'grand_total' => $overrides['grand_total'] ?? '10000.00',
            'amount_paid' => $overrides['amount_paid'] ?? '10000.00',
            'amount_refunded' => $overrides['amount_refunded'] ?? '0.00',
            'balance_due' => $overrides['balance_due'] ?? '0.00',
            'currency' => $overrides['currency'] ?? 'TZS',
            'customer_name' => $overrides['customer_name'] ?? null,
            'placed_by_user_id' => $overrides['placed_by_user_id'] ?? null,
        ]);

        $order->forceFill(array_diff_key($overrides, array_flip([
            'status', 'payment_status', 'subtotal', 'discount_total', 'tax_total', 'service_charge_total', 'delivery_fee', 'grand_total', 'amount_paid', 'amount_refunded', 'balance_due', 'currency', 'customer_name', 'placed_by_user_id',
        ])))->save();

        return $order->fresh();
    }

    public function test_owner_can_view_reports_with_sales_and_order_summaries(): void
    {
        [$tenant, $user, $branch] = $this->workspace('owner');
        $order = $this->createOrder($tenant, $branch, ['grand_total' => '15000.00', 'subtotal' => '15000.00']);

        OrderItem::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'item_name' => 'Grilled Chicken',
            'quantity' => 2,
            'unit_price' => '7500.00',
            'modifier_total' => '0.00',
            'discount_total' => '0.00',
            'tax_total' => '0.00',
            'line_total' => '15000.00',
            'currency' => 'TZS',
            'kitchen_status' => 'ready',
            'sort_order' => 0,
        ]);

        Payment::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'order_id' => $order->id,
            'payment_number' => 'PAY-RPT-'.uniqid(),
            'amount' => '15000.00',
            'currency' => 'TZS',
            'status' => PaymentTransactionStatus::Succeeded->value,
            'payment_source' => 'cashier',
            'received_by_user_id' => $user->id,
            'confirmed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports?from=".now()->subDay()->toDateString().'&to='.now()->addDay()->toDateString())
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee('Gross Sales')
            ->assertSee('15,000.00')
            ->assertSee('Grilled Chicken')
            ->assertSee('Payments by Method');
    }

    public function test_reports_respect_permission_checks(): void
    {
        [$tenant, $user] = $this->workspace('kitchen-staff');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports")
            ->assertForbidden();
    }

    public function test_operational_report_role_sees_limited_financial_sections(): void
    {
        [$tenant, $user] = $this->workspace('restaurant-manager');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports")
            ->assertOk()
            ->assertSee('Reports')
            ->assertSee('Payments by Method')
            ->assertDontSee('Requires <code>reports.financial.view</code>');
    }

    public function test_report_shows_daily_trend_and_previous_period_comparison(): void
    {
        $this->travelTo('2026-11-23 12:00:00');

        [$tenant, $user, $branch] = $this->workspace('owner');

        $this->createOrder($tenant, $branch, [
            'order_number' => 'ORD-CURRENT-TREND',
            'created_at' => '2026-11-10 10:00:00',
            'updated_at' => '2026-11-10 10:00:00',
            'subtotal' => '15000.00',
            'grand_total' => '15000.00',
        ]);

        $this->createOrder($tenant, $branch, [
            'order_number' => 'ORD-PREVIOUS-TREND',
            'created_at' => '2026-10-10 10:00:00',
            'updated_at' => '2026-10-10 10:00:00',
            'subtotal' => '10000.00',
            'grand_total' => '10000.00',
        ]);

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports?from=2026-11-01&to=2026-11-30")
            ->assertOk()
            ->assertSee('Sales Trend')
            ->assertSee('2026-11-10')
            ->assertSee('vs previous period: +50.0%')
            ->assertSee('15,000.00')
            ->assertSee('10,000.00');

        $this->travelBack();
    }

    public function test_owner_can_export_summary_report_as_csv(): void
    {
        [$tenant, $user, $branch] = $this->workspace('owner');

        $this->createOrder($tenant, $branch, [
            'created_at' => '2026-11-10 10:00:00',
            'updated_at' => '2026-11-10 10:00:00',
            'subtotal' => '15000.00',
            'grand_total' => '15000.00',
        ]);

        $response = $this->actingAs($user)
            ->get("/{$tenant->slug}/reports/export.csv?from=2026-11-01&to=2026-11-30&type=summary");

        $this->assertSame(200, $response->getStatusCode());
        $response->assertDownload('report-summary-2026-11-01-2026-11-30.csv');

        $content = $response->streamedContent();

        $this->assertStringContainsString('"Period","Dates","Orders","Gross Sales"', $content);
        $this->assertStringContainsString('"Current period","2026-11-01 to 2026-11-30","1","15000.00"', $content);
        $this->assertStringContainsString('"Previous period"', $content);
    }

    public function test_item_export_neutralizes_spreadsheet_formulas(): void
    {
        [$tenant, $user, $branch] = $this->workspace('owner');

        $order = $this->createOrder($tenant, $branch, [
            'created_at' => '2026-11-10 10:00:00',
            'updated_at' => '2026-11-10 10:00:00',
        ]);

        OrderItem::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'item_name' => '=HYPERLINK("http://example.test","click")',
            'quantity' => 2,
            'unit_price' => '7500.00',
            'modifier_total' => '0.00',
            'discount_total' => '0.00',
            'tax_total' => '0.00',
            'line_total' => '15000.00',
            'currency' => 'TZS',
            'kitchen_status' => 'ready',
            'sort_order' => 0,
        ]);

        $response = $this->actingAs($user)
            ->get("/{$tenant->slug}/reports/export.csv?from=2026-11-01&to=2026-11-30&type=items");

        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString('"Item","Quantity","Revenue"', $content);
        $this->assertStringContainsString('"\'=HYPERLINK(""http://example.test"",""click"")"', $content);
        $this->assertStringNotContainsString('"=HYPERLINK', $content);
    }

    public function test_report_export_respects_permission_checks(): void
    {
        [$tenant, $user] = $this->workspace('kitchen-staff');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports/export.csv?type=summary")
            ->assertForbidden();
    }

    public function test_payments_export_requires_financial_permission(): void
    {
        [$tenant, $user] = $this->workspace('branch-manager');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports/export.csv?type=payments")
            ->assertForbidden();
    }

    public function test_report_rejects_reversed_date_range(): void
    {
        [$tenant, $user] = $this->workspace('owner');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports?from=2026-11-30&to=2026-11-01")
            ->assertSessionHasErrors(['to' => 'The to field must be a date after or equal to from.']);
    }

    public function test_xlsx_export_downloads_with_excel_fake(): void
    {
        Excel::fake();
        [$tenant, $user] = $this->workspace('owner');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports/summary/export.xlsx?from=2026-11-01&to=2026-11-30")
            ->assertOk();

        Excel::assertDownloaded('report-summary-2026-11-01-2026-11-30.xlsx', function (ReportArrayExport $export): bool {
            $rows = $export->array();

            return $export->headings() === ['Period', 'Dates', 'Orders', 'Gross Sales', 'Average Order Value', 'Completed', 'Cancelled / Rejected']
                && isset($rows[0][0], $rows[0][3])
                && $rows[0][0] === 'Current period';
        });
    }

    public function test_pdf_export_returns_pdf_response(): void
    {
        [$tenant, $user] = $this->workspace('owner');

        $response = $this->actingAs($user)
            ->get("/{$tenant->slug}/reports/summary/export.pdf?from=2026-11-01&to=2026-11-30");

        $response->assertOk();
        $content = $response->baseResponse instanceof StreamedResponse
            ? $response->streamedContent()
            : $response->content();
        $this->assertStringStartsWith('%PDF', $content);
    }

    public function test_export_writes_audit_log(): void
    {
        [$tenant, $user] = $this->workspace('owner');

        $this->actingAs($user)
            ->get("/{$tenant->slug}/reports/export.csv?from=2026-11-01&to=2026-11-30&type=summary")
            ->assertOk();

        $this->assertDatabaseHas('audit_logs', [
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'event' => 'report.exported',
        ]);

        $log = AuditLog::query()->where('event', 'report.exported')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('summary', $log->after_values['report'] ?? null);
        $this->assertSame('csv', $log->after_values['format'] ?? null);
        $this->assertSame('2026-11-01', $log->after_values['from'] ?? null);
        $this->assertSame('2026-11-30', $log->after_values['to'] ?? null);
    }

    public function test_categories_report_uses_category_snapshot_and_fallback(): void
    {
        [$tenant, $user, $branch] = $this->workspace('owner');
        $order = $this->createOrder($tenant, $branch, ['created_at' => '2026-11-10 10:00:00', 'updated_at' => '2026-11-10 10:00:00']);

        $itemA = OrderItem::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'item_name' => 'Old Item',
            'quantity' => 2,
            'unit_price' => '1000.00',
            'modifier_total' => '0.00',
            'discount_total' => '0.00',
            'tax_total' => '0.00',
            'line_total' => '2000.00',
            'currency' => 'TZS',
            'kitchen_status' => 'ready',
            'sort_order' => 0,
        ]);
        $itemA->forceFill(['category_name' => 'Drinks'])->save();

        $itemB = OrderItem::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'order_id' => $order->id,
            'item_name' => 'Unknown',
            'quantity' => 1,
            'unit_price' => '500.00',
            'modifier_total' => '0.00',
            'discount_total' => '0.00',
            'tax_total' => '0.00',
            'line_total' => '500.00',
            'currency' => 'TZS',
            'kitchen_status' => 'ready',
            'sort_order' => 1,
        ]);
        $itemB->forceFill(['category_name' => null])->save();

        $response = $this->actingAs($user)
            ->get("/{$tenant->slug}/reports/categories/export.csv?from=2026-11-01&to=2026-11-30");

        $content = $response->assertOk()->streamedContent();
        $this->assertStringContainsString('"Drinks"', $content);
        $this->assertStringContainsString('"Uncategorized"', $content);
    }

    public function test_cashiers_report_separates_placed_and_collected(): void
    {
        [$tenant, $owner, $branch] = $this->workspace('owner');
        $cashier = User::factory()->create(['name' => 'Cashier One']);
        $waiter = User::factory()->create(['name' => 'Waiter One']);

        $order = $this->createOrder($tenant, $branch, [
            'placed_by_user_id' => $waiter->id,
            'created_at' => '2026-11-10 10:00:00',
            'updated_at' => '2026-11-10 10:00:00',
            'grand_total' => '12000.00',
            'subtotal' => '12000.00',
        ]);

        Payment::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'order_id' => $order->id,
            'payment_number' => 'PAY-CASHIER-'.uniqid(),
            'amount' => '12000.00',
            'currency' => 'TZS',
            'status' => PaymentTransactionStatus::Succeeded->value,
            'payment_source' => 'cashier',
            'received_by_user_id' => $cashier->id,
            'confirmed_at' => '2026-11-10 10:05:00',
        ]);

        $content = $this->actingAs($owner)
            ->get("/{$tenant->slug}/reports/cashiers/export.csv?from=2026-11-01&to=2026-11-30")
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('"Waiter One","1","12000.00","0","0.00"', $content);
        $this->assertStringContainsString('"Cashier One","0","0.00","1","12000.00"', $content);
    }

    public function test_discounts_report_includes_reason_and_approver(): void
    {
        [$tenant, $owner, $branch] = $this->workspace('owner');
        $approver = User::factory()->create(['name' => 'Manager Approver']);

        $this->createOrder($tenant, $branch, [
            'order_number' => 'ORD-DISC-1',
            'discount_total' => '1500.00',
            'coupon_code' => 'SAVE10',
            'discount_reason' => 'Loyal customer',
            'discount_approved_by_user_id' => $approver->id,
            'created_at' => '2026-11-10 10:00:00',
            'updated_at' => '2026-11-10 10:00:00',
        ]);

        $content = $this->actingAs($owner)
            ->get("/{$tenant->slug}/reports/discounts/export.csv?from=2026-11-01&to=2026-11-30")
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('"ORD-DISC-1"', $content);
        $this->assertStringContainsString('"1500.00"', $content);
        $this->assertStringContainsString('"SAVE10"', $content);
        $this->assertStringContainsString('"Loyal customer"', $content);
        $this->assertStringContainsString('"Manager Approver"', $content);
    }

    public function test_cancelled_orders_report_includes_reason_and_actor(): void
    {
        [$tenant, $owner, $branch] = $this->workspace('owner');
        $actor = User::factory()->create(['name' => 'Cancel Actor']);

        $order = $this->createOrder($tenant, $branch, [
            'status' => OrderStatus::Cancelled->value,
            'cancelled_at' => '2026-11-10 11:00:00',
            'cancellation_reason' => 'Customer left',
            'created_at' => '2026-11-10 10:00:00',
            'updated_at' => '2026-11-10 11:00:00',
        ]);

        OrderStatusHistory::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'order_id' => $order->id,
            'from_status' => OrderStatus::Pending->value,
            'to_status' => OrderStatus::Cancelled->value,
            'changed_by_user_id' => $actor->id,
            'change_source' => 'staff',
            'reason' => 'Customer left',
            'created_at' => '2026-11-10 11:00:00',
        ]);

        $content = $this->actingAs($owner)
            ->get("/{$tenant->slug}/reports/cancelled_orders/export.csv?from=2026-11-01&to=2026-11-30")
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('"Cancelled"', $content);
        $this->assertStringContainsString('"Customer left"', $content);
        $this->assertStringContainsString('"Cancel Actor"', $content);
    }

    public function test_refunds_report_uses_successful_refunds_and_payment_method(): void
    {
        [$tenant, $owner, $branch] = $this->workspace('owner');
        $order = $this->createOrder($tenant, $branch, ['created_at' => '2026-11-10 10:00:00', 'updated_at' => '2026-11-10 10:00:00']);

        $payment = Payment::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'order_id' => $order->id,
            'payment_number' => 'PAY-REF-'.uniqid(),
            'amount' => '10000.00',
            'currency' => 'TZS',
            'status' => PaymentTransactionStatus::Succeeded->value,
            'provider' => 'cash',
            'payment_source' => 'cashier',
            'received_by_user_id' => $owner->id,
            'confirmed_at' => '2026-11-10 10:05:00',
        ]);

        Refund::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'payment_id' => $payment->id,
            'order_id' => $order->id,
            'refund_number' => 'REF-001',
            'amount' => '2500.00',
            'currency' => 'TZS',
            'status' => RefundStatus::Succeeded->value,
            'reason' => 'Overcharge',
            'requested_by_user_id' => $owner->id,
            'processed_at' => '2026-11-10 12:00:00',
        ]);

        $content = $this->actingAs($owner)
            ->get("/{$tenant->slug}/reports/refunds/export.csv?from=2026-11-01&to=2026-11-30")
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('"REF-001"', $content);
        $this->assertStringContainsString('"2500.00"', $content);
        $this->assertStringContainsString('"Overcharge"', $content);
    }

    public function test_shifts_report_includes_variance_and_totals(): void
    {
        [$tenant, $owner, $branch] = $this->workspace('owner');

        CashierShift::withoutGlobalScope(TenantScope::class)->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'user_id' => $owner->id,
            'opened_by' => $owner->id,
            'closed_by' => $owner->id,
            'shift_number' => 'SHIFT-001',
            'status' => CashierShiftStatus::Closed->value,
            'opening_cash' => '1000.00',
            'expected_cash' => '2000.00',
            'counted_cash' => '1900.00',
            'variance' => '-100.00',
            'opened_at' => '2026-11-10 08:00:00',
            'closed_at' => '2026-11-10 16:00:00',
        ]);

        $content = $this->actingAs($owner)
            ->get("/{$tenant->slug}/reports/shifts/export.csv?from=2026-11-01&to=2026-11-30")
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('"SHIFT-001"', $content);
        $this->assertStringContainsString('"2000.00"', $content);
        $this->assertTrue(str_contains($content, '"-100.00"') || str_contains($content, '"\'-100.00"'));
    }

    public function test_legacy_export_csv_route_still_works(): void
    {
        [$tenant, $owner] = $this->workspace('owner');

        $this->actingAs($owner)
            ->get("/{$tenant->slug}/reports/export.csv?type=summary&from=2026-11-01&to=2026-11-30")
            ->assertOk()
            ->assertDownload('report-summary-2026-11-01-2026-11-30.csv');
    }
}
