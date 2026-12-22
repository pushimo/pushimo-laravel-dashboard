<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\InteractsWithQueue;
use Pushimo\Laravel\PushimoMessage;

final class SendInvoice implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 1;

    public function handle(): void
    {
        throw new \RuntimeException('Mail server timed out');
    }
}

final class OrderPlaced
{
    public function __construct(public readonly object $order)
    {
    }
}

final class OrderShipped extends Notification
{
    /** @return list<string> */
    public function via(): array
    {
        return ['pushimo'];
    }

    public function toPushimo(): PushimoMessage
    {
        return new PushimoMessage('Order shipped');
    }
}
