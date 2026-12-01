<?php

namespace OneOakDigital\CommonCheckin\Tests;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use OneOakDigital\CommonCheckin\Http\Middleware\CommonCheckinMiddleware;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\Test;

class WebGroupTest extends TestCase
{
    #[Test]
    public function it_runs_first_in_the_web_group(): void
    {
        $web = $this->app->make(Kernel::class)->getMiddlewareGroups()['web'];

        $this->assertSame(CommonCheckinMiddleware::class, $web[0]);
        $this->assertSame(1, array_count_values($web)[CommonCheckinMiddleware::class]);
    }

    #[Test]
    public function it_answers_before_the_rest_of_the_web_group_runs(): void
    {
        Route::middleware('web')->get('/web-page', fn () => 'web page');
        Http::fakeSequence(self::CHECKIN_URL . '/*')->push([], 404)->push([], 200);

        // StartSession, later in the group, would have set the session cookie.
        $this->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->get('/web-page')
            ->assertRedirect(route('not-checked-in'))
            ->assertCookieMissing(config('session.cookie'));

        $this->withServerVariables(['REMOTE_ADDR' => self::IP])
            ->get('/web-page')
            ->assertOk()
            ->assertCookie(config('session.cookie'));
    }

    #[Test]
    public function every_web_route_is_checked(): void
    {
        Route::middleware('web')->get('/web-page', fn () => 'web page');
        Http::fake([self::CHECKIN_URL . '/*' => Http::response([], 404)]);

        $this->withServerVariables(['REMOTE_ADDR' => self::IP])->get('/web-page')->assertRedirect(route('not-checked-in'));
    }

    #[Test]
    public function an_excepted_path_is_not_checked(): void
    {
        config(['common-checkin.except' => ['payments/notification', 'webhooks/*']]);
        Route::middleware('web')->post('/webhooks/provider', fn () => 'ok');
        Route::middleware('web')->get('/payments/notification', fn () => 'ok');
        Http::fake();

        $this->withoutMiddleware(ValidateCsrfToken::class)
            ->post('/webhooks/provider')->assertOk();
        $this->get('/payments/notification')->assertOk();

        Http::assertNothingSent();
    }

    #[Test]
    #[DefineEnvironment('withoutGroup')]
    public function it_can_be_kept_out_of_every_group(): void
    {
        $this->assertNotContains(CommonCheckinMiddleware::class, $this->app->make(Kernel::class)->getMiddlewareGroups()['web']);
    }

    protected function withoutGroup($app): void
    {
        $app['config']->set('common-checkin.group', '');
    }
}
