<?php

namespace App\Http\Controllers\PublicMenu;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Menu\PublicQrResolver;
use App\Support\Orders\OrderPlacementService;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected PublicQrResolver $resolver,
        protected OrderPlacementService $placement,
    ) {}

    public function store(Request $request, string $token): RedirectResponse
    {
        $resolved = $this->resolver->resolve($token);
        $tenant = $resolved['tenant'];
        $branch = $resolved['branch'];
        $table = $resolved['table'];

        $data = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_note' => ['nullable', 'string', 'max:500'],
            'order_type' => ['nullable', 'in:dine_in,takeaway'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $key = MenuController::cartKey($token);
        $cart = $request->session()->get($key, []);

        try {
            $result = $this->placement->place($tenant, $branch, $table, $cart, $data, $token);
        } catch (ValidationException $e) {
            return redirect()->route('public.menu.cart', ['token' => $token])->withErrors($e->errors());
        }

        $request->session()->forget($key);
        $request->session()->put('public_tracking_'.$result['order']->public_id, $result['tracking_token']);

        return redirect()->route('public.menu.confirmation', [
            'token' => $token,
            'tracking' => $result['tracking_token'],
        ])->with('status', empty($result['duplicate']) ? 'Order placed successfully.' : 'Your order was already submitted.');
    }

    public function confirmation(Request $request, string $token, string $tracking): View
    {
        $resolved = $this->resolver->resolve($token);

        $order = Order::withoutGlobalScope(TenantScope::class)
            ->with([
                'items' => fn ($q) => $q->withoutGlobalScope(TenantScope::class)->with([
                    'modifiers' => fn ($mq) => $mq->withoutGlobalScope(TenantScope::class),
                ]),
                'diningTable' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
            ])
            ->where('tenant_id', $resolved['tenant']->id)
            ->where('customer_tracking_hash', hash('sha256', $tracking))
            ->first();

        abort_unless($order, 404);

        return view('public.menu.confirmation', [
            'token' => $token,
            'tenant' => $resolved['tenant'],
            'branch' => $resolved['branch'],
            'table' => $resolved['table'],
            'order' => $order,
            'tracking' => $tracking,
        ]);
    }
}
