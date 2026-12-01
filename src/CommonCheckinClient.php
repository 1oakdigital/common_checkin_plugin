<?php

namespace OneOakDigital\CommonCheckin;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\Factory;
use Throwable;

/**
 * Asks common_checkin whether an IP address is checked in:
 * GET {url}/api/v1/checkin/{ip}, 200 = checked in, 404 = not.
 *
 * A checked-in IP is remembered for cache_seconds; one that is not is asked
 * again on the next request.
 */
class CommonCheckinClient
{
    public function __construct(
        private Factory $http,
        private CacheFactory $cache,
        private Repository $config,
    ) {}

    /**
     * Whether a URL is configured, so the check is on.
     */
    public function isEnabled(): bool
    {
        return '' !== (string) $this->config->get('common-checkin.url');
    }

    /**
     * Whether $ip is checked in. $application is how this app names itself.
     *
     * @throws CommonCheckinException when common_checkin cannot be reached or
     *                                answers anything but 200 or 404
     */
    public function isCheckedIn(string $ip, ?string $application = null): bool
    {
        $store = $this->cache->store($this->config->get('common-checkin.cache_store'));
        $key = 'common-checkin:' . $ip;

        if (true === $store->get($key)) {
            return true;
        }

        try {
            $response = $this->http
                ->acceptJson()
                ->timeout((int) $this->config->get('common-checkin.timeout', 3))
                ->get(
                    mb_rtrim((string) $this->config->get('common-checkin.url'), '/') . '/api/v1/checkin/' . rawurlencode($ip),
                    array_filter(['app' => $application]),
                );
        } catch (Throwable $exception) {
            throw new CommonCheckinException("Check-in could not be reached: {$exception->getMessage()}", previous: $exception);
        }

        if (404 === $response->status()) {
            return false;
        }

        if (200 !== $response->status()) {
            throw new CommonCheckinException("Check-in answered {$response->status()}.");
        }

        $seconds = (int) $this->config->get('common-checkin.cache_seconds', 60);

        if ($seconds > 0) {
            $store->put($key, true, $seconds);
        }

        return true;
    }
}
