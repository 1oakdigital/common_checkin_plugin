<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Check-in
    |--------------------------------------------------------------------------
    |
    | Base URL of common_checkin, e.g. https://checkin.dev.gleenetmedia.com.
    | CommonCheckinMiddleware asks GET {url}/api/v1/checkin/{ip} whether the
    | request's IP address is checked in. Without a URL the middleware lets
    | every request through (e.g. local development).
    |
    */

    'url' => env('COMMON_CHECKIN_URL'),

    /*
    |--------------------------------------------------------------------------
    | Where it runs
    |--------------------------------------------------------------------------
    |
    | "group": the middleware group the middleware is put first in, so every
    | route of it is checked (after the global middleware, TrustProxies among
    | them, so the request's IP is the visitor's). "web" by default; empty
    | puts it nowhere, for apps that add it to routes themselves.
    |
    | "except": paths it lets through without asking, as for $request->is()
    | (e.g. "payments/notification", "webhooks/*"): callbacks from other
    | servers, which never check in. Comma separated in the env.
    |
    */

    'group' => env('COMMON_CHECKIN_GROUP', 'web'),

    'except' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('COMMON_CHECKIN_EXCEPT', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | When the IP is not checked in
    |--------------------------------------------------------------------------
    |
    | The name of the route a browser that is not checked in is redirected to.
    | The app defines that route (e.g. a page explaining how to check in, or a
    | redirect to common_checkin's /checkin); while it does not, the request is
    | refused with 403. Requests that expect JSON always get 403. A route may
    | name another one: ->middleware('common-checkin:some.route').
    |
    */

    'failed_route' => env('COMMON_CHECKIN_FAILED_ROUTE', 'common_checkin.failed'),

    /*
    |--------------------------------------------------------------------------
    | Ignored environments
    |--------------------------------------------------------------------------
    |
    | The app environments (APP_ENV) in which the middleware lets every request
    | through, comma separated.
    |
    */

    'ignored_environments' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('COMMON_CHECKIN_IGNORED_ENVIRONMENTS', 'production,local')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Application handle
    |--------------------------------------------------------------------------
    |
    | How this app names itself to common_checkin (?app=), shown on its
    | dashboard: APP_HANDLE, or APP_NAME and APP_ENV in kebab case, e.g.
    | "Dating Tools" on dev is "dating-tools-dev".
    |
    */

    'handle' => env('APP_HANDLE') ?: Str::slug(env('APP_NAME', 'laravel') . ' ' . env('APP_ENV', 'production')),

    /*
    |--------------------------------------------------------------------------
    | Caching and HTTP
    |--------------------------------------------------------------------------
    |
    | A checked-in IP is remembered for "cache_seconds" (in the "cache_store",
    | the default store when null), so not every request asks. An IP that is
    | not checked in is never remembered: it gets in as soon as it checks in.
    |
    | When common_checkin cannot be reached or answers anything but 200/404,
    | the request is refused, unless "fail_open" is true.
    |
    */

    'cache_seconds' => (int) env('COMMON_CHECKIN_CACHE_SECONDS', 60),

    'cache_store' => env('COMMON_CHECKIN_CACHE_STORE'),

    'timeout' => (int) env('COMMON_CHECKIN_TIMEOUT', 3),

    'fail_open' => (bool) env('COMMON_CHECKIN_FAIL_OPEN', false),

];
