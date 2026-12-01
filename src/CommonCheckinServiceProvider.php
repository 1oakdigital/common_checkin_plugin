<?php

namespace OneOakDigital\CommonCheckin;

use Illuminate\Contracts\Http\Kernel as HttpKernelContract;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use OneOakDigital\CommonCheckin\Http\Middleware\CommonCheckinMiddleware;

/**
 * Registers CommonCheckinClient, the "common-checkin" middleware alias, and
 * puts the middleware first in common-checkin.group ("web" by default).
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

        // After bootstrap/app.php's withMiddleware() (applied when the kernel is
        // resolved), so it ends up first in the group.
        $this->callAfterResolving(HttpKernelContract::class, function (HttpKernelContract $kernel): void {
            $group = (string) $this->app['config']->get('common-checkin.group');

            if ('' !== $group && $kernel instanceof HttpKernel && array_key_exists($group, $kernel->getMiddlewareGroups())) {
                $kernel->prependMiddlewareToGroup($group, CommonCheckinMiddleware::class);
            }
        });
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/common-checkin.php', 'common-checkin');

        $this->app->singleton(CommonCheckinClient::class);
    }
}
