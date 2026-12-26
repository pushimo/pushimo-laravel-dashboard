<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Pushimo\Exception\PushimoException;
use Pushimo\Laravel\Pushimo;
use Pushimo\LaravelDashboard\Events\EventMessage;
use Pushimo\LaravelDashboard\Support\SafeCache;
use Pushimo\LaravelDashboard\Support\Text;

/** The "Send a push" page: somebody who may open the dashboard writes a notification and sends it. */
class ManualPush
{
    public const TODO = 'TODO';
    public const PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High'];
    public const MAX = ['source' => 100, 'title' => 250, 'message' => 4000, 'url' => 2048, 'image_url' => 2048];

    private const LABELS = ['source' => 'Source', 'title' => 'Title', 'message' => 'Message', 'url' => 'Link', 'image_url' => 'Image link'];
    private const MAX_PHONES = 20;
    private const PER_MINUTE = 20;
    private const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D';

    public function __construct(
        private readonly Pushimo $pushimo,
        private readonly AccountStatus $status,
        private readonly Settings $settings,
        private readonly History $history,
        private readonly SafeCache $cache,
    ) {
    }

    /**
     * Plain text of the expected type and nothing else, whatever was posted.
     *
     * @param array<array-key, mixed> $raw
     *
     * @return array{source: string, title: string, message: string, url: string, image_url: string, priority: string, id: string, devices: list<string>, todo: bool}
     */
    public static function clean(array $raw): array
    {
        $text = static fn (string $name): string => \is_string($raw[$name] ?? null) && mb_check_encoding($raw[$name], 'UTF-8') ? $raw[$name] : '';
        $line = static fn (string $name): string => trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', strip_tags($text($name))));
        $message = str_replace(["\r\n", "\r"], "\n", strip_tags($text('message')));
        $priority = $text('priority');
        $devices = [];
        foreach (\is_array($raw['devices'] ?? null) ? $raw['devices'] : [] as $id) {
            if (\is_string($id) && preg_match('/^dev_[0-9A-Z]{26}$/D', $id) === 1) {
                $devices[$id] = $id;
            }
        }

        return [
            'source' => $line('source'),
            'title' => $line('title'),
            'message' => trim((string) preg_replace('/[^\P{Cc}\n\t]+/u', '', $message)),
            'url' => trim($text('url')),
            'image_url' => trim($text('image_url')),
            'priority' => isset(self::PRIORITIES[$priority]) ? $priority : 'normal',
            'id' => strtolower($text('id')),
            'devices' => array_values($devices),
            'todo' => !empty($raw['todo']),
        ];
    }

    /**
     * @param array{source: string, title: string, message: string, url: string, image_url: string, priority: string, id: string, devices: list<string>, todo: bool} $in from clean()
     *
     * @return array{ok: bool, text: string, plans: bool}
     */
    public function send(array $in, string $user): array
    {
        $problem = $this->problem($in);
        if ($problem === null && ($this->cache->count('push', 60) ?? $this->history->countSince(History::MANUAL, 60)) > self::PER_MINUTE) {
            $problem = 'That was a lot of pushes in a minute. Wait a moment, then try again.';
        }
        if ($problem !== null) {
            return self::failed($problem);
        }

        $todo = $in['todo'] || strcasecmp($in['source'], self::TODO) === 0;
        $source = $todo ? self::TODO : $in['source'];
        $message = new EventMessage(
            title: $in['title'],
            message: $in['message'] ?: null,
            priority: $in['priority'],
            url: $in['url'] ?: null,
            imageUrl: $in['image_url'] ?: null,
            metadata: ['event' => History::MANUAL, 'platform' => 'laravel'],
            source: $source,
            devices: $in['devices'],
        );
        // The same form sent twice (double click, or again after a timeout) is one push and one line in the history.
        $unique = sha1($in['id'] . '|' . json_encode(['source' => $source] + $in));
        $message->event = History::MANUAL;
        $message->uid = substr($unique, 0, 26);
        $message->dedupeKey = 'manual-' . $unique;

        try {
            $sent = $this->pushimo->sendMessage($message);
        } catch (PushimoException $e) {
            return self::failed(self::reason($e), $e->errorCode === 'quota_exceeded');
        }
        if (!$todo) {
            $this->rememberSource($user, $source);
        }
        if ($todo && $sent->deduplicated && (int) $sent->devices === 0) {
            return self::sent('This task is already in your TODO list, so it was not added again.');
        }

        return self::sent(match (true) {
            $sent->devices === 0 => 'Pushimo accepted your push, but no phone is linked yet. Install the Pushimo app and enter your User Key in it.',
            default => ($todo ? 'Your task is on its way to the TODO list on ' : 'Your push is on its way to ') . ((int) $sent->devices > 1 ? $sent->devices . ' phones.' : '1 phone.'),
        });
    }

