<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Events;

use Illuminate\Support\Str;
use Pushimo\Laravel\PushimoMessage;

/** A push that belongs to an event of the Events page. */
class EventMessage extends PushimoMessage
{
    public string $event = '';
    public ?string $uid = null;

    public static function for(string $event, string $title, ?string $message = null, string $priority = 'normal'): self
    {
        $title = trim((string) preg_replace('/\s+/u', ' ', self::utf8($title)));
        $text = new self(Str::limit($title !== '' ? $title : $event, 200), $message === null ? null : Str::limit(trim(self::utf8($message)), 1000), $priority);
        $text->event = $event;
        $text->uid = (string) Str::ulid();
        // The same alert is never sent twice, also when a queued one is tried again.
        $text->dedupeKey = 'laravel-' . $text->uid;

        return $text;
    }

    private static function utf8(string $text): string
    {
        return mb_scrub($text, 'UTF-8');
    }
}
