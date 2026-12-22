<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Illuminate\Support\Carbon;

/** The Settings page, with its defaults. */
class Preferences
{
    public function __construct(private readonly Settings $settings)
    {
    }

    /** @return array{enabled: bool, start: int, end: int, level: string} */
    public function quiet(): array
    {
        $q = (array) $this->settings->get('quiet', []);

        return [
            'enabled' => (bool) ($q['enabled'] ?? false),
            'start' => (int) ($q['start'] ?? 22),
            'end' => (int) ($q['end'] ?? 7),
            'level' => ($q['level'] ?? '') === 'low' ? 'low' : 'normal',
        ];
    }

    /** Is an alert of this priority held back right now? High priority never is. */
    public function silences(string $priority): bool
    {
        $q = $this->quiet();
        if (!$q['enabled'] || $q['start'] === $q['end'] || $priority === 'high' || ($q['level'] === 'low' && $priority !== 'low')) {
            return false;
        }
        $hour = Carbon::now(config('app.timezone'))->hour;

        return $q['start'] < $q['end']
            ? $hour >= $q['start'] && $hour < $q['end']
            : $hour >= $q['start'] || $hour < $q['end'];
    }

    /** Names and e-mail addresses of your users in the alerts. */
    public function showsPeople(): bool
    {
        return (bool) $this->settings->get('show_people', false);
    }

    /** The text of an exception in the alerts. */
    public function showsErrors(): bool
    {
        return (bool) $this->settings->get('show_errors', true);
    }

    /** The name above each notification, or null for the one in config/pushimo.php. */
    public function source(): ?string
    {
        $source = trim((string) $this->settings->get('source', ''));

        return $source === '' ? null : $source;
    }

    /** @return list<string> phone ids (dev_…) chosen for a group of events; empty = every phone */
    public function phones(string $group): array
    {
        return array_values((array) (((array) $this->settings->get('phones', []))[$group] ?? []));
    }
}
