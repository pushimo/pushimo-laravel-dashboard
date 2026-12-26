<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

final class AccessTest extends TestCase
{
    public function testNobodyGetsInByDefault(): void
    {
        config(['pushimo-dashboard.emails' => '']);

        $this->get('/pushimo')->assertForbidden();
        $this->admin()->get('/pushimo')->assertForbidden();
    }

    public function testListedUsersGetIn(): void
    {
        config(['pushimo-dashboard.emails' => 'bob@example.com, Ada@Example.com']);

        $this->admin()->get('/pushimo')->assertOk();
        $this->actingAs($this->user('eve@example.com'))->get('/pushimo')->assertForbidden();
    }

    public function testAnUnconfirmedAddressDoesNotCount(): void
    {
        $user = new class () extends User implements MustVerifyEmail {};
        $user->forceFill(['id' => 1, 'email' => 'ada@example.com', 'email_verified_at' => null]);
        $this->actingAs($user)->get('/pushimo')->assertForbidden();

        $user->forceFill(['email_verified_at' => now()]);
        $this->actingAs($user)->get('/pushimo')->assertOk();
    }

    public function testTheGateDecidesWhenItExists(): void
    {
        Gate::define('viewPushimoDashboard', static fn (User $user): bool => $user->email === 'boss@example.com');

        $this->actingAs($this->user('boss@example.com'))->get('/pushimo')->assertOk();
        $this->admin()->get('/pushimo')->assertForbidden();
    }

    public function testGuestsAreSentToTheLoginPage(): void
    {
        Route::get('login', static fn () => 'login')->name('login');

        $this->get('/pushimo/events')->assertRedirect('/login');
        $this->getJson('/pushimo/events')->assertForbidden();
    }

    #[DataProvider('actions')]
    public function testEveryActionIsProtected(string $path): void
    {
        $this->post('/pushimo/' . $path)->assertForbidden();
        self::assertSame([], $this->api->requests);
    }

    /** @return list<array{string}> */
    public static function actions(): array
    {
        return [['connect'], ['disconnect'], ['refresh'], ['test'], ['send'], ['theme'], ['events'], ['settings'], ['notifications/clear']];
    }

    public function testSecurityHeaders(): void
    {
        $response = $this->admin()->get('/pushimo')->assertOk();

        self::assertStringContainsString("default-src 'none'", (string) $response->headers->get('Content-Security-Policy'));
        self::assertSame('DENY', $response->headers->get('X-Frame-Options'));
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertDoesNotMatchRegularExpression('/ style="| on[a-z]+="|<style|<script(?! src)/', (string) $response->getContent());
    }

    public function testAssets(): void
    {
        $this->get('/pushimo/assets/style')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
        $this->get('/pushimo/assets/font-sans')->assertOk();
        $this->get('/pushimo/assets/nothing')->assertNotFound();
    }
}
