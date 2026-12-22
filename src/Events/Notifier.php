<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Events;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Pushimo\Laravel\Pushimo;
use Pushimo\LaravelDashboard\ConnectedPushimo;
use Pushimo\LaravelDashboard\Connection;
use Pushimo\LaravelDashboard\History;
use Pushimo\LaravelDashboard\Jobs\SendPush;
use Pushimo\LaravelDashboard\Preferences;
use Pushimo\LaravelDashboard\Support\SafeCache;

/**
 * Takes an alert from a listener to the phone: switch, quiet hours, hourly limit, then after
 * the response, right away in a console command, or through a queue. It never throws into
 * the app, and an error while sending never becomes a new alert.
 */
class Notifier
{
    /** @var list<EventMessage> */
    private array $waiting = [];
    private bool $scheduled = false;
    private bool $busy = false;

    public function __construct(
        private readonly Application $app,
        private readonly Catalog $catalog,
        private readonly Connection $connection,
        private readonly Preferences $preferences,
        private readonly History $history,
        private readonly SafeCache $cache,
        private readonly Repository $config,
    ) {
    }

    /**
     * @param \Closure(): ?EventMessage $message only called when the event is switched on
     * @param string|null               $once    the same value alerts once an hour
     */
    public function notify(string $event, \Closure $message, ?string $once = null): void
    {
        if ($this->busy) {
            return;
        }
        $this->busy = true;
        try {
            if (!$this->catalog->isOn($event) || !$this->connection->isConnected()) {
                return;
            }
            if ($once !== null && $this->cache->first('once:' . $event . ':' . hash('sha256', $once), 3600) === false) {
                return;
            }
            $push = $message();
            if ($push !== null && $this->allowed($push)) {
                $group = $this->catalog->all()[$event]->group;
                $push->devices = array_slice($this->preferences->phones($group), 0, 20);
                $this->deliver($push);
            }
        } catch (\Throwable) {
            // An alert is a bonus: whatever goes wrong here, the app goes on.
        } finally {
            $this->busy = false;
        }
    }

    /** Sends one push now. */
    public function send(EventMessage $push): void
    {
        $was = $this->busy;
        $this->busy = true;
        try {
            $pushimo = $this->app->make(Pushimo::class);
            ($pushimo instanceof ConnectedPushimo ? $pushimo->quick() : $pushimo)->sendMessage($push);
        } finally {
            $this->busy = $was;
        }
    }

    private function allowed(EventMessage $push): bool
    {
        $priority = \is_string($push->priority) ? $push->priority : 'normal';
        if ($this->preferences->silences($priority)) {
            $this->history->record($push->event, $push->title, 'skipped', 'quiet_hours', $priority, null, $push->uid);

            return false;
        }
        $limit = max(1, (int) $this->config->get('pushimo-dashboard.hourly_limit', 30));
        $count = $this->cache->count('hour:' . $push->event . ':' . gmdate('YmdH'), 3600) ?? $this->history->countSince($push->event, 3600) + 1;
        if ($count > $limit) {
            if ($count === $limit + 1) {
                $this->history->record($push->event, $push->title, 'skipped', 'too_frequent', $priority, null, $push->uid);
            }

            return false;
        }

        return true;
    }

    private function deliver(EventMessage $push): void
    {
        $queue = $this->config->get('pushimo-dashboard.queue');
        if (\is_string($queue) && $queue !== '') {
            try {
                $this->app->make(Dispatcher::class)->dispatch(new SendPush($push, $queue, $this->config->get('pushimo-dashboard.queue_connection') ?: null));

                return;
            } catch (\Throwable) {
                // The queue itself is down: send without it.
            }
        }
        if ($this->app->runningInConsole()) {
            $this->attempt($push);

            return;
        }
        $this->waiting[] = $push;
        if (!$this->scheduled) {
            $this->scheduled = true;
            $this->app->terminating(fn () => $this->flush());
            if (PHP_SAPI !== 'cli') {
                // After a fatal error the terminating callbacks never run.
                register_shutdown_function(fn () => $this->flush());
            }
        }
    }

    public function flush(): void
    {
        $this->scheduled = false;
        while (($push = array_shift($this->waiting)) !== null) {
            $this->attempt($push);
        }
    }

    private function attempt(EventMessage $push): void
    {
        try {
            $this->send($push);
        } catch (\Throwable) {
            // Already in the history.
        }
    }
}
