<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Illuminate\Contracts\Container\Container;
use Pushimo\Exception\PushimoException;
use Pushimo\Laravel\Pushimo;
use Pushimo\LaravelDashboard\Support\SafeCache;
use Pushimo\Model\Account;
use Pushimo\Model\Quota;

/**
 * Plan, usage and phones of the connected account, as Pushimo reports them. Cached, and
 * kept a day longer so that the dashboard still has something to show while Pushimo
 * can't be reached. The usage follows each push you send, without asking again.
 */
class AccountStatus
{
    private const KEEP = 86400;
    private const RETRY = 30;

    /** @var array<string, mixed>|null */
    private ?array $data = null;

    public function __construct(
        private readonly Container $app,
        private readonly Connection $connection,
        private readonly SafeCache $cache,
        private readonly int $ttl = 300,
    ) {
    }

    /**
     * @return array{name?: string, plan?: string, paid?: bool, limit?: ?int, used?: ?int, reset?: ?int, phones_limit?: ?int, phones_used?: ?int, phones?: list<array{id: string, name: string, platform: string, on: bool}>, upgrade?: ?string, checked?: int, error?: ?string}
     */
    public function get(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }
        if (!$this->connection->isConnected()) {
            return [];
        }
        $known = $this->cached();
        if ($known !== [] && ($known['next'] ?? 0) > now()->getTimestamp()) {
            return $this->data = $known;
        }
        try {
            return $this->refresh();
        } catch (PushimoException $e) {
            return $this->data ?? [];
        }
    }

    /**
     * Asks Pushimo now.
     *
     * @return array<string, mixed>
     *
     * @throws PushimoException
     */
    public function refresh(): array
    {
        try {
            $pushimo = $this->app->make(Pushimo::class);
            $account = ($pushimo instanceof ConnectedPushimo ? $pushimo->quick() : $pushimo)->account();
        } catch (PushimoException $e) {
            $this->remember(['error' => self::reason($e), 'next' => now()->getTimestamp() + self::RETRY]);
            throw $e;
        }

        return $this->use($account);
    }

    /** @return array<string, mixed> */
    public function use(Account $account): array
    {
        $use = $account->entitlements;
        $phones = [];
        foreach ($account->devices as $d) {
            $phones[] = ['id' => $d->id, 'name' => $d->name, 'platform' => $d->platform, 'on' => $d->pushEnabled];
        }

        return $this->remember([
            'name' => $account->name,
            'plan' => $account->planName,
            'paid' => $account->paid,
            'limit' => $use->notificationLimit,
            'used' => $use->notificationsUsed,
            'reset' => $use->periodEnd?->getTimestamp(),
            'phones_limit' => $account->deviceLimit,
            'phones_used' => $account->devicesUsed,
            'phones' => $phones,
            'upgrade' => $account->upgradeUrl,
            'checked' => now()->getTimestamp(),
            'next' => now()->getTimestamp() + $this->ttl,
            'error' => null,
        ]);
    }

    public function noteSuccess(?Quota $quota): void
    {
        $known = $this->cached();
        if ($known === []) {
            return; // The dashboard asks for the account when somebody opens it.
        }
        $this->remember(['error' => null] + ($quota === null ? [] : [
            'limit' => $quota->limit,
            // A paid plan may go over its limit for a while: "remaining" stays 0, so keep the higher number.
            'used' => $quota->remaining > 0 ? $quota->limit - $quota->remaining : max($quota->limit, (int) ($known['used'] ?? 0)),
        ]));
    }

    public function noteError(PushimoException $e): void
    {
        $reason = self::reason($e);
        if ($reason !== 'network') {
            $this->remember(['error' => $reason]);
        }
    }

    public function forget(): void
    {
        $this->data = null;
        $this->cache->forget($this->cacheKey());
    }

    /** auth, suspended, quota or network; null when the error is about one message only. */
    public static function reason(PushimoException $e): ?string
    {
        return match (true) {
            $e->errorCode === 'account_suspended' => 'suspended',
            $e->httpStatus === 401, $e->errorCode === 'api_key_revoked' => 'auth',
            $e->httpStatus === 402 => 'quota',
            $e->httpStatus === null, $e->httpStatus >= 500 => $e->errorCode === 'validation_failed' ? null : 'network',
            default => null,
        };
    }

    /** @return array<string, mixed> */
    private function cached(): array
    {
        $cached = $this->cache->get($this->cacheKey());

        return \is_array($cached) ? $cached : [];
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    private function remember(array $values): array
    {
        $this->data = $values + ($this->data ?? $this->cached());
        $this->cache->put($this->cacheKey(), $this->data, self::KEEP);

        return $this->data;
    }

    private function cacheKey(): string
    {
        return 'account:' . substr(hash('sha256', (string) $this->connection->key()), 0, 24);
    }
}
