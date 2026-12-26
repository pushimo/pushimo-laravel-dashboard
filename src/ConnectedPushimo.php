<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Pushimo\Client;
use Pushimo\Exception\PushimoException;
use Pushimo\Laravel\Pushimo;
use Pushimo\Laravel\PushimoMessage;
use Pushimo\LaravelDashboard\Events\EventMessage;
use Pushimo\Model\SendResult;

/**
 * The Pushimo service of the SDK, with the key connected in the dashboard and a line in the
 * history for each push. Pushimo::send(), the notification channel and pushimo:test all use it.
 */
class ConnectedPushimo extends Pushimo
{
    private ?Connection $connection = null;
    private ?AccountStatus $status = null;
    private ?History $history = null;
    private ?Preferences $preferences = null;

    /** @param array<string, mixed> $config */
    public static function make(array $config, Connection $connection, AccountStatus $status, History $history, Preferences $preferences): self
    {
        $pushimo = new self($config);
        $pushimo->connection = $connection;
        $pushimo->status = $status;
        $pushimo->history = $history;
        $pushimo->preferences = $preferences;

        return $pushimo;
    }

    /** The same service with short waits: an alert must never hold up the app. */
    public function quick(): self
    {
        $config = ['timeout' => min(5.0, (float) ($this->config['timeout'] ?? 5)), 'max_retries' => min(1, (int) ($this->config['max_retries'] ?? 1))] + $this->config;

        return self::make($config, $this->connection(), $this->status(), $this->history(), $this->preferences());
    }

    public function sendMessage(PushimoMessage $message): SendResult
    {
        // A copy made by withKey() sends for somebody else's account: that is not part of this history.
        if ($this->history === null) {
            return parent::sendMessage($message);
        }
        $event = $message instanceof EventMessage ? $message->event : History::CODE;
        $uid = $message instanceof EventMessage ? $message->uid : null;
        $priority = $message->priority instanceof \Pushimo\Priority ? $message->priority->value : ($message->priority ?? 'normal');
        try {
            $result = parent::sendMessage($message);
        } catch (PushimoException $e) {
            $this->history->record($event, $message->title, 'failed', $e->errorCode, $priority, null, $uid);
            $this->status()->noteError($e);
            throw $e;
        }
        // A task that is still open in the TODO list is not sent a second time: no line for it.
        if ($event !== History::MANUAL || !$result->deduplicated || $result->devices !== 0) {
            $this->history->record($event, $message->title, 'sent', null, $priority, $result->devices, $uid);
        }
        $this->status()->noteSuccess($result->quota);

        return $result;
    }

    protected function makeClient(): Client
    {
        $key = $this->connection !== null ? $this->connection->key() : ($this->config['api_key'] ?? null);

        return new Client(\is_string($key) ? $key : null, $this->clientOptions());
    }

    protected function clientOptions(): array
    {
        $source = $this->preferences?->source();

        // "transport" only exists in the tests of this package.
        return array_filter(['source' => $source, 'transport' => $this->config['transport'] ?? null]) + parent::clientOptions();
    }

    private function connection(): Connection
    {
        return $this->connection ?? throw new \LogicException('Use ConnectedPushimo::make().');
    }

    private function status(): AccountStatus
    {
        return $this->status ?? throw new \LogicException('Use ConnectedPushimo::make().');
    }

    private function history(): History
    {
        return $this->history ?? throw new \LogicException('Use ConnectedPushimo::make().');
    }

    private function preferences(): Preferences
    {
        return $this->preferences ?? throw new \LogicException('Use ConnectedPushimo::make().');
    }
}
