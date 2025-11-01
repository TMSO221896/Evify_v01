<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Routing\Router;
use App\Http\Middleware\EnsureRole;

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
        // Register alias middleware 'role' so routes can use ->middleware('role:anfitrion')
        if ($this->app->bound('router')) {
            $router = $this->app->make('router');
            if ($router instanceof Router) {
                $router->aliasMiddleware('role', EnsureRole::class);
                // Alias the verified middleware (Laravel's EnsureEmailIsVerified)
                if (method_exists($router, 'aliasMiddleware')) {
                    $router->aliasMiddleware('verified', \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class);
                }
            }
        }
    }
}
