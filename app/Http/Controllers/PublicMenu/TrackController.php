<?php

namespace App\Http\Controllers\PublicMenu;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Tenancy\TenantScope;
use Illuminate\View\View;

class TrackController extends Controller
{
    public function show(string $tracking): View
    {
        $order = Order::withoutGlobalScope(TenantScope::class)
            ->with([
                'items' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
                'diningTable' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
                'branch' => fn ($q) => $q->withoutGlobalScope(TenantScope::class),
                'tenant',
            ])
            ->where('customer_tracking_hash', hash('sha256', $tracking))
            ->first();

        abort_unless($order, 404);

        return view('public.track.show', [
            'order' => $order,
            'tracking' => $tracking,
            'tenant' => $order->tenant,
            'branch' => $order->branch,
        ]);
    }
}
