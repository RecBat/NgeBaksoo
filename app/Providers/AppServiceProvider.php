<?php

namespace App\Providers;

use App\Services\Cart;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(
            ['menu.index', 'menu.show', 'cart.show', 'checkout.show', 'order.show'],
            fn ($view) => $view->with(
                'cartCount',
                (int) collect(app(Cart::class)->items())->sum('qty')
            )
        );
    }
}
