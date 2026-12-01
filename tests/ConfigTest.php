<?php

namespace OneOakDigital\CommonCheckin\Tests;

use PHPUnit\Framework\Attributes\Test;

class ConfigTest extends TestCase
{
    /**
     * @var array<string, string|false>
     */
    private array $saved = [];

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => $value) {
            $this->setEnv($name, false === $value ? null : $value);
        }

        parent::tearDown();
    }

    #[Test]
    public function the_handle_is_app_name_and_environment_in_kebab_case(): void
    {
        $this->setEnv('APP_HANDLE', null);
        $this->setEnv('APP_NAME', 'Dating Tools');
        $this->setEnv('APP_ENV', 'dev');

        $this->assertSame('dating-tools-dev', $this->loadConfig()['handle']);
    }

    #[Test]
    public function app_handle_wins(): void
    {
        $this->setEnv('APP_HANDLE', 'tools');
        $this->setEnv('APP_NAME', 'Dating Tools');

        $this->assertSame('tools', $this->loadConfig()['handle']);
    }

    #[Test]
    public function the_failed_route_is_common_checkin_failed_by_default(): void
    {
        $this->setEnv('COMMON_CHECKIN_FAILED_ROUTE', null);

        $this->assertSame('common_checkin.failed', $this->loadConfig()['failed_route']);
    }

    #[Test]
    public function production_and_local_are_ignored_by_default(): void
    {
        $this->setEnv('COMMON_CHECKIN_IGNORED_ENVIRONMENTS', null);

        $this->assertSame(['production', 'local'], $this->loadConfig()['ignored_environments']);
    }

    #[Test]
    public function the_ignored_environments_come_from_the_environment(): void
    {
        $this->setEnv('COMMON_CHECKIN_IGNORED_ENVIRONMENTS', 'local, testing');

        $this->assertSame(['local', 'testing'], $this->loadConfig()['ignored_environments']);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadConfig(): array
    {
        return require __DIR__ . '/../config/common-checkin.php';
    }

    private function setEnv(string $name, ?string $value): void
    {
        if ( ! array_key_exists($name, $this->saved)) {
            $this->saved[$name] = getenv($name);
        }

        if (null === $value) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);

            return;
        }

        putenv("{$name}={$value}");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}
