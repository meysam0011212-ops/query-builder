<?php

namespace App\Providers;

use App\Models\Query;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('update-query', function (User $user, Query $query) {
            return $user->id === $query->user_id;
        });

        Gate::define('delete-query', function (User $user, Query $query) {
            return $user->id === $query->user_id;
        });
    }
}
