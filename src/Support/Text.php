<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Support;

use Pushimo\Exception\PushimoException;

/** Error codes in plain words. */
final class Text
{
    public static function reason(?string $code): string
    {
        return match ($code) {
            null, '' => '',
            'quiet_hours' => 'Silenced by quiet hours.',
            'too_frequent' => 'Hourly limit of this event reached. More of them stay silent until the next hour.',
            'connection_error', 'timeout' => 'Could not reach Pushimo.',
            'quota_exceeded' => 'The notification limit of your plan was reached.',
            'rate_limited' => 'Too many pushes in one minute.',
            'invalid_api_key', 'api_key_revoked' => 'Pushimo no longer accepts the API key.',
            'missing_api_key' => 'No API key is connected.',
            'account_suspended' => 'The Pushimo account is locked.',
            'validation_failed' => 'The notification was not valid.',
            default => ucfirst(str_replace('_', ' ', $code)) . '.',
        };
    }

    public static function error(PushimoException $e): string
    {
        return match (true) {
            $e->httpStatus === 401, $e->errorCode === 'api_key_revoked' => 'Pushimo does not accept this API key. Copy it again, or create a new one in your Pushimo dashboard.',
            $e->httpStatus === null && $e->errorCode !== 'validation_failed' => 'Could not reach Pushimo. Check that this server may open connections to api.pushimo.com, then try again.',
            default => $e->getMessage(),
        };
    }
}
