<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Encryption\Encrypter;

/** The API key of this app: PUSHIMO_API_KEY in .env, or else the one connected in the dashboard. */
class Connection
{
    private const PATTERN = '/^pak_live_[A-Za-z0-9]{16,100}$/';

    public function __construct(
        private readonly Settings $settings,
        private readonly Encrypter $encrypter,
        private readonly Repository $config,
    ) {
    }

    public function key(): ?string
    {
        return $this->envKey() ?? $this->savedKey();
    }

    public function isConnected(): bool
    {
        return $this->key() !== null;
    }

    /** With a key in .env there is nothing to connect or disconnect in the dashboard. */
    public function managedByEnv(): bool
    {
        return $this->envKey() !== null;
    }

    /** A key is saved but can't be read any more: APP_KEY changed. */
    public function isUnreadable(): bool
    {
        return $this->envKey() === null && $this->settings->get('api_key') !== null && $this->savedKey() === null;
    }

    public function hint(): string
    {
        $key = $this->key();

        return $key === null ? '' : 'pak_live_••••' . substr($key, -4);
    }

    public function connectedAt(): ?int
    {
        $at = $this->settings->get('connected_at');

        return $this->managedByEnv() || $at === null ? null : (int) $at;
    }

    /** @param bool $own true when the key was made for this app only, from a connect code */
    public function save(#[\SensitiveParameter] string $key, bool $own = false): void
    {
        $this->settings->save(['api_key' => $this->encrypter->encrypt($key, false), 'connected_at' => now()->getTimestamp(), 'own_key' => $own ?: null]);
    }

    /** The saved key when it belongs to this app only, so disconnecting may delete it on Pushimo too. */
    public function ownKey(): ?string
    {
        return $this->settings->get('own_key') === true ? $this->savedKey() : null;
    }

    public function forget(): void
    {
        $this->settings->save(['api_key' => null, 'connected_at' => null, 'own_key' => null]);
    }

    /** What is wrong with a pasted key, or null when it looks right. */
    public static function problem(#[\SensitiveParameter] string $key): ?string
    {
        return match (true) {
            $key === '' => 'Paste your code or API key first.',
            stripos($key, 'PUSHIMO-') === 0 => 'This is your User Key. It only links phones in the Pushimo app. Paste an API key (pak_live_…) here.',
            str_starts_with($key, 'pwk_') => 'This is a WordPress site key. Create an API key (pak_live_…) for this app.',
            preg_match(self::PATTERN, $key) !== 1 => 'This does not look like an API key. It starts with pak_live_. Copy it again from your Pushimo dashboard.',
            default => null,
        };
    }

    private function envKey(): ?string
    {
        $key = $this->config->get('pushimo.api_key');

        return \is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    private function savedKey(): ?string
    {
        $stored = $this->settings->get('api_key');
        if (!\is_string($stored)) {
            return null;
        }
        try {
            return (string) $this->encrypter->decrypt($stored, false);
        } catch (\Throwable) {
            return null;
        }
    }
}
