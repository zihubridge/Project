<?php

namespace App\Services\Providers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Small circuit breaker for swap providers.
 *
 * When a provider is unreachable (timeout, DNS, HTTP 5xx such as Cloudflare 521) we mark it
 * "down" for a few minutes. While it is down we skip it, so quotes fail fast and the widget can
 * show its coins as "unavailable" instead of returning "No route" after a long wait.
 * Uses the file cache so it keeps working when the database is busy.
 */
class ProviderHealth
{
    private const PREFIX = 'swap:provider-down:';

    public static function isDown(string $slug): bool
    {
        try {
            return (bool) Cache::store('file')->get(self::PREFIX . $slug, false);
        } catch (Throwable) {
            return false;
        }
    }

    public static function markDown(string $slug, ?int $seconds = null): void
    {
        $seconds ??= (int) config('services.swap.provider_down_seconds', 180);

        try {
            Cache::store('file')->put(self::PREFIX . $slug, true, $seconds);
        } catch (Throwable) {
            // Cache not writable: nothing else to do.
        }
    }

    public static function markUp(string $slug): void
    {
        try {
            Cache::store('file')->forget(self::PREFIX . $slug);
        } catch (Throwable) {
            //
        }
    }

    /** True when the error means "provider unreachable", not "this pair/amount has no quote". */
    public static function isOutage(Throwable $e): bool
    {
        if ($e instanceof ConnectionException) {
            return true;
        }

        $code = (int) $e->getCode();
        if ($code >= 500 && $code < 600) {
            return true;
        }

        return (bool) preg_match('/HTTP 5\d\d|cURL error (6|7|28|35)|timed out|Could not resolve host/i', $e->getMessage());
    }

    /**
     * Report the result of a provider call. Returns true when the error was an outage.
     */
    public static function record(string $slug, ?Throwable $e = null): bool
    {
        if ($e === null) {
            self::markUp($slug);

            return false;
        }

        if (self::isOutage($e)) {
            self::markDown($slug);

            return true;
        }

        return false;
    }
}
