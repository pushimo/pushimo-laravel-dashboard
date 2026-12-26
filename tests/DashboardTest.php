<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pushimo\Exception\ConnectionException;
use Pushimo\Http\Response;
use Pushimo\LaravelDashboard\Connection;
use Pushimo\LaravelDashboard\History;
use Pushimo\LaravelDashboard\Preferences;
use Pushimo\LaravelDashboard\Settings;

final class DashboardTest extends TestCase
{
    public function testConnectChecksTheKeyAndStoresItEncrypted(): void
    {
        $own = 'pak_live_' . str_repeat('b', 32);
        $this->api->answers = [new Response(201, [], (string) json_encode(['data' => ['id' => 'key_1', 'label' => 'Laravel: localhost', 'api_key' => $own]]))];
        $this->admin()->post('/pushimo/connect', ['api_key' => ' ' . self::KEY . ' '])->assertRedirect('/pushimo');

        self::assertSame('Bearer ' . self::KEY, $this->api->requests[0]->headers['Authorization']);
        self::assertSame(['shop_url' => 'http://localhost', 'platform' => 'laravel'], json_decode((string) $this->api->requests[0]->body, true));
        self::assertSame('Bearer ' . $own, $this->api->lastKey());
        self::assertSame($own, $this->app->make(Connection::class)->key(), 'The pasted key is swapped for a key of this app.');
        $stored = (string) DB::table(Settings::TABLE)->where('name', 'api_key')->value('value');
        self::assertNotSame('', $stored);
        self::assertStringNotContainsString($own, $stored);

        $page = $this->get('/pushimo')->assertOk()->assertSee('Northwind Labs')->assertSee('API Pro')->assertSee('10,000')->assertSee('121');
        self::assertStringNotContainsString($own, (string) $page->getContent());
        self::assertCount(2, $this->api->requests, 'The account of the check is used, not asked for again.');
    }

    public function testWrongKeysAreNotSaved(): void
    {
        $this->admin();
        foreach (['', 'PUSHIMO-ABCD-1234', 'pwk_123', 'pak_live_short', ['x']] as $key) {
            $this->post('/pushimo/connect', ['api_key' => $key])->assertRedirect('/pushimo');
        }
        self::assertSame([], $this->api->requests);

        $this->api->answers = [RecordingTransport::error(401, 'invalid_api_key')];
        $this->post('/pushimo/connect', ['api_key' => self::KEY]);
        self::assertStringContainsString('does not accept this API key', session('pushimo_toast')['text']);

        $this->api->answers = [RecordingTransport::error(403, 'activation_limit_reached', 'Your plan allows 1 website, and it is already in use.')];
        $this->post('/pushimo/connect', ['api_key' => self::KEY]);
        self::assertSame('Your plan allows 1 website, and it is already in use.', session('pushimo_toast')['text']);
        self::assertFalse($this->app->make(Connection::class)->isConnected());
    }

    public function testConnectWithACode(): void
    {
        $code = 'pcc_' . str_repeat('a', 32);
        $this->api->answers = [new Response(201, [], (string) json_encode(['data' => ['id' => 'key_1', 'label' => 'Laravel: localhost', 'api_key' => self::KEY]]))];
        $this->admin()->post('/pushimo/connect', ['api_key' => ' ' . $code . ' '])->assertRedirect('/pushimo');

        self::assertSame('http://127.0.0.1:9/v1/shops/connection', $this->api->requests[0]->url);
        self::assertSame(['connect_code' => $code, 'shop_url' => 'http://localhost', 'platform' => 'laravel'], json_decode((string) $this->api->requests[0]->body, true));
        self::assertSame(self::KEY, $this->app->make(Connection::class)->key());
        $this->get('/pushimo')->assertSee('Northwind Labs');

        $this->post('/pushimo/disconnect');
        $last = end($this->api->requests);
        self::assertSame(['DELETE', 'Bearer ' . self::KEY], [$last->method, $last->headers['Authorization']]);
        self::assertFalse($this->app->make(Connection::class)->isConnected());
    }

