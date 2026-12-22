<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

use Pushimo\Exception\PushimoException;
use Pushimo\Http\Request;
use Pushimo\Http\Response;
use Pushimo\Http\Transport;

/** Records what would reach the API, and answers like it. */
final class RecordingTransport implements Transport
{
    /** @var list<Request> */
    public array $requests = [];

    /** @var list<Response|PushimoException> given first, then the normal answers */
    public array $answers = [];

    public int $devices = 1;

    public function send(Request $request, float $timeout, float $connectTimeout): Response
    {
        $this->requests[] = $request;
        $answer = array_shift($this->answers);
        if ($answer instanceof PushimoException) {
            throw $answer;
        }

        return $answer ?? (str_ends_with($request->url, '/account') ? self::account() : new Response(202, [], (string) json_encode(['data' => [
            'id' => 'ntf_1', 'source_id' => 'src_1', 'status' => 'queued', 'deduplicated' => false, 'devices' => $this->devices,
        ]])));
    }

    /**
     * The pushes that would be sent, without the account requests.
     *
     * @return list<array<string, mixed>>
     */
    public function pushes(): array
    {
        $sent = array_filter($this->requests, static fn (Request $r): bool => $r->method === 'POST');

        return array_values(array_map(static fn (Request $r): array => json_decode((string) $r->body, true, 16, JSON_THROW_ON_ERROR), $sent));
    }

    public function lastKey(): string
    {
        return end($this->requests)->headers['Authorization'];
    }

    public static function error(int $status, string $code, string $message = 'No.'): Response
    {
        return new Response($status, [], (string) json_encode(['error' => ['code' => $code, 'message' => $message]]));
    }

    public static function account(int $used = 121): Response
    {
        $phone = static fn (string $id, string $name, string $platform): array => ['id' => $id, 'name' => $name, 'platform' => $platform, 'model' => null, 'push_enabled' => true];

        return new Response(200, [], (string) json_encode(['data' => [
            'account' => ['id' => 'acc_01JD3K8Z9Q4W5E6R7T8Y9V0A1F', 'name' => 'Northwind Labs', 'email' => 'owner@example.com'],
            'plan' => ['key' => 'api_pro', 'name' => 'API Pro', 'paid' => true],
            'entitlements' => [
                'plan' => 'api_pro', 'status' => 'active', 'period_start' => '2026-12-01T00:00:00.000Z', 'period_end' => '2027-01-01T00:00:00.000Z', 'cancel_at_period_end' => false,
                'limits' => ['notifications' => 10000, 'send_rate_per_minute' => 60],
                'usage' => ['notifications' => $used],
            ],
            'devices' => ['limit' => 2, 'used' => 2, 'list' => [$phone(TestCase::PHONE, 'Pixel 9', 'android'), $phone(TestCase::PHONE_2, 'Work phone', 'android')]],
        ]]));
    }
}
