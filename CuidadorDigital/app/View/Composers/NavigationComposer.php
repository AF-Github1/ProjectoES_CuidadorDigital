<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Location;
use App\Services\CartService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class NavigationComposer
{
    private CartService $cart;

    public function __construct(CartService $cart)
    {
        $this->cart = $cart;
    }

    public function compose(View $view): void
    {
        $navCategories = Cache::remember(
            'nav.categories',
            now()->addMinutes(10),
            fn () => Category::orderBy('name')->get()
        );

        $footerWarehouses = Cache::remember(
            'footer.warehouses',
            now()->addMinutes(10),
            fn () => Location::warehouses()->orderBy('name')->get()
        );

        $view->with([
            'navCategories' => $navCategories,
            'footerWarehouses' => $footerWarehouses,
            'cartCount' => $this->cart->count(),
        ]);
    }
}
