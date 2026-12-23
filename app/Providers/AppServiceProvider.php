<?php

namespace App\Providers;

use App\Models\CafeTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Policies\CafeTablePolicy;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\UserPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(CafeTable::class, CafeTablePolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);

        Gate::define('view-owner-dashboard', fn (User $user) => $user->role === 'owner');
        Gate::define('view-reports', fn (User $user) => $user->role === 'owner');
        Gate::define('manage-users', fn (User $user) => $user->role === 'owner');
        Gate::define('manage-products', fn (User $user) => $user->role === 'owner');
        Gate::define('operate-pos', fn (User $user) => in_array($user->role, ['owner', 'cashier'], true));
        Gate::define('operate-kds', fn (User $user) => in_array($user->role, ['owner', 'cashier', 'kitchen'], true));
        Gate::define('operate-waiter', fn (User $user) => in_array($user->role, ['owner', 'waiter'], true));

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));

            return Limit::perMinute(5)->by($email . '|' . $request->ip());
        });

        RateLimiter::for('public-order', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('call-waiter', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
