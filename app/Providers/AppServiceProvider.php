<?php

namespace App\Providers;

use App\Models\User;
use CmsMulti\FilamentClearCache\FilamentClearCachePlugin;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Browsershot\Browsershot;
use Spatie\Health\Checks\Checks\DebugModeCheck;
use Spatie\Health\Checks\Checks\EnvironmentCheck;
use Spatie\Health\Checks\Checks\OptimizedAppCheck;
use Spatie\Health\Facades\Health;
use CmsMulti\FilamentClearCache\Facades\FilamentClearCache;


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
        Gate::define('viewPulse', fn(User $user) => in_array($user->email, [
            'lisacantik@testing.com',
        ]));

        Health::checks([
            OptimizedAppCheck::new(),
            DebugModeCheck::new(),
            EnvironmentCheck::new(),
        ]);

        FilamentClearCache::addCommand('page-cache:clear');
    }
}
