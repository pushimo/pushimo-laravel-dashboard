<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\ConnectionResolverInterface;
use Pushimo\LaravelDashboard\Support\SafeCache;

/**
 * What was chosen in the dashboard, in one small table. Everything is read at once and
 * cached; saving replaces the cached copy. Nothing here ever throws while an alert is on
 * its way: with the database down, the defaults apply and a key in .env still sends.
 */
class Settings
{
    public const TABLE = 'pushimo_dashboard_settings';
    private const CACHE = 'settings';
    private const TTL = 3600;

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;
    private bool $available = true;

    public function __construct(
        private readonly ConnectionResolverInterface $db,
        private readonly SafeCache $cache,
        private readonly ?string $connection = null,
    ) {
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->all()[$name] ?? $default;
    }

    /** @param array<string, mixed> $values null removes a setting */
    public function save(array $values): void
    {
        $this->db()->transaction(function () use ($values): void {
            foreach ($values as $name => $value) {
                if ($value === null) {
                    $this->db()->table(self::TABLE)->where('name', $name)->delete();
                } else {
                    $this->db()->table(self::TABLE)->updateOrInsert(['name' => $name], ['value' => json_encode($value, JSON_THROW_ON_ERROR)]);
                }
            }
        });
        $this->loaded = $this->read();
        $this->cache->put(self::CACHE, $this->loaded, self::TTL);
    }

    /** False when the tables are missing or the database can't be reached. */
    public function available(): bool
    {
        $this->all();

        return $this->available;
    }

    /** @return array<string, mixed> */
    private function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }
        $cached = $this->cache->get(self::CACHE);
        if (\is_array($cached)) {
            return $this->loaded = $cached;
        }
        try {
            $this->loaded = $this->read();
            $this->cache->put(self::CACHE, $this->loaded, self::TTL);
        } catch (\Throwable) {
            $this->available = false;
            $this->loaded = [];
        }

        return $this->loaded;
    }

    /** @return array<string, mixed> */
    private function read(): array
    {
        return $this->db()->table(self::TABLE)->pluck('value', 'name')
            ->map(static fn (mixed $json): mixed => json_decode((string) $json, true))
            ->all();
    }

    private function db(): ConnectionInterface
    {
        return $this->db->connection($this->connection ?: null);
    }
}
