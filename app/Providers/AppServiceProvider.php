<?php

namespace App\Providers;

use App\Models\AppUser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        Password::defaults(function () {
            return Password::min(8)
                ->letters()
                ->numbers();
        });

        Gate::before(function ($user, string $ability) {
            if (! $user instanceof AppUser) {
                return null;
            }

            if ($user->role === 'admin' || $user->hasRole('admin')) {
                return true;
            }

            return null;
        });
    }
}
