<?php

namespace App\Support\Orders;

use App\Enums\CouponType;
use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class DiscountService
{
    public function __construct(protected TenantContext $context) {}

    /**
     * @param  array{discount_type?:?string,discount_value?:mixed,discount_reason?:?string,discount_approved_by_user_id?:mixed,coupon_code?:?string}  $payload
     * @return array{discount_type:?string,discount_value:?string,discount_total:float,discount_reason:?string,discount_approved_by_user_id:?int,discount_approved_at:?Carbon,coupon:?Coupon,coupon_id:?int,coupon_code:?string}
     */
    public function resolve(Tenant $tenant, Branch $branch, float $subtotal, array $payload, float $additionalDiscount = 0.0): array
    {
        $rawType = $payload['discount_type'] ?? null;
        $type = $this->normalizeType($rawType);
        $value = $this->normalizeValue($payload['discount_value'] ?? null);

        if ($rawType !== null && $rawType !== '' && $type === null) {
            throw ValidationException::withMessages([
                'discount_type' => 'Invalid discount type.',
            ]);
        }
        $reason = trim((string) ($payload['discount_reason'] ?? ''));
        $couponCode = trim((string) ($payload['coupon_code'] ?? ''));
        $approverId = $this->normalizeApproverId($payload['discount_approved_by_user_id'] ?? null);

        $hasManualDiscount = $type !== null && $value > 0;
        $hasCoupon = $couponCode !== '';

        if (! $hasManualDiscount && ! $hasCoupon) {
            return $this->emptyResult();
        }

        $this->assertApplyPermission();
        $this->assertReason($reason);

        if ($hasManualDiscount && $hasCoupon) {
            throw ValidationException::withMessages([
                'coupon_code' => 'A coupon cannot be combined with a manual discount.',
            ]);
        }

        $coupon = $hasCoupon ? $this->resolveCoupon($tenant, $branch, $couponCode, $subtotal) : null;

        if ($coupon) {
            $type = $coupon->type->value;
            $value = (float) $coupon->value;
        }

        if ($type === null || $value <= 0) {
            throw ValidationException::withMessages([
                'discount_value' => 'Enter a discount amount greater than zero.',
            ]);
        }

        if ($type === CouponType::Percent->value && $value > 100) {
            throw ValidationException::withMessages([
                'discount_value' => 'A percentage discount cannot exceed 100%.',
            ]);
        }

        $discountTotal = $type === CouponType::Percent->value
            ? $subtotal * $value / 100
            : $value;
        $discountTotal = round(max(0.0, min($subtotal, $discountTotal)), 2);

        $approvedAt = null;
        $approvalValue = $type === CouponType::Percent->value ? $value : $value + $additionalDiscount;
        if ($this->requiresApproval($type, $approvalValue)) {
            $this->requireApproval($tenant, $approverId);
            $approvedAt = now();
        }

        return [
            'discount_type' => $type,
            'discount_value' => number_format($value, 2, '.', ''),
            'discount_total' => $discountTotal,
            'discount_reason' => $reason,
            'discount_approved_by_user_id' => $approverId,
            'discount_approved_at' => $approvedAt,
            'coupon' => $coupon,
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
        ];
    }

    /**
     * @param  array{discount_reason?:?string,discount_approved_by_user_id?:mixed,coupon_code?:?string}  $payload
     * @return array{approved_by:?int,approved_at:?Carbon}
     */
    public function assertLineDiscountsAllowed(Tenant $tenant, array $payload, float $lineDiscountTotal): array
    {
        if ($lineDiscountTotal <= 0) {
            return ['approved_by' => null, 'approved_at' => null];
        }

        $this->assertApplyPermission();
        $this->assertReason(trim((string) ($payload['discount_reason'] ?? '')));

        if (trim((string) ($payload['coupon_code'] ?? '')) !== '') {
            throw ValidationException::withMessages([
                'coupon_code' => 'A coupon cannot be combined with a manual discount.',
            ]);
        }

        $approverId = $this->normalizeApproverId($payload['discount_approved_by_user_id'] ?? null);
        if ($lineDiscountTotal <= (float) config('discounts.max_without_approval.fixed', INF)) {
            return ['approved_by' => null, 'approved_at' => null];
        }

        $this->requireApproval($tenant, $approverId);

        return ['approved_by' => $approverId, 'approved_at' => now()];
    }

    public function consumeCoupon(?Coupon $coupon): void
    {
        if ($coupon === null) {
            return;
        }

        $fresh = Coupon::withoutGlobalScope(TenantScope::class)
            ->whereKey($coupon->id)
            ->lockForUpdate()
            ->first();

        if (! $fresh || ($fresh->usage_limit !== null && $fresh->usage_count >= $fresh->usage_limit)) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon has reached its usage limit.',
            ]);
        }

        $fresh->increment('usage_count');
    }

    protected function resolveCoupon(Tenant $tenant, Branch $branch, string $code, float $subtotal): Coupon
    {
        $coupon = Coupon::query()
            ->where('tenant_id', $tenant->id)
            ->whereRaw('UPPER(code) = ?', [mb_strtoupper($code)])
            ->first();

        if (! $coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon code is not valid.',
            ]);
        }

        if ($coupon->branch_id !== null && $coupon->branch_id !== $branch->id) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon is not valid for the selected branch.',
            ]);
        }

        if (($coupon->starts_at && $coupon->starts_at->isAfter(now()))
            || ($coupon->ends_at && $coupon->ends_at->isBefore(now()))) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon is not active yet or has expired.',
            ]);
        }

        if ($coupon->usage_limit !== null && $coupon->usage_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon has reached its usage limit.',
            ]);
        }

        if ($subtotal < (float) $coupon->min_order_value) {
            throw ValidationException::withMessages([
                'coupon_code' => 'The order does not meet the minimum value for this coupon.',
            ]);
        }

        if ($coupon->value === null || (float) $coupon->value <= 0) {
            throw ValidationException::withMessages([
                'coupon_code' => 'This coupon is not configured correctly.',
            ]);
        }

        return $coupon;
    }

    protected function assertApplyPermission(): void
    {
        if (! $this->context->can('discounts.apply')) {
            throw ValidationException::withMessages([
                'discount_value' => 'You do not have permission to apply discounts.',
            ]);
        }
    }

    protected function assertReason(string $reason): void
    {
        if (config('discounts.require_reason', true) && $reason === '') {
            throw ValidationException::withMessages([
                'discount_reason' => 'A discount reason is required.',
            ]);
        }
    }

    protected function requireApproval(Tenant $tenant, ?int $approverId): void
    {
        if (! $this->context->can('discounts.approve')) {
            throw ValidationException::withMessages([
                'discount_approved_by_user_id' => 'This discount requires approval permission.',
            ]);
        }

        if ($approverId === null || ! $this->approverCanApprove($tenant, $approverId)) {
            throw ValidationException::withMessages([
                'discount_approved_by_user_id' => 'Select an approver for this discount.',
            ]);
        }
    }

    protected function requiresApproval(string $type, float $value): bool
    {
        $threshold = (float) config("discounts.max_without_approval.{$type}", INF);

        return $value > $threshold;
    }

    protected function approverCanApprove(Tenant $tenant, int $approverId): bool
    {
        $membership = TenantMembership::query()
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $approverId)
            ->active()
            ->first();

        return $membership?->hasPermission('discounts.approve') ?? false;
    }

    protected function normalizeType(mixed $type): ?string
    {
        if (! is_string($type) || $type === '') {
            return null;
        }

        return in_array($type, [CouponType::Fixed->value, CouponType::Percent->value], true) ? $type : null;
    }

    protected function normalizeValue(mixed $value): float
    {
        return is_numeric($value) ? max(0.0, (float) $value) : 0.0;
    }

    protected function normalizeApproverId(mixed $approverId): ?int
    {
        return is_numeric($approverId) && (int) $approverId > 0 ? (int) $approverId : null;
    }

    /**
     * @return array{discount_type:?string,discount_value:?string,discount_total:float,discount_reason:?string,discount_approved_by_user_id:?int,discount_approved_at:?Carbon,coupon:?Coupon,coupon_id:?int,coupon_code:?string}
     */
    protected function emptyResult(): array
    {
        return [
            'discount_type' => null,
            'discount_value' => null,
            'discount_total' => 0.0,
            'discount_reason' => null,
            'discount_approved_by_user_id' => null,
            'discount_approved_at' => null,
            'coupon' => null,
            'coupon_id' => null,
            'coupon_code' => null,
        ];
    }
}
