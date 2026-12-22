<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Pushimo\Laravel\PushimoServiceProvider;
use Pushimo\LaravelDashboard\Connection;
use Pushimo\LaravelDashboard\DashboardServiceProvider;
use Pushimo\LaravelDashboard\Models\Notification;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    use RefreshDatabase;

    public const KEY = 'pak_live_0123456789abcdefghijABCDEFGHIJ01';
    public const PHONE = 'dev_01JD3K8Z9Q4W5E6R7T8Y9V0A1D';
    public const PHONE_2 = 'dev_01JD3K8Z9Q4W5E6R7T8Y9V0A1E';

    protected RecordingTransport $api;

    protected function getPackageProviders($app): array
    {
        return [PushimoServiceProvider::class, DashboardServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->api = new RecordingTransport();
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('k', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('session.driver', 'array');
        $app['config']->set('pushimo', [
            'api_key' => null,
            'source' => 'My shop',
            'max_retries' => 0,
            // Nothing listens here: a test that loses its transport fails instead of sending.
            'base_url' => 'http://127.0.0.1:9/v1/',
            'transport' => $this->api,
        ]);
        $app['config']->set('pushimo-dashboard.emails', 'ada@example.com');
    }

    protected function connect(): void
    {
        $this->app->make(Connection::class)->save(self::KEY);
    }

    protected function user(string $email = 'ada@example.com', int $id = 42): User
    {
        return (new User())->forceFill(['id' => $id, 'name' => 'Ada Byron', 'email' => $email]);
    }

    protected function admin(): static
    {
        return $this->actingAs($this->user());
    }

    /** What a new request or the next job of a worker sees. */
    protected function nextRequest(): void
    {
        $this->app->forgetScopedInstances();
        foreach ($this->app['router']->getRoutes() as $route) {
            $route->flushController();
        }
    }

    /** @return list<array{string, string, ?string}> event, status and reason, oldest first */
    protected function history(): array
    {
        return Notification::query()->orderBy('id')->get()->map(static fn (Notification $n): array => [$n->event, $n->status, $n->reason])->all();
    }
}
