<?php

namespace App\Support\Receipts;

use App\Enums\ReceiptType;
use App\Models\Order;
use App\Models\Receipt;
use App\Support\Audit\AuditLogger;
use App\Support\Numbering\NumberSequenceService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;

class ReceiptService
{
    public function __construct(
        protected NumberSequenceService $numbers,
    ) {}

    public function issueForOrder(Order $order, $user): Receipt
    {
        return DB::transaction(function () use ($order, $user) {
            $locked = Order::withoutGlobalScope(TenantScope::class)
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with(['items.modifiers', 'branch', 'payments.paymentMethod'])
                ->firstOrFail();

            $existing = Receipt::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $locked->tenant_id)
                ->where('order_id', $locked->id)
                ->where('receipt_type', ReceiptType::Standard->value)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                AuditLogger::log(
                    event: 'receipt.reprinted',
                    entityType: Receipt::class,
                    entityId: (string) $existing->id,
                    before: null,
                    after: ['order_id' => $locked->id],
                    description: "Receipt {$existing->receipt_number} reprinted",
                );

                return $existing;
            }

            $period = now()->format('Ym');
            $prefix = 'RCT-'.$locked->branch_id.'-'.now()->format('ymd');
            $receiptNumber = $this->numbers->next($locked->tenant_id, $locked->branch_id, 'receipt', $period, $prefix);

            $snapshot = $this->buildSnapshot($locked);

            $receipt = Receipt::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $locked->tenant_id,
                'branch_id' => $locked->branch_id,
                'order_id' => $locked->id,
                'receipt_number' => $receiptNumber,
                'receipt_type' => ReceiptType::Standard->value,
                'content_snapshot' => $snapshot,
                'issued_by_user_id' => $user?->id,
                'issued_at' => now(),
                'created_at' => now(),
            ]);

            AuditLogger::log(
                event: 'receipt.issued',
                entityType: Receipt::class,
                entityId: (string) $receipt->id,
                before: null,
                after: ['order_id' => $locked->id],
                description: "Receipt {$receipt->receipt_number} issued",
            );

            return $receipt;
        });
    }

    public function forOrder(Order $order): ?Receipt
    {
        return Receipt::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $order->tenant_id)
            ->where('order_id', $order->id)
            ->where('receipt_type', ReceiptType::Standard->value)
            ->first();
    }

    protected function buildSnapshot(Order $order): array
    {
        $order->loadMissing(['items.modifiers', 'branch.restaurant', 'payments.paymentMethod']);

        return [
            'receipt_type' => 'standard',
            'non_fiscal_notice' => 'This is an operational receipt and not a TRA fiscal receipt.',
            'issued_at' => now()->toIso8601String(),
            'order_number' => $order->order_number,
            'order_type' => $order->order_type,
            'source' => $order->source,
            'currency' => $order->currency,
            'branch' => [
                'name' => $order->branch?->name,
                'address' => $order->branch?->address_line,
                'phone' => $order->branch?->phone,
            ],
            'restaurant' => [
                'name' => $order->branch?->restaurant?->name,
            ],
            'customer' => [
                'name' => $order->customer_name,
                'phone' => $order->customer_phone,
            ],
            'items' => $order->items->map(function ($item) {
                return [
                    'name' => $item->item_name,
                    'quantity' => (string) $item->quantity,
                    'unit_price' => (string) $item->unit_price,
                    'modifier_total' => (string) $item->modifier_total,
                    'line_total' => (string) $item->line_total,
                    'modifiers' => $item->modifiers->map(fn ($m) => [
                        'group' => $m->group_name,
                        'option' => $m->option_name,
                        'price_adjustment' => (string) $m->price_adjustment,
                    ])->values()->all(),
                    'note' => $item->special_instructions,
                ];
            })->values()->all(),
            'totals' => [
                'subtotal' => (string) $order->subtotal,
                'discount_total' => (string) $order->discount_total,
                'tax_total' => (string) $order->tax_total,
                'service_charge_total' => (string) $order->service_charge_total,
                'grand_total' => (string) $order->grand_total,
                'amount_paid' => (string) $order->amount_paid,
                'amount_refunded' => (string) $order->amount_refunded,
                'balance_due' => (string) $order->balance_due,
            ],
            'payments' => $order->payments->where('status', 'succeeded')->values()->map(fn ($p) => [
                'number' => $p->payment_number,
                'method' => $p->paymentMethod?->name ?? $p->provider ?? 'Payment',
                'amount' => (string) $p->amount,
                'reference' => $p->internal_reference ?? $p->provider_transaction_id,
                'confirmed_at' => optional($p->confirmed_at)->toIso8601String(),
            ])->all(),
        ];
    }
}
