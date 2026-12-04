<?php

namespace App\Http\Controllers\PublicMenu;

use App\Http\Controllers\Controller;
use App\Support\Menu\PublicMenuBuilder;
use App\Support\Menu\PublicQrResolver;
use App\Support\Settings\RestaurantSettings;
use App\Support\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        protected PublicQrResolver $resolver,
        protected PublicMenuBuilder $menuBuilder,
    ) {}

    public function index(Request $request, string $token): View
    {
        $resolved = $this->resolver->resolve($token);
        [$lines, $totals] = $this->hydrateCart($request, $token, $resolved);

        return view('public.menu.cart', [
            'token' => $token,
            'tenant' => $resolved['tenant'],
            'branch' => $resolved['branch'],
            'table' => $resolved['table'],
            'lines' => $lines,
            'totals' => $totals,
            'settings' => RestaurantSettings::for($resolved['tenant'])->all(),
            'cartCount' => collect($request->session()->get(MenuController::cartKey($token), []))->sum('quantity'),
        ]);
    }

    public function add(Request $request, string $token): RedirectResponse
    {
        $resolved = $this->resolver->resolve($token);
        $tenant = $resolved['tenant'];
        $branch = $resolved['branch'];

        $data = $request->validate([
            'menu_item_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'note' => ['nullable', 'string', 'max:500'],
            'modifiers' => ['nullable', 'array'],
            'modifiers.*.group_id' => ['required', 'integer'],
            'modifiers.*.option_id' => ['nullable', 'integer'],
        ]);

        $item = $this->menuBuilder->findItem($tenant, $branch, (int) $data['menu_item_id']);
        if (! $item) {
            return back()->with('error', 'Item is not available.');
        }
        $effective = $this->menuBuilder->effectiveItem($item, $this->menuBuilder->availabilityFor($tenant, $branch, $item->id));
        if (! $effective['available']) {
            return back()->with('error', 'Item is currently unavailable.');
        }

        $quantity = (int) ($data['quantity'] ?? 1);
        $modifiers = collect($data['modifiers'] ?? [])
            ->filter(fn ($m) => ! empty($m['option_id']))
            ->map(fn ($m) => ['group_id' => (int) $m['group_id'], 'option_id' => (int) $m['option_id']])
            ->values()->all();

        // Validate required groups and selections
        try {
            $groups = $item->modifierGroups()
                ->withoutGlobalScope(TenantScope::class)
                ->where('modifier_groups.tenant_id', $tenant->id)
                ->where('is_active', true)
                ->get();
            $counts = [];
            foreach ($modifiers as $m) {
                $this->menuBuilder->resolveModifierSelection($tenant, $item, $m['group_id'], $m['option_id']);
                $counts[$m['group_id']] = ($counts[$m['group_id']] ?? 0) + 1;
            }
            foreach ($groups as $group) {
                $c = $counts[$group->id] ?? 0;
                if ($group->is_required && $c < max(1, (int) $group->min_select)) {
                    return back()->with('error', "Please select required options for {$group->name}.");
                }
                if ($c < (int) $group->min_select || $c > (int) $group->max_select) {
                    return back()->with('error', "Invalid selection count for {$group->name}.");
                }
            }
        } catch (\Throwable $e) {
            return back()->with('error', 'Invalid modifier selection.');
        }

        $key = MenuController::cartKey($token);
        $cart = $request->session()->get($key, []);

        $entry = [
            'line_id' => bin2hex(random_bytes(8)),
            'menu_item_id' => $item->id,
            'quantity' => $quantity,
            'note' => isset($data['note']) ? trim((string) $data['note']) : null,
            'modifiers' => $modifiers,
        ];
        $cart[] = $entry;
        $request->session()->put($key, $cart);

        return redirect()->route('public.menu.cart', ['token' => $token])->with('status', "{$item->name} added to cart.");
    }

    public function update(Request $request, string $token): RedirectResponse
    {
        $this->resolver->resolve($token);
        $data = $request->validate([
            'line_id' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $key = MenuController::cartKey($token);
        $cart = collect($request->session()->get($key, []))->map(function ($line) use ($data) {
            if ($line['line_id'] === $data['line_id']) {
                $line['quantity'] = (int) $data['quantity'];
            }

            return $line;
        })->values()->all();
        $request->session()->put($key, $cart);

        return redirect()->route('public.menu.cart', ['token' => $token]);
    }

    public function remove(Request $request, string $token): RedirectResponse
    {
        $this->resolver->resolve($token);
        $data = $request->validate(['line_id' => ['required', 'string']]);

        $key = MenuController::cartKey($token);
        $cart = collect($request->session()->get($key, []))
            ->reject(fn ($line) => $line['line_id'] === $data['line_id'])
            ->values()->all();
        $request->session()->put($key, $cart);

        return redirect()->route('public.menu.cart', ['token' => $token])->with('status', 'Item removed.');
    }

    public function clear(Request $request, string $token): RedirectResponse
    {
        $this->resolver->resolve($token);
        $request->session()->forget(MenuController::cartKey($token));

        return redirect()->route('public.menu.show', ['token' => $token])->with('status', 'Cart cleared.');
    }

    /**
     * @return array{0: array, 1: array}
     */
    protected function hydrateCart(Request $request, string $token, array $resolved): array
    {
        $tenant = $resolved['tenant'];
        $branch = $resolved['branch'];
        $cart = $request->session()->get(MenuController::cartKey($token), []);
        $settings = RestaurantSettings::for($tenant)->all();

        $lines = [];
        $changed = false;

        foreach ($cart as $entry) {
            $item = $this->menuBuilder->findItem($tenant, $branch, (int) $entry['menu_item_id']);
            if (! $item) {
                $changed = true;

                continue;
            }
            $effective = $this->menuBuilder->effectiveItem($item, $this->menuBuilder->availabilityFor($tenant, $branch, $item->id));
            $selections = [];
            $modTotal = 0.0;
            foreach (($entry['modifiers'] ?? []) as $m) {
                try {
                    $sel = $this->menuBuilder->resolveModifierSelection($tenant, $item, (int) $m['group_id'], (int) $m['option_id']);
                    $selections[] = $sel;
                    $modTotal += (float) $sel['option']->price_adjustment;
                } catch (\Throwable $e) {
                    $changed = true;
                }
            }
            $unit = (float) $effective['price'] + $modTotal;
            $qty = max(1, (int) ($entry['quantity'] ?? 1));
            $lines[] = [
                'line_id' => $entry['line_id'],
                'item' => $item,
                'quantity' => $qty,
                'note' => $entry['note'] ?? null,
                'selections' => $selections,
                'unit' => $unit,
                'line_total' => $unit * $qty,
                'available' => $effective['available'],
            ];
        }

        if ($changed) {
            // prune unavailable
            $request->session()->put(MenuController::cartKey($token), collect($cart)->filter(function ($entry) use ($tenant, $branch) {
                return (bool) $this->menuBuilder->findItem($tenant, $branch, (int) $entry['menu_item_id']);
            })->values()->all());
        }

        $subtotal = collect($lines)->sum('line_total');
        $tax = 0.0;
        $service = 0.0;
        if (! empty($settings['tax_enabled'])) {
            $rate = (float) ($settings['tax_rate'] ?? 0);
            $tax = $subtotal * $rate / 100;
            if (! empty($settings['tax_inclusive']) && $rate > 0) {
                $tax = $subtotal - ($subtotal / (1 + $rate / 100));
            }
        }
        if (! empty($settings['service_charge_enabled'])) {
            $service = $subtotal * ((float) ($settings['service_charge_rate'] ?? 0)) / 100;
        }
        $grand = $subtotal + $service;
        if (! empty($settings['tax_enabled']) && empty($settings['tax_inclusive'])) {
            $grand += $tax;
        }

        $totals = [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'service' => $service,
            'grand' => $grand,
        ];

        return [$lines, $totals];
    }
}