    public function testRefusedCodesAreExplained(): void
    {
        $this->admin()->post('/pushimo/connect', ['api_key' => 'pcc_short']);
        self::assertSame([], $this->api->requests);
        self::assertStringContainsString('not complete', session('pushimo_toast')['text']);

        $this->api->answers = [RecordingTransport::error(401, 'invalid_token', 'This connect code is unknown.')];
        $this->post('/pushimo/connect', ['api_key' => 'pcc_' . str_repeat('a', 32)]);
        self::assertSame('This connect code is unknown.', session('pushimo_toast')['text']);

        $this->api->answers = [new ConnectionException('down', 'connection_error')];
        $this->post('/pushimo/connect', ['api_key' => 'pcc_' . str_repeat('a', 32)]);
        self::assertStringContainsString('Could not reach Pushimo', session('pushimo_toast')['text']);
        self::assertFalse($this->app->make(Connection::class)->isConnected());
    }

    public function testAKeyPastedInVersion1IsNeverDeletedOnPushimo(): void
    {
        $this->connect();
        $this->admin()->post('/pushimo/disconnect');
        self::assertSame([], $this->api->requests);
    }

    public function testTheKeyInEnvWins(): void
    {
        $this->connect();
        config(['pushimo.api_key' => 'pak_live_fromenvfromenvfromenv']);

        $this->admin()->post('/pushimo/connect', ['api_key' => self::KEY]);
        self::assertSame([], $this->api->requests);
        $this->get('/pushimo')->assertSee('.env')->assertDontSee('Disconnect this app');
        self::assertSame('Bearer pak_live_fromenvfromenvfromenv', $this->api->lastKey());
    }

    public function testDisconnectDeletesTheKeyAndKeepsTheSettings(): void
    {
        $this->connect();
        $this->app->make(Settings::class)->save(['source' => 'Shop']);

        $this->admin()->post('/pushimo/disconnect')->assertRedirect('/pushimo');

        self::assertDatabaseMissing(Settings::TABLE, ['name' => 'api_key']);
        self::assertSame('Shop', $this->app->make(Preferences::class)->source());
        $this->get('/pushimo')->assertSee('Connect this app to Pushimo');
    }

    public function testTheAccountIsCachedAndFollowsEachPush(): void
    {
        $this->connect();
        $this->admin()->get('/pushimo')->assertSee('Northwind Labs');
        $this->nextRequest();
        $this->get('/pushimo');
        self::assertCount(1, $this->api->requests);

        $this->post('/pushimo/refresh')->assertRedirect('/pushimo');
        self::assertCount(2, $this->api->requests);
    }

    public function testOldNumbersStayWhilePushimoCantBeReached(): void
    {
        $this->connect();
        $this->admin()->get('/pushimo');
        $this->travel(10)->minutes();
        $this->nextRequest();
        $this->api->answers = [new ConnectionException('down', 'connection_error')];

        $this->get('/pushimo')->assertOk()->assertSee('Northwind Labs')->assertSee('Pushimo unreachable');
    }

    public function testARevokedKeyIsShown(): void
    {
        $this->connect();
        $this->api->answers = [RecordingTransport::error(401, 'api_key_revoked')];

        $this->admin()->get('/pushimo')->assertOk()->assertSee('Key not accepted');
    }

    public function testTestNotification(): void
    {
        $this->connect();
        $this->admin()->post('/pushimo/test');

        self::assertSame('It works!', $this->api->pushes()[0]['title']);
        self::assertSame([['test', 'sent', null]], $this->history());
        self::assertSame('Test sent. Look at your phone.', session('pushimo_toast')['text']);

        $this->api->devices = 0;
        $this->post('/pushimo/test');
        self::assertStringContainsString('no phone is linked', session('pushimo_toast')['text']);
    }

    public function testSwitches(): void
    {
        $this->admin()->postJson('/pushimo/events', ['event' => 'app.error', 'on' => false])->assertExactJson(['on' => false]);
        $this->postJson('/pushimo/events', ['event' => 'unknown', 'on' => true])->assertStatus(422);
        $this->nextRequest();
        $this->get('/pushimo/events')->assertSee('3 of 4 on');

        // Without JavaScript the whole form is sent.
        $this->post('/pushimo/events', ['events' => ['app.error']])->assertRedirect('/pushimo/events');
        $this->nextRequest();
        $this->get('/pushimo/events')->assertSee('1 of 4 on');
    }

