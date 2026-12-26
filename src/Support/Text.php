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
            'todo_full' => 'Your TODO list is full.',
            'conflict' => 'This push was already being sent.',
            default => ucfirst(str_replace('_', ' ', $code)) . '.',
        };
    }

    public static function error(PushimoException $e): string
    {
        return match (true) {
            $e->httpStatus === 401, $e->errorCode === 'api_key_revoked' => 'Pushimo does not accept this API key. Copy it again, or create a new one in your Pushimo dashboard.',
            $e->errorCode === 'event_not_in_plan' => 'Website Health Check needs a paid website plan.',
            $e->errorCode === 'reconnect_required' => 'Connect this app again to use Website Health Check. Your settings are kept.',
            $e->errorCode === 'monitoring_unavailable' => 'Website Health Check works for live apps with a public address only.',
            $e->errorCode === 'other_address' => 'This app was connected under another address. Open the dashboard at that address, or connect again here.',
            $e->errorCode === 'todo_full' => 'Your TODO list is full. Complete some tasks on your phone, then send it again.',
            $e->errorCode === 'conflict' => 'This push is already being sent. Wait a moment before you try again.',
            $e->httpStatus === null && $e->errorCode !== 'validation_failed' => 'Could not reach Pushimo. Check that this server may open connections to api.pushimo.com, then try again.',
            default => $e->getMessage(),
        };
    }
}
