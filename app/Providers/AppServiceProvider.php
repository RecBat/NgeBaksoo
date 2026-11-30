<?php

namespace App\Providers;

use App\Models\Admin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('access-seller', fn ($account) => $account instanceof Admin && $account->canAccessSeller());

        RateLimiter::for('seller-login', function (Request $request): array {
            $email = $request->input('email');
            $accountKey = is_string($email) ? hash('sha256', Str::lower(trim($email))) : 'invalid';

            return [
                Limit::perMinute(30)->by('seller-ip:'.$request->ip()),
                Limit::perMinute(6)->by('seller-account:'.$accountKey.'|'.$request->ip()),
            ];
        });
    }
}