    public function testSettings(): void
    {
        $this->connect();
        $this->admin()->get('/pushimo/settings')->assertSee('Work phone');
        $this->post('/pushimo/settings', [
            'source' => str_repeat('x', 90), 'show_people' => '1', 'has_phones' => '1',
            'quiet' => ['enabled' => '1', 'start' => '99', 'end' => '6', 'level' => 'hack'],
            'phones' => ['errors' => [self::PHONE_2, '<script>', ['x']], 'unknown' => [self::PHONE]],
        ])->assertRedirect('/pushimo/settings');

        $this->nextRequest();
        $saved = $this->app->make(Preferences::class);
        self::assertSame(60, mb_strlen((string) $saved->source()));
        self::assertTrue($saved->showsPeople());
        self::assertFalse($saved->showsErrors());
        self::assertSame(['enabled' => true, 'start' => 23, 'end' => 6, 'level' => 'normal'], $saved->quiet());
        self::assertSame([self::PHONE_2], $saved->phones('errors'));
        self::assertSame([], $saved->phones('unknown'));
    }

    public function testHistoryIsFilteredAndPaginatedOnTheServer(): void
    {
        $history = $this->app->make(History::class);
        for ($i = 1; $i <= 30; $i++) {
            $history->record('app.error', "Error {$i}", 'sent');
        }
        $history->record('code', '100% <b>done</b>', 'failed', 'quota_exceeded');

        $this->admin()->get('/pushimo/notifications')->assertSee('100% &lt;b&gt;done&lt;/b&gt;', false)->assertSee('Page 1 of 2')->assertDontSee('Error 6<', false);
        $this->get('/pushimo/notifications?page=2')->assertSee('Error 6<', false);
        $this->get('/pushimo/notifications?status=failed')->assertSee('done')->assertSee('The notification limit of your plan was reached.')->assertDontSee('Error 30');
        $this->get('/pushimo/notifications?group=errors&q=Error 30')->assertSee('Error 30')->assertDontSee('Error 29');
        $this->get('/pushimo/notifications?q=%25')->assertSee('done')->assertDontSee('Error 30');
        $this->get('/pushimo/notifications?status[]=x&group=nope&days=9&page=99')->assertOk();

        $this->post('/pushimo/notifications/clear')->assertRedirect('/pushimo/notifications');
        self::assertSame([], $this->history());
    }

    public function testHistoryKeepsTheNewestLines(): void
    {
        $history = new History(3);
        foreach (range(1, 5) as $i) {
            $history->record('code', "Push {$i}", 'sent');
        }
        $history->trim();
        self::assertCount(3, $this->history());
        self::assertDatabaseHas('pushimo_dashboard_notifications', ['title' => 'Push 5']);
        self::assertDatabaseMissing('pushimo_dashboard_notifications', ['title' => 'Push 2']);
    }

    public function testDarkModeIsRemembered(): void
    {
        $this->admin()->get('/pushimo')->assertSee('data-theme="light"', false);
        $this->post('/pushimo/theme', ['theme' => 'dark'])->assertCookie('pushimo_dashboard_theme', 'dark');
        $this->withCookie('pushimo_dashboard_theme', 'dark')->get('/pushimo')->assertSee('data-theme="dark"', false);
        $this->withCookie('pushimo_dashboard_theme', '"><script>')->get('/pushimo')->assertSee('data-theme="light"', false);
    }

    public function testMissingTablesShowWhatToDo(): void
    {
        Schema::drop('pushimo_dashboard_settings');
        Schema::drop('pushimo_dashboard_notifications');
        Cache::flush();
        $this->nextRequest();

        foreach (['', '/events', '/notifications', '/settings'] as $page) {
            $this->admin()->get('/pushimo' . $page)->assertOk()->assertSee('pushimo-dashboard:install');
        }
    }

    public function testWithoutACacheEverythingStillWorks(): void
    {
        config(['cache.default' => 'broken', 'cache.stores.broken' => ['driver' => 'nothing']]);
        Cache::forgetDriver('broken');
        $this->connect();
        $this->nextRequest();

        $this->admin()->get('/pushimo')->assertOk()->assertSee('Northwind Labs');
        $this->post('/pushimo/test');
        self::assertSame([['test', 'sent', null]], $this->history());
    }

    public function testInstallCommand(): void
    {
        config(['pushimo-dashboard.emails' => '']);
        $this->artisan('pushimo-dashboard:install', ['--no-interaction' => true])
            ->expectsOutputToContain('PUSHIMO_DASHBOARD_EMAILS')
            ->assertSuccessful();
        @unlink(config_path('pushimo-dashboard.php'));
    }
}
