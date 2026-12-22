<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Events;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Scheduling\Event as Task;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Events\MaintenanceModeDisabled;
use Illuminate\Foundation\Events\MaintenanceModeEnabled;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Str;
use Pushimo\Exception\PushimoException;
use Pushimo\LaravelDashboard\Access;
use Pushimo\LaravelDashboard\Preferences;

/** Turns what happens in the app into alerts. */
class Listeners
{
    /** @var \WeakMap<\Throwable, true> exceptions another alert already covers */
    private \WeakMap $covered;
    /** @var \WeakMap<Task, true> */
    private \WeakMap $failedTasks;

    public function __construct(
        private readonly Notifier $notifier,
        private readonly Catalog $catalog,
        private readonly Preferences $preferences,
        private readonly Access $access,
        private readonly Repository $config,
    ) {
        $this->covered = new \WeakMap();
        $this->failedTasks = new \WeakMap();
    }

    /**
     * @param \Closure(): self $self   resolved when an event fires, not on every request
     * @param mixed            $custom the "events" list of config/pushimo-dashboard.php
     */
    public static function subscribe(Dispatcher $events, \Closure $self, mixed $custom): void
    {
        /** @var array<class-string, string> $methods */
        $methods = [
            JobExceptionOccurred::class => 'jobException',
            JobFailed::class => 'jobFailed',
            ScheduledTaskFailed::class => 'taskFailed',
            ScheduledTaskFinished::class => 'taskFinished',
            ScheduledBackgroundTaskFinished::class => 'taskFinished',
            QueueBusy::class => 'queueBusy',
            Registered::class => 'registered',
            Login::class => 'login',
            Lockout::class => 'lockout',
            Failed::class => 'loginFailed',
            PasswordReset::class => 'passwordReset',
            MaintenanceModeEnabled::class => 'down',
            MaintenanceModeDisabled::class => 'up',
            MigrationsEnded::class => 'migrated',
        ];
        foreach ($methods as $event => $method) {
            $events->listen($event, static function (object $event) use ($self, $method): void {
                rescue(static fn () => $self()->{$method}($event), report: false);
            });
        }
        foreach (Catalog::custom($custom) as $key => $custom) {
            $events->listen($custom['event'], static function (mixed $payload = null) use ($self, $key, $custom): void {
                rescue(static fn () => $self()->custom($key, $custom, $payload), report: false);
            });
        }
    }

    public function exception(\Throwable $e): void
    {
        if (isset($this->covered[$e]) || $e instanceof PushimoException || $e instanceof \Symfony\Component\Console\Exception\ExceptionInterface) {
            return;
        }
        foreach ((array) $this->config->get('pushimo-dashboard.ignore_exceptions', []) as $class) {
            if (\is_string($class) && $e instanceof $class) {
                return;
            }
        }
        $this->notifier->notify('app.error', fn (): EventMessage => EventMessage::for(
            'app.error',
            'Error: ' . class_basename($e),
            $this->describe($e),
            'high',
        ), $e::class . $e->getFile() . $e->getLine());
    }

    public function jobException(JobExceptionOccurred $event): void
    {
        // A job may still succeed on its next attempt; the one alert comes when it gives up.
        if ($this->catalog->isOn('job.failed')) {
            $this->covered[$event->exception] = true;
        }
    }

    public function jobFailed(JobFailed $event): void
    {
        if ($this->catalog->isOn('job.failed')) {
            $this->covered[$event->exception] = true;
        }
        $this->notifier->notify('job.failed', fn (): EventMessage => EventMessage::for(
            'job.failed',
            'Job failed: ' . class_basename($event->job->resolveName()),
            $this->describe($event->exception) . "\nQueue: " . ($event->job->getQueue() ?: 'default'),
            'high',
        ));
    }

    public function taskFailed(ScheduledTaskFailed $event): void
    {
        if ($this->catalog->isOn('schedule.failed')) {
            $this->covered[$event->exception] = true;
        }
        $this->task($event->task, $this->describe($event->exception));
    }

    public function taskFinished(ScheduledTaskFinished|ScheduledBackgroundTaskFinished $event): void
    {
        // A task in the background has no exit code yet when "finished" fires for it.
        $code = $event->task->exitCode;
        if ($code !== null && $code !== 0 && !($event instanceof ScheduledTaskFinished && $event->task->runInBackground)) {
            $this->task($event->task, "It ended with exit code {$code}.");
        }
    }

    public function queueBusy(QueueBusy $event): void
    {
        $queue = (string) $event->queue;
        $this->notifier->notify('queue.busy', static fn (): EventMessage => EventMessage::for(
            'queue.busy',
            "Queue \"{$queue}\" is too long",
            number_format((int) $event->size) . ' jobs are waiting.',
        ), $queue);
    }

    public function registered(Registered $event): void
    {
        $this->notifier->notify('user.registered', fn (): EventMessage => EventMessage::for('user.registered', 'New user', $this->person($event->user)));
    }

