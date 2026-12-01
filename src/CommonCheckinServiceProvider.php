<?php

namespace OneOakDigital\CommonCheckin;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use OneOakDigital\CommonCheckin\Http\Middleware\CommonCheckinMiddleware;

/**
 * Registers CommonCheckinClient and the "common-checkin" middleware alias.
 */
class CommonCheckinServiceProvider extends ServiceProvider
{
    /**
     * The middleware alias: ->middleware('common-checkin').
     */
    public const string MIDDLEWARE = 'common-checkin';

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/common-checkin.php' => $this->app->configPath('common-checkin.php'),
            ], 'common-checkin-config');
        }

        $this->app->make(Router::class)->aliasMiddleware(self::MIDDLEWARE, CommonCheckinMiddleware::class);
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/common-checkin.php', 'common-checkin');

        $this->app->singleton(CommonCheckinClient::class);
    }
}
