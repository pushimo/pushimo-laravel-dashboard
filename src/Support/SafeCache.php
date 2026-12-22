<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Support;

use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository;

/** The cache store of config/pushimo-dashboard.php. A cache that is down behaves like an empty one. */
class SafeCache
{
    private const PREFIX = 'pushimo-dashboard:';

    public function __construct(private readonly Factory $cache, private readonly ?string $store = null)
    {
    }

    public function get(string $key): mixed
    {
        return $this->try(fn (Repository $c): mixed => $c->get(self::PREFIX . $key));
    }

    public function put(string $key, mixed $value, int $seconds): void
    {
        $this->try(fn (Repository $c): bool => $c->put(self::PREFIX . $key, $value, $seconds));
    }

    public function forget(string $key): void
    {
        $this->try(fn (Repository $c): bool => $c->forget(self::PREFIX . $key));
    }

    /** True the first time a key is seen, false until it expires, null when the cache can't tell. */
    public function first(string $key, int $seconds): ?bool
    {
        return $this->try(fn (Repository $c): bool => $c->add(self::PREFIX . $key, 1, $seconds));
    }

    /** How often this key was counted in the current window, or null when the cache can't tell. */
    public function count(string $key, int $seconds): ?int
    {
        return $this->try(function (Repository $c) use ($key, $seconds): int {
            $c->add(self::PREFIX . $key, 0, $seconds);

            return (int) $c->increment(self::PREFIX . $key);
        });
    }

    /**
     * @template T
     *
     * @param \Closure(Repository): T $use
     *
     * @return T|null
     */
    private function try(\Closure $use): mixed
    {
        try {
            return $use($this->cache->store($this->store ?: null));
        } catch (\Throwable) {
            return null;
        }
    }
}