    /**
     * Phones that can be chosen: only the ones that receive notifications, or the push would go to every phone.
     *
     * @return array<string, string> id => name
     */
    public function phones(): array
    {
        $phones = array_filter($this->status->get()['phones'] ?? [], static fn (array $phone): bool => $phone['on']);

        return \array_slice(array_column($phones, 'name', 'id'), 0, self::MAX_PHONES);
    }

    /** What this person typed as the source last time, or the address of the app. */
    public function lastSource(string $user, string $host): string
    {
        $source = $this->sources()[$user] ?? '';

        return \is_string($source) && $source !== '' ? $source : mb_substr((string) preg_replace('/^www\./', '', $host), 0, self::MAX['source']);
    }

    private function rememberSource(string $user, string $source): void
    {
        $sources = $this->sources();
        if (($sources[$user] ?? '') === $source) {
            return;
        }
        unset($sources[$user]);
        try {
            $this->settings->save(['push_sources' => \array_slice($sources, -99, null, true) + [$user => $source]]);
        } catch (\Throwable) {
            // The push is on its way; only the memory of the field is lost.
        }
    }

    /** @return array<array-key, mixed> */
    private function sources(): array
    {
        $sources = $this->settings->get('push_sources');

        return \is_array($sources) ? $sources : [];
    }

    /** @param array{source: string, title: string, message: string, url: string, image_url: string, priority: string, id: string, devices: list<string>, todo: bool} $in */
    private function problem(array $in): ?string
    {
        if (preg_match(self::UUID, $in['id']) !== 1) {
            return 'This page was open for too long. Please send it again.';
        }
        if ($in['title'] === '') {
            return 'Write a title.';
        }
        if ($in['source'] === '' && !$in['todo']) {
            return 'Write a source.';
        }
        foreach (self::MAX as $name => $max) {
            if (mb_strlen($in[$name]) > $max) {
                return self::LABELS[$name] . ' is too long: ' . number_format($max) . ' characters at most.';
            }
        }
        if ($in['url'] !== '' && !self::isUrl($in['url'], ['http', 'https'])) {
            return 'The link must be a full address that starts with https:// or http://.';
        }
        if ($in['image_url'] !== '' && !self::isUrl($in['image_url'], ['https'])) {
            return 'The image link must be a full address that starts with https://.';
        }
        // A phone that is gone must not turn into "all phones".
        if (array_diff($in['devices'], array_keys($this->phones()))) {
            return 'One of the chosen phones is no longer linked. Choose the phones again.';
        }

        return null;
    }

    /** @param list<string> $schemes */
    private static function isUrl(string $url, array $schemes): bool
    {
        $parts = parse_url($url);

        return \is_array($parts) && !empty($parts['host']) && \in_array(strtolower($parts['scheme'] ?? ''), $schemes, true)
            && !isset($parts['user']) && !isset($parts['pass']) && preg_match('/[\s<>"\p{Cc}]/u', $url) === 0;
    }

    private static function reason(PushimoException $e): string
    {
        return match ($e->errorCode) {
            'timeout' => 'Pushimo did not answer in time. Send it again: the same push is never delivered twice.',
            'rate_limited' => 'Too many pushes in a short time. Wait a minute, then try again.',
            'quota_exceeded' => 'You have reached the monthly limit of your Pushimo plan. Notifications start again when it resets, or right after an upgrade.',
            default => Text::error($e),
        };
    }

    /** @return array{ok: bool, text: string, plans: bool} */
    private static function sent(string $text): array
    {
        return ['ok' => true, 'text' => $text, 'plans' => false];
    }

    /** @return array{ok: bool, text: string, plans: bool} */
    private static function failed(string $text, bool $plans = false): array
    {
        return ['ok' => false, 'text' => $text, 'plans' => $plans];
    }
}
