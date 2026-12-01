# Common Check-in plugin

A Laravel 13 middleware, `common-checkin` (`CommonCheckinMiddleware`), that lets through only requests from
an IP address checked in on common_checkin (`common_checkin`, `GET /api/v1/checkin/{ip}`). People check in
by opening `https://checkin.<env>.gleenetmedia.com/checkin` and signing in with a listed Google account; the
check-in lasts 24 hours.

## Installation

```bash
composer require 1oakdigital/common_checkin_plugin
```

The service provider is auto-discovered and registers the `common-checkin` middleware alias. Protect routes
with it:

```php
Route::middleware('common-checkin')->group(function () {
    // ...
});

// This route's refused requests go somewhere else than COMMON_CHECKIN_FAILED_ROUTE:
Route::get('/reports')->uses(...)->middleware('common-checkin:reports.not-checked-in');
```

Or for every web request, in `bootstrap/app.php`:

```php
use OneOakDigital\CommonCheckin\Http\Middleware\CommonCheckinMiddleware;

->withMiddleware(function (Middleware $middleware): void {
    $middleware->web(append: [CommonCheckinMiddleware::class]);
})
```

And set in `.env`:

```dotenv
COMMON_CHECKIN_URL=https://checkin.dev.gleenetmedia.com   # prod: https://checkin.prod.gleenetmedia.com
COMMON_CHECKIN_FAILED_ROUTE=https://checkin.dev.gleenetmedia.com/checkin
# optional
APP_HANDLE=dating-tools                       # default: APP_NAME and APP_ENV in kebab case
COMMON_CHECKIN_IGNORED_ENVIRONMENTS=production,local
```

To protect a production app, leave `production` out of `COMMON_CHECKIN_IGNORED_ENVIRONMENTS` (e.g. `local`)
and point `COMMON_CHECKIN_URL` at `https://checkin.prod.gleenetmedia.com`.

| Key (`config/common-checkin.php`) | Env                            | Default | Notes |
|-----------------------------------|--------------------------------|---------|-------|
| `url`                             | `COMMON_CHECKIN_URL`           | -       | Base URL of common_checkin. **Without it the middleware lets everything through** (e.g. local development). |
| `failed_route`                    | `COMMON_CHECKIN_FAILED_ROUTE`  | -       | Where a browser that is not checked in goes: a route name, a path or a full URL. Without it, `403`. |
| `ignored_environments`            | `COMMON_CHECKIN_IGNORED_ENVIRONMENTS` | `production,local` | `APP_ENV`s in which every request is let through, comma separated. |
| `handle`                          | `APP_HANDLE`                   | `APP_NAME` + `APP_ENV`, kebab case | How the app names itself on common_checkin's dashboard (`?app=`), e.g. `Dating Tools` on `dev` is `dating-tools-dev`. |
| `cache_seconds`                   | `COMMON_CHECKIN_CACHE_SECONDS` | 60      | How long a checked-in IP is remembered. `0` asks on every request. |
| `cache_store`                     | `COMMON_CHECKIN_CACHE_STORE`   | default | The cache store it is remembered in. |
| `timeout`                         | `COMMON_CHECKIN_TIMEOUT`       | 3       | Seconds. |
| `fail_open`                       | `COMMON_CHECKIN_FAIL_OPEN`     | false   | Let requests through when common_checkin cannot be reached or answers anything but 200/404. |

Publish the config file with `php artisan vendor:publish --tag=common-checkin-config`.

## How it decides

1. No `COMMON_CHECKIN_URL`, or `APP_ENV` is one of the ignored environments (`production` and `local` by
   default): let through.
2. The request's IP (`$request->ip()`) was checked in within the last `cache_seconds`: let through.
3. Ask `GET {url}/api/v1/checkin/{ip}?app={handle}`: `200` lets through and is remembered; `404` is not checked in,
   and is never remembered, so an IP gets in as soon as it checks in.
4. Not checked in:
   - a request to the failed route itself is let through (so the route can sit behind the middleware without
     a redirect loop);
   - a request that expects JSON gets `403`;
   - otherwise a redirect to the failed route, or `403` when there is none.
5. common_checkin unreachable, or any other answer: logged as a warning, and treated as not checked in
   (or let through with `fail_open`).

## The client IP

The middleware checks `$request->ip()`. Behind a proxy or load balancer, make sure that is the visitor's
address: in the EKS apps nginx resolves it from ingress-nginx's `X-Real-IP` (`set_real_ip_from` /
`real_ip_header`). Do not trust `X-Forwarded-For` from anywhere, or a visitor can name any checked-in IP.

## Tests

```bash
composer install
usr/test   # PHPUnit
usr/lint   # Pint
```
