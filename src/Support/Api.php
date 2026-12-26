<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Support;

use Illuminate\Contracts\Config\Repository;
use Pushimo\Client;
use Pushimo\Exception\ConnectionException;
use Pushimo\Exception\PushimoException;
use Pushimo\Http\CurlTransport;
use Pushimo\Http\Request;
use Pushimo\Http\Transport;
use Pushimo\LaravelDashboard\DashboardServiceProvider;

/** The few requests the SDK does not have: this app's own key and its website checks. */
class Api
{
    public function __construct(private readonly Repository $config)
    {
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     *
     * @throws PushimoException
     */
    public function call(string $method, string $path, #[\SensitiveParameter] ?string $key, #[\SensitiveParameter] ?array $body = null, float $timeout = 10): array
    {
        $base = $this->config->get('pushimo.base_url'); // Local testing only, like the transport.
        $transport = $this->config->get('pushimo.transport');
        $request = new Request(
            $method,
            rtrim(\is_string($base) && $base !== '' ? $base : Client::DEFAULT_BASE_URL, '/') . '/' . $path,
            ($key === null ? [] : ['Authorization' => 'Bearer ' . $key]) + ['Accept' => 'application/json', 'Content-Type' => 'application/json', 'User-Agent' => 'pushimo-laravel-dashboard/' . DashboardServiceProvider::VERSION],
            $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR),
        );
        try {
            $response = ($transport instanceof Transport ? $transport : new CurlTransport())->send($request, $timeout, min(5, $timeout));
        } catch (\Throwable $e) {
            throw new ConnectionException('Could not reach Pushimo.', 'connection_error', previous: $e);
        }
        $json = json_decode($response->body, true);
        $json = \is_array($json) ? $json : [];
        if ($response->status < 200 || $response->status > 299) {
            $error = \is_array($json['error'] ?? null) ? $json['error'] : [];
            throw new PushimoException(
                \is_string($error['message'] ?? null) ? $error['message'] : 'Pushimo could not complete the request. Please try again.',
                \is_string($error['code'] ?? null) ? $error['code'] : 'http_' . $response->status,
                $response->status,
            );
        }

        return \is_array($json['data'] ?? null) ? $json['data'] : [];
    }
}
