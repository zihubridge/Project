<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Short full-page cache for public GET pages (home, pair pages, about, ...).
 *
 * Runs before the session and the database are touched, so a cached hit costs almost nothing.
 * Shared hosting has few PHP workers and DB connections; without this, ~25 parallel requests
 * were enough to make some of them fail with 500.
 */
class CachePublicPages
{
    /** Route names that are safe to cache (same HTML for every visitor). */
    private const ROUTES = [
        'home', 'swap.index', 'swap.pair', 'swap.pairs', 'swap.history',
        'about', 'privacy', 'terms', 'whitepaper', 'sitemap',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->cacheKey($request);
        if ($key === null) {
            return $next($request);
        }

        $store = $this->store();

        if ($store && ($hit = $this->get($store, $key))) {
            return response($hit['body'], 200, $hit['headers'] + ['X-Page-Cache' => 'HIT']);
        }

        $response = $next($request);

        if ($store && $this->cacheable($request, $response)) {
            $headers = array_filter([
                'Content-Type' => $response->headers->get('Content-Type'),
                'Cache-Control' => $response->headers->get('Cache-Control'),
                'X-Robots-Tag' => $response->headers->get('X-Robots-Tag'),
            ]);

            try {
                $store->put($key, [
                    'body' => $this->stripSessionToken((string) $response->getContent()),
                    'headers' => $headers,
                ], (int) config('cache.page_ttl', 300));
            } catch (Throwable) {
                // Cache not writable: serve without caching.
            }
            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    private function cacheKey(Request $request): ?string
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true) || $request->getQueryString()) {
            return null;
        }
        if (!config('cache.page_cache_enabled', true)) {
            return null;
        }

        $route = $request->route();
        $name = $route?->getName();
        if (!$name || !in_array($name, self::ROUTES, true)) {
            return null;
        }

        return 'page:' . sha1($request->getHost() . '|' . $request->getPathInfo());
    }

    private function cacheable(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() !== 200 || $response->headers->has('Location')) {
            return false;
        }
        $type = (string) $response->headers->get('Content-Type');

        return $type === '' || str_contains($type, 'text/html') || str_contains($type, 'xml');
    }

    /** The cached copy is shared, so it must not carry one visitor's CSRF token. */
    private function stripSessionToken(string $html): string
    {
        return preg_replace('/(<meta name="csrf-token" content=")[^"]*(")/', '$1$2', $html) ?? $html;
    }

    private function store()
    {
        try {
            return Cache::store('pages');
        } catch (Throwable) {
            return null;
        }
    }

    private function get($store, string $key): ?array
    {
        try {
            $hit = $store->get($key);

            return is_array($hit) && isset($hit['body']) ? $hit : null;
        } catch (Throwable) {
            return null;
        }
    }
}
