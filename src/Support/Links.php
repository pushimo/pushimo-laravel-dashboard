<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Support;

/** Pages of pushimo.com used in the dashboard. */
final class Links
{
    public const EMAIL = 'support@pushimo.com';

    /** @return array<string, string> */
    public static function all(): array
    {
        return array_map(static fn (string $path): string => str_starts_with($path, 'https://') ? $path : 'https://pushimo.com' . $path, [
            'home' => '/',
            'signup' => '/signup/',
            'dashboard' => '/dashboard/',
            'keys' => '/dashboard/?tab=keys',
            'user_key' => '/generate-key/',
            'pricing' => '/pricing/',
            'docs' => '/docs/',
            'app' => '/app/',
            'desktop' => '/desktop/',
            'download' => '/download/',
            'contact' => '/contact/',
            'feature' => '/contact/?topic=feature',
            'laravel' => '/laravel-notification-dashboard/',
            'guide' => '/laravel-push-notifications/',
            'status' => '/status/',
            'github' => 'https://github.com/pushimo/pushimo-laravel-dashboard',
        ]);
    }
}
