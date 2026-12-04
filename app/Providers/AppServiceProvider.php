<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        Gate::before(fn ($user, string $ability): ?bool => $user->hasPermission($ability) ? true : null);
        RateLimiter::for('admin-enrollment', fn (Request $request) => Limit::perMinute(5)->by('admin-enrollment:'.($request->session()->get('admin.pending_user_id') ?? 'none').'|'.$request->ip()));
    }
}
