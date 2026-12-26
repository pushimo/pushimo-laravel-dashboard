<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Illuminate\Support\Carbon;
use Pushimo\Exception\PushimoException;
use Pushimo\LaravelDashboard\Support\Api;
use Pushimo\LaravelDashboard\Support\SafeCache;

/**
 * Website Health Check (paid website plans): Pushimo looks at this app from outside every
 * 5 minutes and sends the alerts itself. Nothing runs in the app; the switches and the last
 * results are kept on Pushimo and cached here for the Events page.
 */
class HealthCheck
{
    /** "Which phones get what" on the Settings page. */
    public const GROUP = 'health';
    public const CHECKS = ['enabled', 'ssl', 'domain'];

    private const KEEP = 86400;
    private const TTL = 300;
    private const RETRY = 30;

    public function __construct(
        private readonly Api $api,
        private readonly Connection $connection,
        private readonly Preferences $preferences,
        private readonly SafeCache $cache,
    ) {
    }

    /** @return array<string, mixed> available, reason and monitoring as Pushimo reports them; empty when unknown */
    public function get(): array
    {
        $key = $this->connection->key();
        if ($key === null) {
            return [];
        }
        $known = $this->cached($key);
        if (($known['next'] ?? 0) > now()->getTimestamp()) {
            return $known;
        }
        try {
            return $this->remember($key, $this->api->call('GET', 'shops/monitoring', $key, timeout: 5));
        } catch (PushimoException) {
            return $this->remember($key, $known, self::RETRY);
        }
    }

    /**
     * Turns checks on or off; the ones that are not named stay as they are.
     *
     * @param array<string, bool> $changes enabled (up or down), ssl, domain
     *
     * @throws PushimoException
     */
    public function save(array $changes, string $appUrl): void
    {
        $key = (string) $this->connection->key();
        try {
            $this->remember($key, $this->api->call('PUT', 'shops/monitoring', $key, $changes + [
                'shop_url' => $appUrl,
                'enabled' => (bool) ($this->get()['monitoring']['enabled'] ?? false),
                'devices' => $this->preferences->phones(self::GROUP),
            ]));
        } catch (PushimoException $e) {
            $this->forget(); // For example the plan has just ended: ask again.
            throw $e;
        }
    }

    /** Is any check on, as far as this app knows? */
    public function isOn(): bool
    {
        $now = $this->cached((string) $this->connection->key())['monitoring'] ?? [];

        return !empty($now['enabled']) || !empty($now['ssl']['enabled']) || !empty($now['domain']['enabled']);
    }

    public function forget(): void
    {
        $this->cache->forget($this->name((string) $this->connection->key()));
    }

    /**
     * What the card shows.
     *
     * @return array{locked: bool, ready: bool, reason: string, on: bool, state: string, status: string, ms: ?int, down_for: ?string, checks: array<string, array{on: bool, tone: string, info: string, name: string}>}
     */
    public function card(): array
    {
        $health = $this->get();
        $now = (array) ($health['monitoring'] ?? []);
        $ready = !empty($health['available']);
        $reason = (string) ($health['reason'] ?? '');
        $on = $ready && !empty($now['enabled']);
        $state = $on ? (string) ($now['state'] ?? 'unknown') : 'idle';
        $since = $state === 'down' && !empty($now['down_since']) ? Carbon::parse((string) $now['down_since']) : null;
        $since?->locale('en');

        return [
            'locked' => $reason === 'plan',
            'ready' => $ready,
            'reason' => $reason,
            'on' => $on,
            'state' => $state,
            'status' => match ($state) {
                'up' => 'Online',
                'down' => 'Down',
                'unknown' => 'First check pending',
                default => $reason === 'plan' ? 'Not monitored' : 'Monitoring off',
            },
            // Not the time of the last check: this copy can be some minutes old, which would look like a missed check.
            'ms' => $state === 'up' && isset($now['response_ms']) ? (int) $now['response_ms'] : null,
            'down_for' => $since?->diffForHumans(syntax: Carbon::DIFF_ABSOLUTE),
            'checks' => [
                'ssl' => self::expiry($ready ? (array) ($now['ssl'] ?? []) : [], 14),
                'domain' => self::expiry($ready ? (array) ($now['domain'] ?? []) : [], 30),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $check
     *
     * @return array{on: bool, tone: string, info: string, name: string}
     */
    private static function expiry(array $check, int $soon): array
    {
        $on = !empty($check['enabled']);
        $days = isset($check['days_left']) ? (int) $check['days_left'] : null;
        $date = empty($check['expires_at']) ? '' : Carbon::parse((string) $check['expires_at'])->format('M j, Y');
        [$tone, $info] = match (true) {
            !$on => ['', ''],
            ($check['status'] ?? '') === 'unsupported' => ['', 'The registry of this domain does not publish its expiry date.'],
            $days === null => ['', 'First check pending'],
            $days < 0 => ['down', 'Expired on ' . $date],
            default => [$days <= $soon ? 'unknown' : 'up', 'Expires in ' . $days . ($days === 1 ? ' day' : ' days') . ' · ' . $date],
        };

        return ['on' => $on, 'tone' => $tone, 'info' => $info, 'name' => $tone === '' ? '' : (string) ($check['name'] ?? '')];
    }

    /**
     * @param array<string, mixed> $answer
     *
     * @return array<string, mixed>
     */
    private function remember(#[\SensitiveParameter] string $key, array $answer, ?int $ttl = null): array
    {
        // The first result comes within a minute or two: look again soon.
        $waiting = !empty($answer['monitoring']['enabled']) && ($answer['monitoring']['state'] ?? '') === 'unknown';
        $answer['next'] = now()->getTimestamp() + ($ttl ?? ($waiting ? self::RETRY : self::TTL));
        $this->cache->put($this->name($key), $answer, self::KEEP);

        return $answer;
    }

    /** @return array<string, mixed> */
    private function cached(#[\SensitiveParameter] string $key): array
    {
        $cached = $this->cache->get($this->name($key));

        return \is_array($cached) ? $cached : [];
    }

    private function name(#[\SensitiveParameter] string $key): string
    {
        return 'health:' . substr(hash('sha256', $key), 0, 24);
    }
}
