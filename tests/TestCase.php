<?php

namespace OneOakDigital\CommonCheckin\Tests;

use Illuminate\Support\Facades\Route;
use OneOakDigital\CommonCheckin\CommonCheckinServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Base URL of common_checkin in the tests.
     */
    protected const string CHECKIN_URL = 'https://checkin.test';

    /**
     * The IP address the test requests come from.
     */
    protected const string IP = '203.0.113.25';

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [CommonCheckinServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
        $app['config']->set('cache.default', 'array');
        $app['config']->set('common-checkin.url', self::CHECKIN_URL . '/');
        $app['config']->set('common-checkin.failed_route', 'not-checked-in');
        $app['config']->set('common-checkin.handle', 'dating-tools-dev');
    }

    protected function defineRoutes($router): void
    {
        Route::get('/dev-app', fn () => 'the app')->middleware('common-checkin')->name('dev-app');
        Route::get('/other-app', fn () => 'other')->middleware('common-checkin:other-failed')->name('other-app');
        Route::get('/not-checked-in', fn () => 'please check in')->middleware('common-checkin')->name('not-checked-in');
        Route::get('/other-failed', fn () => 'other failed')->name('other-failed');
    }
}
