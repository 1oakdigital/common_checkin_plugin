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
 * Any other request is sent to common-checkin.failed_route (a route name, a
 * path or a URL), or refused with 403 when there is none or it expects JSON.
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
        if ($this->isIgnored() || $this->isExcepted($request) || $this->isCheckedIn($request)) {
            return $next($request);
        }

        $failedRoute ??= $this->config->get('common-checkin.failed_route');

        // The failed route itself must stay reachable, or the browser loops.
        if (is_string($failedRoute) && '' !== $failedRoute && $this->isFailedRoute($request, $failedRoute)) {
            return $next($request);
        }

        if ($request->expectsJson() || ! is_string($failedRoute) || '' === $failedRoute) {
            abort(Response::HTTP_FORBIDDEN, 'This IP address is not checked in.');
        }

        return redirect()->to($this->router->has($failedRoute) ? route($failedRoute) : $failedRoute);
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

    private function isFailedRoute(Request $request, string $failedRoute): bool
    {
        if ($this->router->has($failedRoute)) {
            return $request->routeIs($failedRoute);
        }

        $path = parse_url($failedRoute, PHP_URL_PATH);
        $host = parse_url($failedRoute, PHP_URL_HOST);

        return (null === $host || $host === $request->getHost())
            && mb_trim((string) $path, '/') === mb_trim($request->path(), '/');
    }
}
