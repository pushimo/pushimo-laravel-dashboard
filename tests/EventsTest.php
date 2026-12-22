<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

require_once __DIR__ . '/Fixtures.php';

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\QueueBusy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Pushimo\Exception\ConnectionException;
use Pushimo\Facades\Pushimo;
use Pushimo\Laravel\Pushimo as Service;
use Pushimo\LaravelDashboard\Events\Catalog;
use Pushimo\LaravelDashboard\Jobs\SendPush;
use Pushimo\LaravelDashboard\Settings;

final class EventsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('pushimo-dashboard.events', [
            'new-order' => [
                'event' => OrderPlaced::class,
                'title' => 'New order #{order.id}',
                'message' => '{order.items} items, {order.missing}paid: {order.paid}',
                'url' => '/orders/{order.id}',
                'priority' => 'high',
            ],
            'broken' => 'not an event',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->connect();
        $this->nextRequest();
    }

    private function report(\Throwable $e): void
    {
        $this->app->make(ExceptionHandler::class)->report($e);
    }

    private function on(string $event): void
    {
        $this->app->make(Catalog::class)->switch([$event => true]);
    }

    public function testAnErrorAlertsOnceAnHour(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->report(new \RuntimeException('Payment service is down'));
            $this->nextRequest();
        }
        self::assertCount(1, $this->api->pushes());
        $push = $this->api->pushes()[0];
        self::assertSame('Error: RuntimeException', $push['title']);
        self::assertStringContainsString('Payment service is down', $push['message']);
        self::assertSame('high', $push['priority']);
        self::assertSame('My shop', $push['source']);

        $this->travel(61)->minutes();
        $this->report(new \LogicException('Another one'));
        self::assertCount(2, $this->api->pushes());
    }

    public function testValuesOfDatabaseQueriesStayOut(): void
    {
        try {
            DB::table('nothing')->where('card', '4242424242424242')->get();
        } catch (\Throwable $e) {
            $this->report($e);
        }
        self::assertStringContainsString('Database error', $this->api->pushes()[0]['message']);
        self::assertStringNotContainsString('4242', (string) json_encode($this->api->pushes()));
    }

    public function testErrorTextsCanBeHidden(): void
    {
        $this->app->make(Settings::class)->save(['show_errors' => false]);
        $this->report(new \RuntimeException('secret'));
        self::assertStringNotContainsString('secret', $this->api->pushes()[0]['message']);
        self::assertStringContainsString('EventsTest.php:', $this->api->pushes()[0]['message']);
    }

    public function testIgnoredAndSwitchedOffErrors(): void
    {
        config(['pushimo-dashboard.ignore_exceptions' => [\DomainException::class]]);
        $this->report(new \DomainException());
        $this->app->make(Catalog::class)->switch(['app.error' => false]);
        $this->report(new \RuntimeException());
        self::assertSame([], $this->api->pushes());
    }

    public function testNothingHappensWithoutAKey(): void
    {
        $this->app->make(\Pushimo\LaravelDashboard\Connection::class)->forget();
        $this->report(new \RuntimeException());
        self::assertSame([], $this->api->requests);
        self::assertSame([], $this->history());
    }

    public function testAFailedJobAlertsOnceAndNotAsAnErrorToo(): void
    {
        config(['queue.default' => 'database', 'queue.connections.database' => ['driver' => 'database', 'table' => 'jobs', 'queue' => 'default', 'retry_after' => 90], 'queue.failed.driver' => 'null']);
        $this->app['db']->connection()->getSchemaBuilder()->create('jobs', function ($t): void {
            $t->id();
            $t->string('queue');
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });
        dispatch(new SendInvoice());
        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0]);

        self::assertSame([['job.failed', 'sent', null]], $this->history());
        self::assertSame('Job failed: SendInvoice', $this->api->pushes()[0]['title']);
        self::assertStringContainsString('Mail server timed out', $this->api->pushes()[0]['message']);
        self::assertStringContainsString('Queue: default', $this->api->pushes()[0]['message']);
    }

    public function testAFailedScheduledTask(): void
    {
        $schedule = $this->app->make(Schedule::class);
        $schedule->call(static fn () => throw new \RuntimeException('Disk full'))->name('nightly-backup')->everyMinute();
        $schedule->exec("'false' 'artisan' backup:run --all")->everyMinute();
        $this->artisan('schedule:run');

        $titles = array_column($this->api->pushes(), 'title');
        sort($titles);
        self::assertSame(['Scheduled task failed: backup:run', 'Scheduled task failed: nightly-backup'], $titles);
    }

    public function testUsersAndLogins(): void
    {
        event(new Registered($this->user('new@example.com', 7)));
        event(new Login('web', $this->user('new@example.com', 7), false));
        event(new Login('web', $this->user(), false));
        event(new Lockout(Request::create('/login', server: ['REMOTE_ADDR' => '203.0.113.9'])));
        event(new Failed('web', null, []));

        self::assertSame(['user.registered', 'admin.login', 'login.lockout'], array_column($this->history(), 0));
        self::assertSame('User #7', $this->api->pushes()[0]['message']);
        self::assertStringNotContainsString('example.com', (string) json_encode($this->api->pushes()));
        self::assertStringNotContainsString('203.0.113.9', (string) json_encode($this->api->pushes()));

        $this->app->make(Settings::class)->save(['show_people' => true]);
        event(new Registered($this->user('new@example.com', 8)));
        self::assertSame('Ada Byron, new@example.com', $this->api->pushes()[3]['message']);
    }

    public function testApplicationEvents(): void
    {
        $this->on('database.migrated');
        event(new MigrationsEnded('up'));
        event(new MigrationsEnded('down'));
        event(new QueueBusy('redis', 'mail', 1500));
        self::assertSame(['database.migrated', 'queue.busy'], array_column($this->history(), 0));
        self::assertSame('1,500 jobs are waiting.', $this->api->pushes()[1]['message']);
    }

    public function testYourOwnEvents(): void
    {
        event(new OrderPlaced((object) ['id' => 1042, 'items' => 3, 'paid' => true]));

        $push = $this->api->pushes()[0];
        self::assertSame('New order #1042', $push['title']);
        self::assertSame('3 items, paid: yes', $push['message']);
        self::assertSame('http://localhost/orders/1042', $push['url']);
        self::assertSame('high', $push['priority']);
        $this->admin()->get('/pushimo/events')->assertSee('New Order')->assertSee('1 of 1 on');
    }

    public function testQuietHoursSkipLessUrgentAlerts(): void
    {
        $this->app->make(Settings::class)->save(['quiet' => ['enabled' => true, 'start' => 22, 'end' => 7, 'level' => 'normal']]);
        $this->travelTo(now()->setTime(23, 30));
        event(new Registered($this->user()));
        $this->report(new \RuntimeException());
        self::assertSame([['user.registered', 'skipped', 'quiet_hours'], ['app.error', 'sent', null]], $this->history());

        $this->travelTo(now()->addDay()->setTime(7, 0));
        event(new Registered($this->user()));
        self::assertCount(2, $this->api->pushes());
    }

    public function testTheHourlyLimit(): void
    {
        config(['pushimo-dashboard.hourly_limit' => 2]);
        for ($i = 0; $i < 6; $i++) {
            event(new Registered($this->user()));
        }
        self::assertCount(2, $this->api->pushes());
        self::assertSame(['user.registered', 'skipped', 'too_frequent'], $this->history()[2]);
        self::assertCount(3, $this->history());
    }

    public function testPhonesPerGroup(): void
    {
        $this->app->make(Settings::class)->save(['phones' => ['errors' => [self::PHONE_2]]]);
        $this->report(new \RuntimeException());
        event(new Registered($this->user()));
        self::assertSame([self::PHONE_2], $this->api->pushes()[0]['devices']);
        self::assertArrayNotHasKey('devices', $this->api->pushes()[1]);
    }

    public function testAnUnreachablePushimoNeverBreaksTheApp(): void
    {
        Route::get('boom', static fn () => throw new \RuntimeException('x'));
        $this->api->answers = [new ConnectionException('down', 'connection_error')];

        $this->get('/boom')->assertStatus(500);
        self::assertCount(1, $this->api->pushes());
        self::assertSame([['app.error', 'failed', 'connection_error']], $this->history());
    }

    public function testAlertsCanUseAQueue(): void
    {
        config(['pushimo-dashboard.queue' => 'alerts']);
        Queue::fake();
        event(new Registered($this->user()));
        self::assertSame([], $this->api->requests);
        Queue::assertPushedOn('alerts', SendPush::class);

        $job = Queue::pushed(SendPush::class)->first();
        $this->app->call([unserialize(serialize($job)), 'handle']);
        self::assertSame('New user', $this->api->pushes()[0]['title']);
        self::assertSame([['user.registered', 'sent', null]], $this->history());
    }

    public function testYourCodeSendsWithTheConnectedKey(): void
    {
        Pushimo::send(title: 'Hello');
        self::assertSame('Bearer ' . self::KEY, $this->api->lastKey());
        Notification::route('pushimo', 'default')->notify(new OrderShipped());
        Pushimo::withKey('pak_live_somebodyelsesomebodyelse')->send(title: 'For them');

        self::assertSame('Bearer pak_live_somebodyelsesomebodyelse', $this->api->lastKey());
        self::assertSame([['code', 'sent', null], ['code', 'sent', null]], array_slice($this->history(), 0, 2));
        self::assertDatabaseMissing('pushimo_dashboard_notifications', ['title' => 'For them']);
    }

    public function testTheNameAboveEachNotification(): void
    {
        $this->app->make(Settings::class)->save(['source' => 'Northwind']);
        Pushimo::send(title: 'Hello');
        self::assertSame('Northwind', $this->api->pushes()[0]['source']);
    }

    public function testTheFakeOfTheSdkStillWorks(): void
    {
        $fake = Pushimo::fake();
        Pushimo::send(title: 'Hello');
        $this->report(new \RuntimeException());
        self::assertSame([], $this->api->requests);
        self::assertSame($fake, $this->app->make(Service::class));
    }
}
