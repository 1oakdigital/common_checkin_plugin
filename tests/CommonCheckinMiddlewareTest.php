<?php

namespace OneOakDigital\CommonCheckin\Tests;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;

class CommonCheckinMiddlewareTest extends TestCase
{
    #[Test]
    public function a_checked_in_ip_gets_through(): void
    {
        Http::fake([self::CHECKIN_URL . '/api/v1/checkin/*' => Http::response(['checked_in' => true], 200)]);

        $this->fromIp()->get('/dev-app')->assertOk()->assertSee('the app');

        Http::assertSent(fn (Request $request): bool => $request->url() === self::CHECKIN_URL . '/api/v1/checkin/' . self::IP . '?app=dating-tools-dev');
    }

    #[Test]
    public function an_ip_that_is_not_checked_in_goes_to_the_failed_route(): void
    {
        Http::fake([self::CHECKIN_URL . '/*' => Http::response(['checked_in' => false], 404)]);

        $this->fromIp()->get('/dev-app')->assertRedirect(route('not-checked-in'));
    }

    #[Test]
    public function the_failed_route_stays_reachable_even_behind_the_middleware(): void
    {
        Http::fake([self::CHECKIN_URL . '/*' => Http::response([], 404)]);

        $this->fromIp()->get('/not-checked-in')->assertOk()->assertSee('please check in');

        // Without asking: the failed page is not a check of the IP.
        Http::assertNothingSent();
    }

    #[Test]
    public function a_route_may_name_its_own_failed_route(): void
    {
        Http::fake([self::CHECKIN_URL . '/*' => Http::response([], 404)]);

        $this->fromIp()->get('/other-app')->assertRedirect(route('other-failed'));
    }

    #[Test]
    public function it_is_refused_while_the_app_has_no_failed_route(): void
    {
        config(['common-checkin.failed_route' => 'common_checkin.failed']);
        Http::fake([self::CHECKIN_URL . '/*' => Http::response([], 404)]);

        $this->fromIp()->get('/dev-app')->assertForbidden();
    }

    #[Test]
    public function without_a_failed_route_or_for_json_it_is_refused(): void
    {
        Http::fake([self::CHECKIN_URL . '/*' => Http::response([], 404)]);

        $this->fromIp()->getJson('/dev-app')->assertForbidden();

        config(['common-checkin.failed_route' => '']);
        $this->fromIp()->get('/dev-app')->assertForbidden();
    }

    #[Test]
    public function a_checked_in_ip_is_remembered_and_one_that_is_not_is_asked_again(): void
    {
        Http::fakeSequence(self::CHECKIN_URL . '/*')
            ->push([], 404)
            ->push([], 200);

        $this->fromIp()->get('/dev-app')->assertRedirect();
        $this->fromIp()->get('/dev-app')->assertOk();
        $this->fromIp()->get('/dev-app')->assertOk();

        Http::assertSentCount(2);

        $this->travel(61)->seconds();
        Http::fake([self::CHECKIN_URL . '/*' => Http::response([], 404)]);
        $this->fromIp()->get('/dev-app')->assertRedirect();
    }

    #[Test]
    public function it_fails_closed_when_check_in_cannot_be_reached(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $this->fromIp()->get('/dev-app')->assertRedirect(route('not-checked-in'));
    }

    #[Test]
    public function it_refuses_an_answer_that_is_not_200_or_404(): void
    {
        Http::fake([self::CHECKIN_URL . '/*' => Http::response('', 500)]);

        $this->fromIp()->get('/dev-app')->assertRedirect(route('not-checked-in'));
    }

    #[Test]
    public function it_may_fail_open(): void
    {
        config(['common-checkin.fail_open' => true]);
        Http::fake([self::CHECKIN_URL . '/*' => Http::response('', 503)]);

        $this->fromIp()->get('/dev-app')->assertOk();
    }

    #[Test]
    public function without_a_url_everything_gets_through(): void
    {
        config(['common-checkin.url' => null]);
        Http::fake();

        $this->fromIp()->get('/dev-app')->assertOk();

        Http::assertNothingSent();
    }

    #[Test]
    public function it_lets_everything_through_in_an_ignored_environment(): void
    {
        Http::fake();

        foreach (['production', 'local'] as $environment) {
            $this->app['env'] = $environment;
            $this->fromIp()->get('/dev-app')->assertOk();
        }

        Http::assertNothingSent();
    }

    #[Test]
    public function the_ignored_environments_can_be_changed(): void
    {
        config(['common-checkin.ignored_environments' => ['dev']]);
        Http::fake([self::CHECKIN_URL . '/*' => Http::response([], 404)]);

        $this->app['env'] = 'dev';
        $this->fromIp()->get('/dev-app')->assertOk();

        $this->app['env'] = 'production';
        $this->fromIp()->get('/dev-app')->assertRedirect(route('not-checked-in'));
    }

    #[Test]
    public function it_asks_about_ipv6_addresses(): void
    {
        Http::fake([self::CHECKIN_URL . '/*' => Http::response([], 200)]);

        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8::1'])->get('/dev-app')->assertOk();

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/checkin/2001%3Adb8%3A%3A1'));
    }

    private function fromIp(): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => self::IP]);
    }
}
