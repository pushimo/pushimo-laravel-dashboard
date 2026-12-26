<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Events;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Str;
use Pushimo\LaravelDashboard\History;
use Pushimo\LaravelDashboard\Settings;

/** Every event with its group, and whether it is switched on. */
class Catalog
{
    public const CUSTOM = 'custom';

    /** @var array<string, Event>|null */
    private ?array $events = null;

    public function __construct(private readonly Settings $settings, private readonly Repository $config)
    {
    }

    /** @return array<string, array{label: string, description: string, icon: string}> */
    public function groups(): array
    {
        return [
            'errors' => ['label' => 'Errors and jobs', 'description' => 'Know that something broke before a user writes to you.', 'icon' => 'alert'],
            'security' => ['label' => 'Users and logins', 'description' => 'New accounts and sign-ins worth knowing about.', 'icon' => 'shield'],
            'app' => ['label' => 'Application', 'description' => 'Maintenance mode and database changes.', 'icon' => 'layers'],
            self::CUSTOM => ['label' => 'Your own events', 'description' => 'Orders, payments, sign-ups: any event or model of your app.', 'icon' => 'code'],
        ];
    }

    /** @return array<string, Event> */
    public function all(): array
    {
        if ($this->events !== null) {
            return $this->events;
        }
        $events = [
            new Event('app.error', 'errors', 'Application error', 'An exception was reported. The same error alerts you once an hour.', true, 'high'),
            new Event('job.failed', 'errors', 'Queued job failed', 'A job gave up after its last attempt.', true, 'high'),
            new Event('schedule.failed', 'errors', 'Scheduled task failed', 'A task of the scheduler threw an error or ended with an error code.', true, 'high'),
            new Event('queue.busy', 'errors', 'Queue is too long', 'Too many jobs are waiting. Needs "php artisan queue:monitor" in your scheduler.', true),
            new Event('user.registered', 'security', 'New user', 'Somebody created an account.', true),
            new Event('admin.login', 'security', 'Administrator login', 'Somebody who can open this dashboard signed in.', true),
            new Event('login.lockout', 'security', 'Too many login attempts', 'A visitor was locked out after too many wrong passwords.', true, 'high'),
            new Event('login.failed', 'security', 'Failed login', 'A wrong password was entered. Can be noisy on a public site.', false),
            new Event('password.reset', 'security', 'Password reset', 'A user chose a new password by e-mail link.', false),
            new Event('app.down', 'app', 'Maintenance mode on', 'The app was taken offline with "php artisan down".', true),
            new Event('app.up', 'app', 'Maintenance mode off', 'The app is online again.', true),
            new Event('database.migrated', 'app', 'Database migrated', 'Migrations have run, for example during a deployment.', false),
        ];
        foreach (self::custom($this->config->get('pushimo-dashboard.events', [])) as $key => $e) {
            $events[] = new Event($key, self::CUSTOM, $e['label'], $e['about'], $e['enabled'], $e['priority']);
        }
        $this->events = [];
        foreach ($events as $event) {
            $this->events[$event->key] = $event;
        }

        return $this->events;
    }

    /**
     * The usable events of the "events" list in config/pushimo-dashboard.php.
     *
     * @return array<string, array{event: string, label: string, about: string, title: string, message: ?string, url: ?string, priority: string, enabled: bool}>
     */
    public static function custom(mixed $config): array
    {
        $events = [];
        foreach ((array) $config as $name => $e) {
            if (!\is_array($e) || !\is_string($e['event'] ?? null) || $e['event'] === '') {
                continue;
            }
            $label = (string) ($e['label'] ?? Str::headline((string) $name));
            $events['custom.' . Str::limit(Str::slug((string) $name), 60, '')] = [
                'event' => $e['event'],
                'label' => $label,
                'about' => (string) ($e['description'] ?? $e['event']),
                'title' => (string) ($e['title'] ?? $label),
                'message' => isset($e['message']) ? (string) $e['message'] : null,
                'url' => isset($e['url']) ? (string) $e['url'] : null,
                'priority' => \in_array($e['priority'] ?? null, ['low', 'high'], true) ? $e['priority'] : 'normal',
                'enabled' => (bool) ($e['enabled'] ?? true),
            ];
        }

        return $events;
    }

    public function isOn(string $key): bool
    {
        $event = $this->all()[$key] ?? null;

        return $event !== null && (bool) (((array) $this->settings->get('events', []))[$key] ?? $event->default);
    }

    /** @param array<string, bool> $switches */
    public function switch(array $switches): void
    {
        $known = array_intersect_key($switches, $this->all());
        $this->settings->save(['events' => array_map('boolval', $known) + (array) $this->settings->get('events', [])]);
    }

    public function label(string $key): string
    {
        return match ($key) {
            History::CODE => 'Sent by your code',
            History::TEST => 'Test notification',
            History::MANUAL => 'Sent by hand',
            default => $this->all()[$key]->label ?? Str::headline(Str::after($key, 'custom.')),
        };
    }

    /** The line under a title: the event, or its group when the title already says the event. */
    public function about(string $key, string $title): string
    {
        $label = $this->label($key);
        $event = $this->all()[$key] ?? null;

        return $label === $title && $event !== null ? $this->groups()[$event->group]['label'] : $label;
    }

    public function icon(string $key): string
    {
        $event = $this->all()[$key] ?? null;

        return $event === null ? ([History::CODE => 'terminal', History::MANUAL => 'send'][$key] ?? 'bell') : $this->groups()[$event->group]['icon'];
    }
}
