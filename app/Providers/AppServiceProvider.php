<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Les droits ACS (config/acs.php) sont vérifiés côté serveur pour toute action.
        Gate::before(function (User $user, string $ability) {
            if (array_key_exists($ability, config('acs.abilities'))) {
                return $user->hasAbility($ability);
            }

            return null;
        });
    }
}
