<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Tenant;
use App\Support\Payments\PaymentService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function store(Request $request, Tenant $tenant, Order $order, TenantContext $context, PaymentService $payments): RedirectResponse
    {
        $this->authorizePermission('payments.record');

        $data = $request->validate([
            'payment_method_id' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'internal_reference' => ['nullable', 'string', 'max:100'],
        ]);

        $methodId = $data['payment_method_id'] ?? null;
        $method = null;
        if ($methodId) {
            $method = PaymentMethod::query()
                ->where('is_active', true)
                ->where(function ($q) use ($tenant) {
                    $q->whereNull('tenant_id')->orWhere('tenant_id', $tenant->id);
                })
                ->find($methodId);
            if (! $method) {
                throw ValidationException::withMessages(['payment_method_id' => 'Invalid payment method.']);
            }
            if ($method->requires_reference && blank($data['internal_reference'] ?? null)) {
                throw ValidationException::withMessages(['internal_reference' => 'A reference is required for this payment method.']);
            }
        }

        $payments->recordPayment($order, [
            'payment_method_id' => $method?->id,
            'amount' => $data['amount'],
            'internal_reference' => $data['internal_reference'] ?? null,
            'provider' => $method?->provider_code,
            'status' => 'succeeded',
            'payment_source' => 'cashier',
        ], $request->user());

        return redirect()
            ->route('orders.show', ['tenant' => $context->tenant()->slug, 'order' => $order->public_id])
            ->with('status', 'Payment recorded.');
    }

    public function refund(Request $request, Tenant $tenant, Order $order, Payment $payment, TenantContext $context, PaymentService $payments): RedirectResponse
    {
        $this->authorizePermission('payments.refund');

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        if ($payment->order_id !== $order->id) {
            abort(404);
        }

        $payments->recordRefund($payment, $data, $request->user());

        return redirect()
            ->route('orders.show', ['tenant' => $context->tenant()->slug, 'order' => $order->public_id])
            ->with('status', 'Refund recorded.');
    }
}
