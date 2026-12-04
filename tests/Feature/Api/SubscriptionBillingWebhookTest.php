<?php

namespace Tests\Feature\Api;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionInvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTransactionStatus;
use App\Enums\SubscriptionTransactionType;
use App\Enums\TenantStatus;
use App\Models\Restaurant;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionTransaction;
use App\Models\Tenant;
use App\Support\Subscriptions\SubscriptionInvoiceService;
use App\Support\Subscriptions\SubscriptionService;
use App\Support\Tenancy\TenantScope;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Database\Seeders\SystemRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionBillingWebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->seed(SystemRoleSeeder::class);
        $this->seed(SubscriptionFeatureSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
    }

    private function tenantWithInvoice(bool $pastDue = false): array
    {
        $tenant = Tenant::factory()->create(['status' => TenantStatus::Active]);
        Restaurant::factory()->create(['tenant_id' => $tenant->id]);
        $plan = SubscriptionPlan::where('code', 'starter')->firstOrFail();

        $service = app(SubscriptionService::class);
        $subscription = $service->assign($tenant, [
            'plan_id' => $plan->id,
            'status' => $pastDue ? SubscriptionStatus::PastDue->value : SubscriptionStatus::Active->value,
            'billing_cycle' => BillingCycle::Monthly->value,
            'current_period_starts_at' => now()->subMonth()->toDateTimeString(),
            'current_period_ends_at' => now()->subDay()->toDateTimeString(),
            'grace_ends_at' => $pastDue ? now()->addDays(5)->toDateTimeString() : null,
        ]);

        $invoice = app(SubscriptionInvoiceService::class)->generateForCurrentSubscription($tenant, ['issue' => true]);

        return [$tenant, $subscription, $invoice];
    }

    public function test_webhook_requires_valid_token_when_enabled(): void
    {
        config([
            'subscriptions.billing_webhook.enabled' => true,
            'subscriptions.billing_webhook.token' => 'secret-token',
            'subscriptions.billing_webhook.header' => 'X-Billing-Webhook-Token',
        ]);

        $this->postJson('/api/billing/webhooks/subscription', [])
            ->assertStatus(401);

        $this->postJson('/api/billing/webhooks/subscription', [], ['X-Billing-Webhook-Token' => 'wrong'])
            ->assertStatus(401);

        $this->postJson('/api/billing/webhooks/subscription', ['provider_reference' => 'x'], ['X-Billing-Webhook-Token' => 'secret-token'])
            ->assertStatus(422);
    }

    public function test_webhook_can_create_succeeded_payment_settle_invoice_and_renew(): void
    {
        config([
            'subscriptions.billing_webhook.enabled' => true,
            'subscriptions.billing_webhook.token' => 'secret-token',
            'subscriptions.billing_webhook.header' => 'X-Billing-Webhook-Token',
        ]);

        [$tenant, $subscription, $invoice] = $this->tenantWithInvoice(true);

        $response = $this->postJson('/api/billing/webhooks/subscription', [
            'provider_reference' => 'GW-REF-100',
            'status' => 'succeeded',
            'amount' => '15000.00',
            'currency' => 'TZS',
            'payment_provider' => 'gateway',
            'invoice_public_id' => $invoice->public_id,
            'event_id' => 'evt-1',
        ], ['X-Billing-Webhook-Token' => 'secret-token']);

        $response->assertOk()->assertJson(['ok' => true, 'action' => 'created']);

        $txn = SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('provider_reference', 'GW-REF-100')
            ->firstOrFail();

        $this->assertSame(SubscriptionTransactionStatus::Succeeded->value, $txn->status->value);
        $this->assertSame(SubscriptionTransactionType::Charge->value, $txn->transaction_type->value);

        $invoice->refresh();
        $subscription->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame(SubscriptionStatus::Active->value, $subscription->status->value);
    }

    public function test_webhook_is_idempotent_for_existing_provider_reference(): void
    {
        config([
            'subscriptions.billing_webhook.enabled' => true,
            'subscriptions.billing_webhook.token' => 'secret-token',
            'subscriptions.billing_webhook.header' => 'X-Billing-Webhook-Token',
        ]);

        [$tenant, $subscription, $invoice] = $this->tenantWithInvoice(false);

        $payload = [
            'provider_reference' => 'GW-REF-200',
            'status' => 'succeeded',
            'amount' => '15000.00',
            'currency' => 'TZS',
            'invoice_public_id' => $invoice->public_id,
            'event_id' => 'evt-200',
        ];

        $this->postJson('/api/billing/webhooks/subscription', $payload, ['X-Billing-Webhook-Token' => 'secret-token'])
            ->assertOk()->assertJson(['action' => 'created']);

        $this->postJson('/api/billing/webhooks/subscription', $payload, ['X-Billing-Webhook-Token' => 'secret-token'])
            ->assertOk()->assertJson(['action' => 'noop']);

        $this->assertSame(1, SubscriptionTransaction::withoutGlobalScope(TenantScope::class)
            ->where('provider_reference', 'GW-REF-200')
            ->count());

        $invoice->refresh();
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
        $this->assertSame('15000.00', (string) $invoice->amount_paid);
    }

    public function test_webhook_can_update_existing_pending_transaction_to_succeeded(): void
    {
        config([
            'subscriptions.billing_webhook.enabled' => true,
            'subscriptions.billing_webhook.token' => 'secret-token',
            'subscriptions.billing_webhook.header' => 'X-Billing-Webhook-Token',
        ]);

        [$tenant, $subscription, $invoice] = $this->tenantWithInvoice(false);

        $txn = app(SubscriptionService::class)->recordTransaction($tenant, [
            'transaction_type' => SubscriptionTransactionType::Charge->value,
            'amount' => '15000.00',
            'status' => SubscriptionTransactionStatus::Pending->value,
            'provider_reference' => 'GW-REF-300',
            'metadata' => [
                'invoice_id' => $invoice->id,
                'invoice_public_id' => $invoice->public_id,
                'invoice_number' => $invoice->invoice_number,
            ],
        ]);

        $this->postJson('/api/billing/webhooks/subscription', [
            'provider_reference' => 'GW-REF-300',
            'status' => 'succeeded',
            'invoice_public_id' => $invoice->public_id,
        ], ['X-Billing-Webhook-Token' => 'secret-token'])->assertOk()->assertJson(['action' => 'updated']);

        $txn->refresh();
        $invoice->refresh();
        $this->assertSame(SubscriptionTransactionStatus::Succeeded->value, $txn->status->value);
        $this->assertSame(SubscriptionInvoiceStatus::Paid->value, $invoice->status->value);
    }
}
