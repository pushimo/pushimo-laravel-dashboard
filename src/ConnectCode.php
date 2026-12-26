<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Pushimo\Exception\PushimoException;
use Pushimo\LaravelDashboard\Support\Api;

/** Swaps the one-time code of the Pushimo dashboard (pcc_…), or an API key, for this app's own key, which uses the website plan. */
class ConnectCode
{
    private const PATTERN = '/^pcc_[A-Za-z0-9]{32}$/';

    public function __construct(private readonly Api $api)
    {
    }

    public static function looksLike(string $value): bool
    {
        return str_starts_with($value, 'pcc_');
    }

    /**
     * The API key made for this app. The code works once, within 10 minutes, for the address it was made for.
     *
     * @throws PushimoException
     */
    public function redeem(#[\SensitiveParameter] string $code, string $appUrl): string
    {
        if (preg_match(self::PATTERN, $code) !== 1) {
            throw new PushimoException('This code is not complete. Copy it again from your Pushimo dashboard.', 'invalid_code');
        }

        return $this->connect(null, ['connect_code' => $code], $appUrl);
    }

    /**
     * The key made for this app from a pasted API key. The pasted key keeps working elsewhere and is not kept here.
     *
     * @throws PushimoException
     */
    public function exchange(#[\SensitiveParameter] string $key, string $appUrl): string
    {
        return $this->connect($key, [], $appUrl);
    }

    /** Deletes a key made for this app. Pushimo refuses to delete any other key here. */
    public function revoke(#[\SensitiveParameter] string $key): void
    {
        try {
            $this->api->call('DELETE', 'shops/connection', $key);
        } catch (PushimoException) {
            // Offline or already deleted: the app is disconnected on this side anyway.
        }
    }

    /** @param array<string, string> $proof */
    private function connect(#[\SensitiveParameter] ?string $key, #[\SensitiveParameter] array $proof, string $appUrl): string
    {
        $data = $this->api->call('POST', 'shops/connection', $key, $proof + ['shop_url' => $appUrl, 'platform' => 'laravel']);
        $own = $data['api_key'] ?? null;
        if (!\is_string($own) || Connection::problem($own) !== null) {
            throw new PushimoException('Pushimo sent an answer this dashboard does not understand. Please try again.', 'invalid_response');
        }

        return $own;
    }
}
