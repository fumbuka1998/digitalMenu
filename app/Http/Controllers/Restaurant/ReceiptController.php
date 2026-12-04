<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Concerns\AuthorizesWorkspacePermissions;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Tenant;
use App\Support\Receipts\ReceiptService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    use AuthorizesWorkspacePermissions;

    public function issue(Request $request, Tenant $tenant, Order $order, TenantContext $context, ReceiptService $receipts): RedirectResponse
    {
        $this->authorizePermission('payments.record');

        $receipt = $receipts->issueForOrder($order, $request->user());

        return redirect()
            ->route('receipts.show', ['tenant' => $context->tenant()->slug, 'order' => $order->public_id])
            ->with('status', 'Receipt issued.');
    }

    public function show(Tenant $tenant, Order $order, TenantContext $context, ReceiptService $receipts): View
    {
        $this->authorizePermission('payments.view');

        $receipt = $receipts->forOrder($order);
        if (! $receipt) {
            abort(404, 'Receipt not issued yet.');
        }

        return view('restaurant.receipts.show', [
            'tenant' => $context->tenant(),
            'order' => $order->loadMissing(['items.modifiers', 'branch']),
            'receipt' => $receipt,
        ]);
    }
}
