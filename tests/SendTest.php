<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Pushimo\Exception\ConnectionException;
use Pushimo\Http\Response;
use Pushimo\LaravelDashboard\Settings;

final class SendTest extends TestCase
{
    private const ID = '0b9c1c3e-6f0a-4c57-9d0e-3f2b8a1d5e77';

    public function testOnlyConnectedAppsHaveThePage(): void
    {
        $this->admin()->get('/pushimo')->assertDontSee('/pushimo/send', false);
        $this->get('/pushimo/send')->assertRedirect('/pushimo');
        $this->push()->assertRedirect('/pushimo');
        self::assertSame([], $this->api->requests);

        $this->connect();
        $this->get('/pushimo')->assertSee('/pushimo/send', false);
        $page = $this->get('/pushimo/send')->assertOk()->assertSee('value="localhost"', false)->assertSee('Pixel 9')->assertSee('What is "Send as TODO"?', false);
        self::assertStringNotContainsString(self::KEY, (string) $page->getContent());
        self::assertDoesNotMatchRegularExpression('/ style="| on[a-z]+="|<style|<script(?! src)/', (string) $page->getContent());
    }

    public function testAPushIsSentWithEverythingInIt(): void
    {
        $this->connect();
        $this->push([
            'source' => ' Night <b>shift</b> ', 'title' => "Hello\n<i>you</i>", 'message' => "One\r\nTwo\0", 'priority' => 'high',
            'url' => 'https://example.com/a?b=1', 'image_url' => 'https://example.com/a.png', 'devices' => [self::PHONE_2],
        ])->assertRedirect('/pushimo/send');

        $push = $this->api->pushes()[0];
        self::assertStringStartsWith('manual-', $push['dedupe_key']);
        unset($push['dedupe_key']);
        self::assertEquals([
            'title' => 'Hello you', 'message' => "One\nTwo", 'priority' => 'high', 'source' => 'Night shift', 'url' => 'https://example.com/a?b=1',
            'image_url' => 'https://example.com/a.png', 'devices' => [self::PHONE_2], 'metadata' => ['event' => 'pushimo.manual', 'platform' => 'laravel'],
        ], $push);
        self::assertSame([['pushimo.manual', 'sent', null]], $this->history());
        $this->get('/pushimo/send')->assertSee('Queued')->assertSee('on its way to 1 phone.')->assertSee('value="Night shift"', false)->assertDontSee('Hello you');
        $this->get('/pushimo/notifications?group=pushimo.manual')->assertSee('Hello you')->assertSee('Sent by hand');

        $this->actingAs($this->user('ada@example.com', 7))->get('/pushimo/send')->assertSee('value="localhost"', false);
    }

    public function testTodoIsNeverRemembered(): void
    {
        $this->connect();
        $this->push(['source' => 'Office', 'todo' => '1']);
        $this->push(['source' => 'todo', 'title' => 'Second']);

        self::assertSame(['TODO', 'TODO'], array_column($this->api->pushes(), 'source'));
        self::assertNull($this->app->make(Settings::class)->get('push_sources'));
    }

    public function testAnOpenTaskIsNotAddedTwice(): void
    {
        $this->connect();
        $this->admin()->get('/pushimo/send');
        $this->api->answers = [new Response(202, [], (string) json_encode(['data' => ['id' => 'ntf_1', 'source_id' => 'src_1', 'status' => 'queued', 'deduplicated' => true, 'devices' => 0]]))];
        $this->push(['todo' => '1']);

        self::assertTrue(session('pushimo_sent')['ok']);
        self::assertStringContainsString('already in your TODO list', session('pushimo_sent')['text']);
        self::assertSame([], $this->history());
    }

    public function testTheSameFormTwiceIsOnePush(): void
    {
        $this->connect();
        $this->push();
        $this->push();

        self::assertCount(1, array_unique(array_column($this->api->pushes(), 'dedupe_key')));
        self::assertCount(1, $this->history());
        $this->push(['title' => 'Another text']);
        self::assertCount(2, array_unique(array_column($this->api->pushes(), 'dedupe_key')));
    }

    /** @param array<string, mixed> $input */
    #[DataProvider('wrong')]
    public function testWrongInputIsNotSent(array $input, string $text): void
    {
        $this->connect();
        $this->push($input);

        self::assertFalse(session('pushimo_sent')['ok']);
        self::assertStringContainsString($text, session('pushimo_sent')['text']);
        self::assertSame([], $this->api->pushes());
    }

    /** @return list<array{array<string, mixed>, string}> */
    public static function wrong(): array
    {
        return [
            [['title' => ' <b></b> '], 'Write a title.'],
            [['title' => ['x']], 'Write a title.'],
            [['title' => str_repeat('é', 251)], 'Title is too long'],
            [['source' => ''], 'Write a source.'],
            [['message' => str_repeat('a', 4001)], 'Message is too long'],
            [['url' => 'javascript:alert(1)'], 'The link must be'],
            [['url' => 'https://user:pass@example.com'], 'The link must be'],
            [['image_url' => 'http://example.com/a.png'], 'The image link must be'],
            [['devices' => ['dev_01JD3K8Z9Q4W5E6R7T8Y9V0A99']], 'no longer linked'],
            [['id' => 'x'], 'open for too long'],
        ];
    }

    public function testTheTextIsKeptWhenItFails(): void
    {
        $this->connect();
        $this->admin()->get('/pushimo/send');
        $this->api->answers = [new ConnectionException('down', 'timeout')];
        $this->push(['title' => 'Keep "me" <3', 'devices' => [self::PHONE]]);
        $this->get('/pushimo/send')->assertSee('Failed: not sent')->assertSee('did not answer in time')
            ->assertSee('value="Keep &quot;me&quot;', false)->assertSee('value="' . self::ID . '"', false)->assertSee('value="' . self::PHONE . '" checked', false);
        self::assertSame([['pushimo.manual', 'failed', 'timeout']], $this->history());

        $this->api->answers = [RecordingTransport::error(402, 'quota_exceeded')];
        $this->push(['title' => 'Over']);
        $this->get('/pushimo/send')->assertSee('monthly limit')->assertSee('pricing/#wordpress-plans', false);

        $this->api->answers = [RecordingTransport::error(409, 'todo_full')];
        $this->push(['title' => 'Full', 'todo' => '1']);
        $this->get('/pushimo/send')->assertSee('Your TODO list is full.');
    }

    public function testNotTooManyInAMinute(): void
    {
        $this->connect();
        for ($i = 0; $i < 22; $i++) {
            $this->push(['title' => "Push {$i}"]);
        }
        self::assertCount(20, $this->api->pushes());
        self::assertStringContainsString('a lot of pushes', session('pushimo_sent')['text']);
    }

    /** @param array<string, mixed> $input */
    private function push(array $input = []): \Illuminate\Testing\TestResponse
    {
        return $this->admin()->post('/pushimo/send', $input + ['id' => self::ID, 'source' => 'My shop', 'title' => 'Hello', 'priority' => 'normal']);
    }
}
