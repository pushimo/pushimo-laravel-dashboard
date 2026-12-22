<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Pushimo\Exception\PushimoException;
use Pushimo\LaravelDashboard\AccountStatus;
use Pushimo\LaravelDashboard\Events\EventMessage;
use Pushimo\LaravelDashboard\Events\Notifier;

/** Sends one alert through the queue; tries again for about 20 minutes when Pushimo can't be reached. */
class SendPush implements ShouldBeEncrypted, ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 5;

    public function __construct(private readonly EventMessage $push, string $queue, ?string $connection = null)
    {
        $this->onQueue($queue);
        $this->onConnection($connection);
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [15, 60, 300, 900];
    }

    public function handle(Notifier $notifier): void
    {
        try {
            $notifier->send($this->push);
        } catch (PushimoException $e) {
            // Trying again only helps against a bad connection or a busy server.
            if ((AccountStatus::reason($e) === 'network' || $e->httpStatus === 429) && $this->attempts() < $this->tries) {
                $this->release($this->backoff()[$this->attempts() - 1] ?? 900);
            }
        }
    }
}
