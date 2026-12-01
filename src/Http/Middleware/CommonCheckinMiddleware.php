<?php

namespace OneOakDigital\CommonCheckin\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Log;
use OneOakDigital\CommonCheckin\CommonCheckinClient;
use OneOakDigital\CommonCheckin\CommonCheckinException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets through only requests from an IP address checked in on common_checkin.
 * Any other request is redirected to the route named common-checkin.failed_route
 * (common_checkin.failed by default, defined by the app), or refused with 403
 * when the app has no such route or the request expects JSON.
 *
 * Use it as "common-checkin", or "common-checkin:route.name" to send this
 * route's refused requests somewhere else. Without common-checkin.url, or in an
 * environment of common-checkin.ignored_environments, it lets everything through.
 */
class CommonCheckinMiddleware
{
    public function __construct(
        private CommonCheckinClient $checkin,
        private Repository $config,
        private Router $router,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, ?string $failedRoute = null): Response
    {
        $failedRoute ??= (string) $this->config->get('common-checkin.failed_route');
        $hasFailedRoute = '' !== $failedRoute && $this->router->has($failedRoute);

        // The failed route itself stays reachable, or the browser would loop.
        if ($this->isIgnored() || $this->isExcepted($request) || ($hasFailedRoute && $request->routeIs($failedRoute))) {
            return $next($request);
        }

        if ($this->isCheckedIn($request)) {
            return $next($request);
        }

        if ( ! $hasFailedRoute || $request->expectsJson()) {
            abort(Response::HTTP_FORBIDDEN, 'This IP address is not checked in.');
        }

        return redirect()->route($failedRoute);
    }

    private function isCheckedIn(Request $request): bool
    {
        $ip = (string) $request->ip();
        try {
            return $this->checkin->isCheckedIn($ip, $this->config->get('common-checkin.handle') ?: null);
        } catch (CommonCheckinException $exception) {
            $failOpen = (bool) $this->config->get('common-checkin.fail_open');

            Log::warning('Check-in: ' . $exception->getMessage(), ['ip' => $ip, 'fail_open' => $failOpen]);

            return $failOpen;
        }
    }

    /**
     * A path of common-checkin.except.
     */
    private function isExcepted(Request $request): bool
    {
        $except = (array) $this->config->get('common-checkin.except', []);

        return [] !== $except && $request->is(...$except);
    }

    /**
     * No URL configured, or an ignored environment (common-checkin.ignored_environments).
     */
    private function isIgnored(): bool
    {
        $ignored = (array) $this->config->get('common-checkin.ignored_environments', []);

        return ! $this->checkin->isEnabled() || ([] !== $ignored && app()->environment($ignored));
    }
}
