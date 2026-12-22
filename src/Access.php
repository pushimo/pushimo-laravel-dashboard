<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;

/**
 * Who can open the dashboard. The "viewPushimoDashboard" gate decides when the app defines
 * it; without it, only the users listed in PUSHIMO_DASHBOARD_EMAILS. Nobody by default.
 */
class Access
{
    public const GATE = 'viewPushimoDashboard';

    public function __construct(private readonly Application $app, private readonly Gate $gate, private readonly Repository $config)
    {
    }

    /** For a visitor of the dashboard. */
    public function allows(mixed $user): bool
    {
        return $this->allowsUser($user) || ($this->app->environment('local') && !$this->gate->has(self::GATE));
    }

    public function allowsUser(mixed $user): bool
    {
        if ($this->gate->has(self::GATE)) {
            return $this->gate->forUser($user)->allows(self::GATE);
        }
        $email = \is_object($user) ? data_get($user, 'email') : null;
        if (!\is_string($email) || $email === '' || !\in_array(mb_strtolower($email), $this->emails(), true)) {
            return false;
        }

        // Somebody could sign up with your address: it only counts once it is confirmed.
        return !$user instanceof MustVerifyEmail || $user->hasVerifiedEmail();
    }

    /** @return list<string> */
    private function emails(): array
    {
        $list = $this->config->get('pushimo-dashboard.emails', '');
        $list = \is_array($list) ? $list : explode(',', (string) $list);

        return array_values(array_filter(array_map(static fn (mixed $v): string => mb_strtolower(trim((string) $v)), $list)));
    }
}
