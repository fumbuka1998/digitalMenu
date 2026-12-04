<?php

namespace App\Http\Controllers\PublicMenu;

use App\Http\Controllers\Controller;
use App\Support\Menu\PublicMenuBuilder;
use App\Support\Menu\PublicQrResolver;
use App\Support\Settings\RestaurantSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function __construct(
        protected PublicQrResolver $resolver,
        protected PublicMenuBuilder $menuBuilder,
    ) {}

    public function show(Request $request, string $token): View
    {
        $resolved = $this->resolver->resolve($token);
        $tenant = $resolved['tenant'];
        $branch = $resolved['branch'];
        $table = $resolved['table'];

        $menu = $this->menuBuilder->build($tenant, $branch);
        $settings = RestaurantSettings::for($tenant)->all();
        $cart = $request->session()->get($this->cartKey($token), []);

        return view('public.menu.show', [
            'token' => $token,
            'tenant' => $tenant,
            'branch' => $branch,
            'table' => $table,
            'categories' => $menu['categories'],
            'settings' => $settings,
            'cartCount' => collect($cart)->sum('quantity'),
        ]);
    }

    public static function cartKey(string $token): string
    {
        return 'public_cart_'.hash('sha256', $token);
    }
}
