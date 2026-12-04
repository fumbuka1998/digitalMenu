<?php

namespace App\Support\Orders;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderCreated;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemModifier;
use App\Models\OrderStatusHistory;
use App\Models\Tenant;
use App\Support\Menu\PublicMenuBuilder;
use App\Support\Numbering\NumberSequenceService;
use App\Support\Settings\RestaurantSettings;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderPlacementService
{
    public function __construct(
        protected PublicMenuBuilder $menuBuilder,
        protected NumberSequenceService $numbers,
        protected DiscountService $discounts,
    ) {}

    /**
     * @param  array<int, array{menu_item_id:int,quantity:int,modifiers:array,note:?string}>  $cartItems
     * @return array{order: Order, tracking_token: string}
     */
    public function place(
        Tenant $tenant,
        Branch $branch,
        ?DiningTable $table,
        array $cartItems,
        array $payload,
        ?string $rawMenuToken = null,
        string $source = 'qr',
        ?int $placedByUserId = null,
        ?OrderStatus $initialStatus = null,
    ): array {
        if (empty($cartItems)) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $idempotencyKey = $payload['idempotency_key'] ?? null;
        if ($idempotencyKey) {
            $existing = Order::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                $tracking = $this->ensureTrackingToken($existing);

                return ['order' => $existing, 'tracking_token' => $tracking, 'duplicate' => true];
            }
        }

        $settings = RestaurantSettings::for($tenant)->all();

        return DB::transaction(function () use ($tenant, $branch, $table, $cartItems, $payload, $idempotencyKey, $settings, $source, $placedByUserId, $initialStatus) {
            if ($idempotencyKey) {
                $existing = Order::withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $tenant->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    $tracking = $this->ensureTrackingToken($existing);

                    return ['order' => $existing, 'tracking_token' => $tracking, 'duplicate' => true];
                }
            }

            $pricedLines = $this->priceLines($tenant, $branch, $cartItems, $payload);
            $lineDiscountTotal = collect($pricedLines)->sum(fn (array $line): float => (float) $line['discount_total']);
            $lineApproval = $this->discounts->assertLineDiscountsAllowed($tenant, $payload, (float) $lineDiscountTotal);
            $netSubtotal = collect($pricedLines)->sum(fn (array $line): float => (float) $line['line_total']);
            $discount = $this->discounts->resolve($tenant, $branch, $netSubtotal, $payload, (float) $lineDiscountTotal);

            if ($discount['discount_total'] <= 0 && $lineDiscountTotal > 0) {
                $discount['discount_reason'] = trim((string) ($payload['discount_reason'] ?? ''));
                $discount['discount_approved_by_user_id'] = $lineApproval['approved_by'];
                $discount['discount_approved_at'] = $lineApproval['approved_at'];
            }

            $this->distributeOrderDiscount($pricedLines, $discount['discount_total'], $netSubtotal);
            $totalDiscount = collect($pricedLines)->sum(fn (array $line): float => (float) $line['discount_total']);
            $totals = $this->calculateTotals($pricedLines, $settings, (float) $totalDiscount);

            $trackingToken = Str::random(40);
            $orderType = $table ? 'dine_in' : ($payload['order_type'] ?? 'takeaway');
            $status = $initialStatus ?? OrderStatus::Pending;

            $order = Order::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'restaurant_id' => $branch->restaurant_id,
                'dining_table_id' => $table?->id,
                'table_session_id' => $payload['table_session_id'] ?? null,
                'order_number' => $this->generateOrderNumber($tenant, $branch),
                'order_type' => $orderType,
                'source' => $source,
                'status' => $status->value,
                'payment_status' => PaymentStatus::Unpaid->value,
                'customer_name' => $payload['customer_name'] ?? null,
                'customer_phone' => $payload['customer_phone'] ?? null,
                'customer_note' => $payload['customer_note'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount_type' => $discount['discount_type'],
                'discount_value' => $discount['discount_value'],
                'discount_reason' => $discount['discount_reason'],
                'discount_approved_by_user_id' => $discount['discount_approved_by_user_id'],
                'discount_approved_at' => $discount['discount_approved_at'],
                'coupon_id' => $discount['coupon_id'],
                'coupon_code' => $discount['coupon_code'],
                'discount_total' => $totals['discount_total'],
                'tax_total' => $totals['tax_total'],
                'service_charge_total' => $totals['service_charge_total'],
                'delivery_fee' => 0,
                'grand_total' => $totals['grand_total'],
                'amount_paid' => 0,
                'amount_refunded' => 0,
                'balance_due' => $totals['grand_total'],
                'currency' => $tenant->default_currency ?? 'TZS',
                'placed_by_user_id' => $placedByUserId,
                'idempotency_key' => $idempotencyKey,
                'customer_tracking_hash' => hash('sha256', $trackingToken),
                'metadata' => $payload['metadata'] ?? null,
            ]);

            $this->discounts->consumeCoupon($discount['coupon']);

            foreach ($pricedLines as $index => $line) {
                $orderItem = OrderItem::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $tenant->id,
                    'order_id' => $order->id,
                    'menu_item_id' => $line['item']->id,
                    'item_name' => $line['item']->name,
                    'item_description' => $line['item']->description,
                    'sku_snapshot' => $line['item']->sku,
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'modifier_total' => $line['modifier_total'],
                    'discount_total' => $line['discount_total'],
                    'tax_total' => 0,
                    'line_total' => $line['line_total'],
                    'currency' => $tenant->default_currency ?? 'TZS',
                    'kitchen_status' => 'new',
                    'special_instructions' => $line['note'],
                    'sort_order' => $index,
                ]);

                foreach ($line['selections'] as $sel) {
                    OrderItemModifier::withoutGlobalScope(TenantScope::class)->create([
                        'tenant_id' => $tenant->id,
                        'order_item_id' => $orderItem->id,
                        'modifier_group_id' => $sel['group']->id,
                        'modifier_option_id' => $sel['option']->id,
                        'group_name' => $sel['group']->name,
                        'option_name' => $sel['option']->name,
                        'price_adjustment' => $sel['option']->price_adjustment,
                        'quantity' => 1,
                        'created_at' => now(),
                    ]);
                }
            }

            OrderStatusHistory::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenant->id,
                'branch_id' => $branch->id,
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => $status->value,
                'changed_by_user_id' => $placedByUserId,
                'change_source' => $source === 'qr' ? 'customer' : 'staff',
                'reason' => null,
                'created_at' => now(),
            ]);

            $order->load('items.modifiers');
            event(new OrderCreated($order));

            return ['order' => $order->fresh(['items.modifiers']), 'tracking_token' => $trackingToken, 'duplicate' => false];
        });
    }

    /**
     * @return array<int, array{item:mixed,quantity:int,unit_price:string,modifier_total:string,gross_line_total:string,discount_total:string,line_total:string,note:?string,selections:array}>
     */
    protected function priceLines(Tenant $tenant, Branch $branch, array $cartItems, array $payload = []): array
    {
        $lines = [];

        foreach ($cartItems as $index => $entry) {
            $item = $this->menuBuilder->findItem($tenant, $branch, (int) $entry['menu_item_id']);
            if (! $item) {
                throw ValidationException::withMessages(['cart' => 'One or more items are no longer available.']);
            }

            $override = $this->menuBuilder->availabilityFor($tenant, $branch, $item->id);
            $effective = $this->menuBuilder->effectiveItem($item, $override);
            if (! $effective['available']) {
                throw ValidationException::withMessages(['cart' => "{$item->name} is currently unavailable."]);
            }

            $quantity = max(1, (int) ($entry['quantity'] ?? 1));
            $selections = $this->resolveSelections($tenant, $item, $entry['modifiers'] ?? []);
            $modifierTotal = collect($selections)->sum(fn ($s) => (float) $s['option']->price_adjustment);
            $unitPrice = (float) $effective['price'];
            $grossLineTotal = ($unitPrice + $modifierTotal) * $quantity;
            $lineDiscount = $this->resolveLineDiscount($entry, $grossLineTotal, $index);

            $lines[] = [
                'item' => $item,
                'quantity' => $quantity,
                'unit_price' => $this->money($unitPrice),
                'modifier_total' => $this->money($modifierTotal),
                'gross_line_total' => $this->money($grossLineTotal),
                'discount_total' => $this->money($lineDiscount),
                'line_total' => $this->money(max(0.0, $grossLineTotal - $lineDiscount)),
                'note' => isset($entry['note']) ? trim((string) $entry['note']) : null,
                'selections' => $selections,
            ];
        }

        return $lines;
    }

    /**
     * @param  array<string,mixed>  $entry
     */
    protected function resolveLineDiscount(array $entry, float $grossLineTotal, int $index): float
    {
        $field = "cart.lines.{$index}.discount_total";
        $explicitTotal = $entry['discount_total'] ?? null;
        $type = $entry['discount_type'] ?? null;
        $value = $entry['discount_value'] ?? null;

        if ($explicitTotal !== null && ($type !== null || $value !== null)) {
            throw ValidationException::withMessages([
                $field => 'Use either a fixed line discount or a percent/fixed type, not both.',
            ]);
        }

        if ($explicitTotal !== null) {
            $discount = is_numeric($explicitTotal) ? (float) $explicitTotal : -1.0;
        } elseif ($type !== null) {
            if (! in_array($type, ['fixed', 'percent'], true)) {
                throw ValidationException::withMessages([$field => 'Invalid line discount type.']);
            }

            $rawValue = is_numeric($value) ? (float) $value : -1.0;
            $discount = $type === 'percent'
                ? $grossLineTotal * min(100.0, max(0.0, $rawValue)) / 100
                : $rawValue;
        } else {
            return 0.0;
        }

        if ($discount < 0) {
            throw ValidationException::withMessages([$field => 'Line discount cannot be negative.']);
        }

        return round(min($grossLineTotal, $discount), 2);
    }

    /**
     * @param  array<int, array{gross_line_total:string,discount_total:string,line_total:string}>  $lines
     */
    protected function distributeOrderDiscount(array &$lines, float $orderDiscount, float $netSubtotal): void
    {
        if ($orderDiscount <= 0 || $netSubtotal <= 0) {
            return;
        }

        $allocated = 0.0;
        $lastIndex = array_key_last($lines);

        foreach ($lines as $index => $line) {
            $available = (float) $line['line_total'];
            $share = $index === $lastIndex
                ? $orderDiscount - $allocated
                : round($orderDiscount * $available / $netSubtotal, 2);
            $share = round(max(0.0, min($available, $share)), 2);

            $discountTotal = round((float) $line['discount_total'] + $share, 2);
            $lines[$index]['discount_total'] = $this->money($discountTotal);
            $lines[$index]['line_total'] = $this->money(max(0.0, (float) $line['gross_line_total'] - $discountTotal));

            $allocated += $share;
        }
    }

    protected function resolveSelections(Tenant $tenant, $item, array $modifiers): array
    {
        $selections = [];
        $countsByGroup = [];

        foreach ($modifiers as $m) {
            if (empty($m['option_id'])) {
                continue;
            }
            $resolved = $this->menuBuilder->resolveModifierSelection(
                $tenant,
                $item,
                (int) $m['group_id'],
                (int) $m['option_id'],
            );
            $selections[] = $resolved;
            $gid = $resolved['group']->id;
            $countsByGroup[$gid] = ($countsByGroup[$gid] ?? 0) + 1;
        }

        $groups = $item->modifierGroups()
            ->withoutGlobalScope(TenantScope::class)
            ->where('modifier_groups.tenant_id', $tenant->id)
            ->where('is_active', true)
            ->get();

        foreach ($groups as $group) {
            $count = $countsByGroup[$group->id] ?? 0;
            if ($group->is_required && $count < max(1, (int) $group->min_select)) {
                throw ValidationException::withMessages(['cart' => "Please select required options for {$group->name}."]);
            }
            if ($count < (int) $group->min_select || $count > (int) $group->max_select) {
                throw ValidationException::withMessages(['cart' => "Invalid selection count for {$group->name}."]);
            }
        }

        return $selections;
    }

    /**
     * @param  array<int, array{gross_line_total:string,discount_total:string,line_total:string}>  $lines
     * @return array{subtotal:string,discount_total:string,tax_total:string,service_charge_total:string,grand_total:string}
     */
    protected function calculateTotals(array $lines, array $settings, float $discountTotal = 0): array
    {
        $subtotal = collect($lines)->sum(fn (array $line): float => (float) $line['gross_line_total']);
        $discountedSubtotal = max(0.0, $subtotal - $discountTotal);
        $tax = 0.0;
        $service = 0.0;

        if (! empty($settings['tax_enabled'])) {
            $rate = (float) ($settings['tax_rate'] ?? 0);
            $tax = $discountedSubtotal * $rate / 100;
            if (! empty($settings['tax_inclusive']) && $rate > 0) {
                $tax = $discountedSubtotal - ($discountedSubtotal / (1 + $rate / 100));
            }
        }

        if (! empty($settings['service_charge_enabled'])) {
            $rate = (float) ($settings['service_charge_rate'] ?? 0);
            $service = $discountedSubtotal * $rate / 100;
        }

        $grand = $discountedSubtotal + $service;
        if (! empty($settings['tax_enabled']) && empty($settings['tax_inclusive'])) {
            $grand += $tax;
        }

        return [
            'subtotal' => $this->money($subtotal),
            'discount_total' => $this->money($discountTotal),
            'tax_total' => $this->money($tax),
            'service_charge_total' => $this->money($service),
            'grand_total' => $this->money($grand),
        ];
    }

    protected function generateOrderNumber(Tenant $tenant, Branch $branch): string
    {
        $period = now()->format('Ymd');
        $prefix = ($branch->code ?: 'BR').'-'.now()->format('ymd');

        return $this->numbers->next($tenant->id, $branch->id, 'order', $period, $prefix);
    }

    protected function ensureTrackingToken(Order $order): string
    {
        if ($order->customer_tracking_hash) {
            // cannot recover raw; generate a new tracking token and update
        }
        $raw = Str::random(40);
        $order->forceFill(['customer_tracking_hash' => hash('sha256', $raw)])->save();

        return $raw;
    }

    protected function money(float $value): string
    {
        return number_format(round($value, 2), 2, '.', '');
    }
}