    public function login(Login $event): void
    {
        if ($this->access->allowsUser($event->user)) {
            $this->notifier->notify('admin.login', fn (): EventMessage => EventMessage::for('admin.login', 'Administrator login', $this->person($event->user)));
        }
    }

    public function lockout(Lockout $event): void
    {
        $ip = $this->preferences->showsPeople() ? ' from ' . $event->request->ip() : '';
        $this->notifier->notify('login.lockout', static fn (): EventMessage => EventMessage::for(
            'login.lockout',
            'Too many login attempts',
            "A visitor{$ip} is locked out for a moment.",
            'high',
        ), (string) $event->request->ip());
    }

    public function loginFailed(Failed $event): void
    {
        $this->notifier->notify('login.failed', fn (): EventMessage => EventMessage::for(
            'login.failed',
            'Failed login',
            $event->user !== null ? 'Wrong password for an existing account. ' . $this->person($event->user) : 'No account with this name.',
        ));
    }

    public function passwordReset(PasswordReset $event): void
    {
        $this->notifier->notify('password.reset', fn (): EventMessage => EventMessage::for('password.reset', 'Password reset', $this->person($event->user)));
    }

    public function down(): void
    {
        $this->notifier->notify('app.down', static fn (): EventMessage => EventMessage::for('app.down', 'Maintenance mode is on', 'Visitors see the maintenance page.'));
    }

    public function up(): void
    {
        $this->notifier->notify('app.up', static fn (): EventMessage => EventMessage::for('app.up', 'Your app is online again', 'Maintenance mode is off.'));
    }

    public function migrated(MigrationsEnded $event): void
    {
        if ($event->method === 'up') {
            $this->notifier->notify('database.migrated', static fn (): EventMessage => EventMessage::for('database.migrated', 'Database migrated', 'All new migrations have run.'));
        }
    }

    /** @param array{event: string, label: string, title: string, message: ?string, url: ?string, priority: string, enabled: bool, about: string} $custom */
    public function custom(string $key, array $custom, mixed $payload): void
    {
        $this->notifier->notify($key, function () use ($key, $custom, $payload): EventMessage {
            $push = EventMessage::for($key, self::fill($custom['title'], $payload), $custom['message'] === null ? null : self::fill($custom['message'], $payload), $custom['priority']);
            if ($custom['url'] !== null) {
                $url = url(self::fill($custom['url'], $payload, rawurlencode(...)));
                $push->url = Str::isUrl($url, ['http', 'https']) ? $url : null;
            }

            return $push;
        });
    }

    private function task(Task $task, string $why): void
    {
        if (isset($this->failedTasks[$task])) {
            return;
        }
        $this->failedTasks[$task] = true;
        $this->notifier->notify('schedule.failed', static fn (): EventMessage => EventMessage::for('schedule.failed', 'Scheduled task failed: ' . self::taskName($task), $why, 'high'));
    }

    /** "backup:run" instead of "'/usr/bin/php8.3' 'artisan' backup:run --all". */
    private static function taskName(Task $task): string
    {
        $name = $task->description ?: (string) $task->command;
        $name = trim((string) preg_replace('/^.*[\'"]?artisan[\'"]?\s+/', '', $name));

        return Str::limit(Str::before($name, ' ') ?: 'closure', 80);
    }

    private function describe(\Throwable $e): string
    {
        $where = Str::after($e->getFile(), base_path() . DIRECTORY_SEPARATOR) . ':' . $e->getLine();
        if (!$this->preferences->showsErrors()) {
            return $where;
        }
        // The message of a database error contains the values of the query: leave them out.
        $text = $e instanceof QueryException ? 'Database error ' . $e->getCode() : Str::limit(trim($e->getMessage()), 300);

        return $text === '' ? $where : "{$text}\n{$where}";
    }

    private function person(mixed $user): string
    {
        if ($this->preferences->showsPeople() && \is_object($user)) {
            $parts = array_filter([data_get($user, 'name'), data_get($user, 'email')], static fn (mixed $v): bool => \is_string($v) && $v !== '');
            if ($parts !== []) {
                return implode(', ', $parts);
            }
        }
        $id = $user instanceof \Illuminate\Contracts\Auth\Authenticatable ? $user->getAuthIdentifier() : null;

        return \is_scalar($id) && !Str::contains((string) $id, '@') ? "User #{$id}" : 'A user';
    }

    /** Replaces {order.id} by that value of the event or model. */
    private static function fill(string $text, mixed $payload, ?\Closure $encode = null): string
    {
        return (string) preg_replace_callback('/\{([A-Za-z_][\w.]*)\}/', static function (array $m) use ($payload, $encode): string {
            $value = data_get($payload, $m[1]);
            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            } elseif ($value instanceof \DateTimeInterface) {
                $value = $value->format('Y-m-d H:i');
            } elseif (\is_bool($value)) {
                $value = $value ? 'yes' : 'no';
            }
            $value = \is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';

            return $encode === null ? $value : (string) $encode($value);
        }, $text);
    }
}
