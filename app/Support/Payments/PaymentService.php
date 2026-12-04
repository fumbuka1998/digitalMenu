<?php

namespace App\Support\Payments;

use App\Enums\PaymentStatus;
use App\Enums\PaymentTransactionStatus;
use App\Enums\RefundStatus;
use App\Models\CashierShift;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Support\Audit\AuditLogger;
use App\Support\Numbering\NumberSequenceService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected NumberSequenceService $numbers,
    ) {}

    /**
     * @param  array{payment_method_id?:int|null,amount:string|float|int,internal_reference?:?string,provider_transaction_id?:?string,status?:string,notes?:?string}  $data
     */
    public function recordPayment(Order $order, array $data, $user): Payment
    {
        return DB::transaction(function () use ($order, $data, $user) {
            $locked = Order::withoutGlobalScope(TenantScope::class)
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = $this->money((float) ($data['amount'] ?? 0));
            if ((float) $amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }

            $balance = (float) $locked->balance_due;
            if ((float) $amount - $balance > 0.00001) {
                throw ValidationException::withMessages(['amount' => 'Payment amount cannot exceed the order balance due.']);
            }

            $status = PaymentTransactionStatus::from($data['status'] ?? PaymentTransactionStatus::Succeeded->value);
            $shift = $this->resolveOpenShift($locked, $user);
            $period = now()->format('Ym');
            $prefix = 'PAY-'.$locked->branch_id.'-'.now()->format('ymd');
            $paymentNumber = $this->numbers->next($locked->tenant_id, $locked->branch_id, 'payment', $period, $prefix);

            $payment = Payment::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $locked->tenant_id,
                'branch_id' => $locked->branch_id,
                'order_id' => $locked->id,
                'cashier_shift_id' => $shift?->id,
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'payment_number' => $paymentNumber,
                'provider' => $data['provider'] ?? null,
                'provider_transaction_id' => $data['provider_transaction_id'] ?? null,
                'internal_reference' => $data['internal_reference'] ?? null,
                'amount' => $amount,
                'currency' => $locked->currency,
                'status' => $status->value,
                'payment_source' => $data['payment_source'] ?? 'cashier',
                'received_by_user_id' => $user?->id,
                'initiated_at' => now(),
                'confirmed_at' => $status === PaymentTransactionStatus::Succeeded ? now() : null,
                'failure_reason' => $data['failure_reason'] ?? null,
                'provider_metadata' => $data['provider_metadata'] ?? null,
            ]);

            $this->recalculateOrderPaymentState($locked, $status === PaymentTransactionStatus::Failed);
            AuditLogger::log(
                event: 'payment.recorded',
                entityType: Payment::class,
                entityId: (string) $payment->id,
                before: null,
                after: [
                    'order_id' => $locked->id,
                    'amount' => $payment->amount,
                    'status' => $payment->status->value,
                ],
                description: "Payment {$payment->payment_number} recorded",
            );

            return $payment->fresh(['paymentMethod', 'receivedBy']);
        });
    }

    /**
     * @param  array{amount:string|float|int,reason:string}  $data
     */
    public function recordRefund(Payment $payment, array $data, $user): Refund
    {
        return DB::transaction(function () use ($payment, $data, $user) {
            $lockedPayment = Payment::withoutGlobalScope(TenantScope::class)
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== PaymentTransactionStatus::Succeeded) {
                throw ValidationException::withMessages(['payment' => 'Only successful payments can be refunded.']);
            }

            $order = Order::withoutGlobalScope(TenantScope::class)
                ->whereKey($lockedPayment->order_id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = $this->money((float) ($data['amount'] ?? 0));
            if ((float) $amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Refund amount must be greater than zero.']);
            }

            $refundedSoFar = (float) Refund::withoutGlobalScope(TenantScope::class)
                ->where('payment_id', $lockedPayment->id)
                ->where('status', RefundStatus::Succeeded->value)
                ->sum('amount');
            $refundable = (float) $lockedPayment->amount - $refundedSoFar;
            if ((float) $amount - $refundable > 0.00001) {
                throw ValidationException::withMessages(['amount' => 'Refund amount exceeds refundable balance for this payment.']);
            }

            $reason = trim((string) ($data['reason'] ?? ''));
            if ($reason === '') {
                throw ValidationException::withMessages(['reason' => 'Refund reason is required.']);
            }

            $period = now()->format('Ym');
            $prefix = 'REF-'.$order->branch_id.'-'.now()->format('ymd');
            $refundNumber = $this->numbers->next($order->tenant_id, $order->branch_id, 'refund', $period, $prefix);

            $refund = Refund::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $order->tenant_id,
                'branch_id' => $order->branch_id,
                'payment_id' => $lockedPayment->id,
                'order_id' => $order->id,
                'refund_number' => $refundNumber,
                'amount' => $amount,
                'currency' => $lockedPayment->currency,
                'status' => RefundStatus::Succeeded->value,
                'reason' => $reason,
                'requested_by_user_id' => $user?->id,
                'approved_by_user_id' => $user?->id,
                'processed_at' => now(),
            ]);

            $this->recalculateOrderPaymentState($order, false);
            AuditLogger::log(
                event: 'payment.refunded',
                entityType: Refund::class,
                entityId: (string) $refund->id,
                before: null,
                after: [
                    'order_id' => $order->id,
                    'payment_id' => $lockedPayment->id,
                    'amount' => $refund->amount,
                ],
                description: "Refund {$refund->refund_number} recorded",
            );

            return $refund;
        });
    }

    public function recalculateOrderPaymentState(Order $order, bool $hadFailedAttempt = false): void
    {
        $order = Order::withoutGlobalScope(TenantScope::class)->whereKey($order->id)->lockForUpdate()->firstOrFail();

        $amountPaid = (string) Payment::withoutGlobalScope(TenantScope::class)
            ->where('order_id', $order->id)
            ->where('status', PaymentTransactionStatus::Succeeded->value)
            ->sum('amount');
        $amountRefunded = (string) Refund::withoutGlobalScope(TenantScope::class)
            ->where('order_id', $order->id)
            ->where('status', RefundStatus::Succeeded->value)
            ->sum('amount');

        $paid = (float) $amountPaid;
        $refunded = (float) $amountRefunded;
        $grand = (float) $order->grand_total;
        $net = $paid - $refunded;
        $balance = max(0.0, $grand - $net);

        if ($refunded > 0 && $net <= 0.00001) {
            $status = PaymentStatus::Refunded;
        } elseif ($refunded > 0) {
            $status = PaymentStatus::PartiallyRefunded;
        } elseif ($balance <= 0.00001 && $paid > 0) {
            $status = PaymentStatus::Paid;
        } elseif ($paid > 0.00001) {
            $status = PaymentStatus::PartiallyPaid;
        } elseif ($hadFailedAttempt) {
            $status = PaymentStatus::Failed;
        } else {
            $status = PaymentStatus::Unpaid;
        }

        $order->forceFill([
            'amount_paid' => $this->money($paid),
            'amount_refunded' => $this->money($refunded),
            'balance_due' => $this->money($balance),
            'payment_status' => $status->value,
        ])->save();
    }

    protected function resolveOpenShift(Order $order, $user): ?CashierShift
    {
        if (! $user) {
            return null;
        }

        return CashierShift::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $order->tenant_id)
            ->where('branch_id', $order->branch_id)
            ->where('user_id', $user->id)
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();
    }

    protected function money(float $value): string
    {
        return number_format(round($value, 2), 2, '.', '');
    }
}
