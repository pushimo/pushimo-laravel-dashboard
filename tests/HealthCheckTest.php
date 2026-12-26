<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

use Pushimo\Exception\ConnectionException;
use Pushimo\Http\Request;
use Pushimo\Http\Response;
use Pushimo\LaravelDashboard\HealthCheck;
use Pushimo\LaravelDashboard\Settings;

final class HealthCheckTest extends TestCase
{
    /** @param array<string, mixed> $monitoring */
    private static function answer(?string $reason = null, array $monitoring = []): Response
    {
        return new Response(200, [], (string) json_encode(['data' => [
            'available' => $reason === null,
            'reason' => $reason,
            'upgrade_url' => 'https://pushimo.com/pricing/#wordpress-plans',
            'monitoring' => $monitoring + ['enabled' => false, 'state' => 'unknown'],
        ]]));
    }

    /** @return list<Request> */
    private function asked(): array
    {
        return array_values(array_filter($this->api->requests, static fn (Request $r): bool => str_ends_with($r->url, '/shops/monitoring')));
    }

    public function testAFreeWebsiteSeesTheUpgrade(): void
    {
        $this->connect();
        $this->api->answers = [self::answer('plan')];
        $this->admin()->get('/pushimo/events')->assertOk()
            ->assertSeeInOrder(['Website Health Check', 'PRO', 'What is this?', 'Not monitored', 'See website plans'])
            ->assertSee('https://pushimo.com/pricing/#wordpress-plans')
            ->assertDontSee('value="enabled"', false);
        self::assertSame('GET http://127.0.0.1:9/v1/shops/monitoring', $this->api->requests[0]->method . ' ' . $this->api->requests[0]->url);
    }

    public function testAPaidWebsiteSeesTheLastResults(): void
    {
        $this->travelTo('2026-12-26 10:00:00');
        $this->connect();
        $this->api->answers = [self::answer(null, [
            'enabled' => true, 'state' => 'up', 'last_checked_at' => '2026-12-26T09:57:00.000Z', 'response_ms' => 212,
            'ssl' => ['enabled' => true, 'status' => 'ok', 'name' => 'app.example.com', 'days_left' => 9, 'expires_at' => '2027-01-04T10:00:00.000Z'],
            'domain' => ['enabled' => true, 'status' => 'unsupported', 'name' => 'example.com', 'days_left' => null, 'expires_at' => null],
        ])];
        $this->admin()->get('/pushimo/events')->assertOk()
            ->assertSeeInOrder(['Online', 'Last response time', '212 ms', 'Expires in 9 days · Jan 4, 2027', 'app.example.com', 'does not publish its expiry date'])
            ->assertDontSee('See website plans');

        // Kept for a while, so opening the page again does not ask Pushimo again.
        $this->get('/pushimo/events')->assertSee('Online');
        self::assertCount(1, $this->asked());

        // Without an answer the known results stay.
        $this->travel(6)->minutes();
        $this->api->answers = [new ConnectionException('down', 'connection_error')];
        $this->get('/pushimo/events')->assertOk()->assertSee('212 ms');
        self::assertCount(2, $this->asked());
    }

    public function testASwitchChangesOneCheck(): void
    {
        $this->connect();
        $this->app->make(Settings::class)->save(['phones' => ['health' => [self::PHONE]]]);
        $this->api->answers = [self::answer(null, ['enabled' => true, 'state' => 'up']), self::answer(null, ['enabled' => true, 'state' => 'up', 'ssl' => ['enabled' => true]])];
        $this->admin()->postJson('/pushimo/health', ['check' => 'ssl', 'on' => true])->assertOk()->assertJson(['error' => null])->assertSee('data-health', false);
        self::assertSame('PUT', $this->api->requests[1]->method);
        self::assertSame(['ssl' => true, 'shop_url' => 'http://localhost', 'enabled' => true, 'devices' => [self::PHONE]], json_decode((string) $this->api->requests[1]->body, true));
        self::assertTrue($this->app->make(HealthCheck::class)->isOn());

        $this->postJson('/pushimo/health', ['check' => 'price', 'on' => true])->assertStatus(422);
    }

    public function testItWorksWithoutJavaScript(): void
    {
        $this->connect();
        $this->api->answers = [self::answer(), self::answer(null, ['enabled' => true])];
        $this->admin()->post('/pushimo/health', ['checks' => ['enabled', 'domain']])->assertRedirect('/pushimo/events');
        $sent = json_decode((string) $this->api->requests[1]->body, true);
        self::assertSame([true, false, true], [$sent['enabled'], $sent['ssl'], $sent['domain']]);
        self::assertSame('Website Health Check saved.', session('pushimo_toast')['text']);
    }

    public function testARefusalIsExplainedAndTheCardFollowsThePlan(): void
    {
        $this->connect();
        $this->api->answers = [self::answer(), RecordingTransport::error(403, 'event_not_in_plan'), self::answer('plan')];
        $answer = $this->admin()->postJson('/pushimo/health', ['check' => 'enabled', 'on' => true])->assertOk()->json();
        self::assertSame('Website Health Check needs a paid website plan.', $answer['error']);
        self::assertStringContainsString('See website plans', $answer['html']);
    }

    public function testNewPhonesAreSentToPushimoOnlyWhenACheckIsOn(): void
    {
        $this->connect();
        $this->api->answers = [self::answer(null, ['enabled' => true, 'state' => 'up'])];
        $this->admin()->get('/pushimo/events');
        $this->api->answers = [self::answer(null, ['enabled' => true, 'state' => 'up'])];
        $this->post('/pushimo/settings', ['has_phones' => 1, 'phones' => ['health' => [self::PHONE_2]]])->assertRedirect('/pushimo/settings');
        $last = end($this->api->requests);
        self::assertSame('PUT', $last->method);
        self::assertSame([self::PHONE_2], json_decode((string) $last->body, true)['devices']);
    }

    public function testAKeyInTheEnvFileIsAskedToConnect(): void
    {
        config(['pushimo.api_key' => self::KEY]);
        $this->api->answers = [self::answer('reconnect')];
        $this->admin()->get('/pushimo/events')->assertOk()->assertSee('remove <code>PUSHIMO_API_KEY</code>', false);
    }

    public function testNothingIsAskedBeforeTheAppIsConnected(): void
    {
        $this->admin()->get('/pushimo/events')->assertOk()->assertSee('Connect this app first');
        self::assertSame([], $this->api->requests);
    }
}
