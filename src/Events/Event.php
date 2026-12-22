<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Events;

/** One switch of the Events page. */
final class Event
{
    public function __construct(
        public readonly string $key,
        public readonly string $group,
        public readonly string $label,
        public readonly string $description,
        public readonly bool $default = true,
        public readonly string $priority = 'normal',
    ) {
    }
}
