<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Pushimo\LaravelDashboard\Models\Notification;

/** What was sent. Writing never throws: a full disk must not stop an alert. */
class History
{
    /** "event" of a push sent by the app's own code. */
    public const CODE = 'code';
    public const TEST = 'test';
    public const MANUAL = 'pushimo.manual';

    public function __construct(private readonly int $keep = 1000)
    {
    }

    public function record(string $event, string $title, string $status, ?string $reason = null, string $priority = 'normal', ?int $devices = null, ?string $uid = null): void
    {
        try {
            // A queued alert that is tried again updates its line.
            Notification::query()->toBase()->updateOrInsert(['uid' => $uid ?? (string) Str::ulid()], [
                'event' => Str::limit($event, 80, ''),
                'title' => Str::limit($title, 200),
                'status' => $status,
                'reason' => $reason === null ? null : Str::limit($reason, 80, ''),
                'priority' => $priority,
                'devices' => $devices,
                'created_at' => now(),
            ]);
            if (random_int(1, 50) === 1) {
                $this->trim();
            }
        } catch (\Throwable) {
        }
    }

    /** Keeps the newest lines. */
    public function trim(): void
    {
        $oldest = Notification::query()->orderByDesc('id')->skip($this->keep)->value('id');
        if ($oldest !== null) {
            Notification::query()->where('id', '<=', $oldest)->delete();
        }
    }

    public function clear(): void
    {
        Notification::query()->delete();
    }

    public function countSince(string $event, int $seconds): int
    {
        try {
            return Notification::query()->where('event', $event)->where('status', 'sent')->where('created_at', '>=', now()->subSeconds($seconds))->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array{sent: int, failed: int, skipped: int} */
    public function totals(int $days = 30): array
    {
        $rows = Notification::query()->toBase()->where('created_at', '>=', now()->subDays($days))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return ['sent' => (int) ($rows['sent'] ?? 0), 'failed' => (int) ($rows['failed'] ?? 0), 'skipped' => (int) ($rows['skipped'] ?? 0)];
    }

    /** @return Collection<int, Notification> */
    public function latest(int $count): Collection
    {
        return Notification::query()->orderByDesc('id')->limit($count)->get()->toBase();
    }

    /**
     * @param array{status?: string, events?: list<string>, q?: string, days?: int} $filters
     *
     * @return LengthAwarePaginator<int, Notification>
     */
    public function page(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return Notification::query()
            ->when($filters['status'] ?? '', static fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['events'] ?? [], static fn (Builder $q, array $events) => $q->whereIn('event', $events))
            ->when($filters['days'] ?? 0, static fn (Builder $q, int $days) => $q->where('created_at', '>=', now()->subDays($days)))
            ->when($filters['q'] ?? '', static fn (Builder $q, string $text) => $q->whereRaw("title like ? escape '!'", ['%' . strtr($text, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%']))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
