<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pushimo\Laravel\Pushimo;
use Pushimo\LaravelDashboard\Console\InstallCommand;
use Pushimo\LaravelDashboard\Events\Catalog;
use Pushimo\LaravelDashboard\Events\Listeners;
use Pushimo\LaravelDashboard\Events\Notifier;
use Pushimo\LaravelDashboard\Http\Middleware\Authorize;
use Pushimo\LaravelDashboard\Http\Middleware\Secure;
use Pushimo\LaravelDashboard\Support\SafeCache;

class DashboardServiceProvider extends ServiceProvider
{
    public const VERSION = '1.1.0';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/pushimo-dashboard.php', 'pushimo-dashboard');

        $this->app->scoped(SafeCache::class, static fn (Application $app) => new SafeCache($app->make(CacheFactory::class), config('pushimo-dashboard.cache_store')));
        $this->app->scoped(Settings::class, static fn (Application $app) => new Settings($app->make('db'), $app->make(SafeCache::class), config('pushimo-dashboard.database_connection')));
        $this->app->scoped(AccountStatus::class, static fn (Application $app) => new AccountStatus($app, $app->make(Connection::class), $app->make(SafeCache::class), max(30, (int) config('pushimo-dashboard.account_ttl', 300))));
        $this->app->scoped(History::class, static fn () => new History(max(100, (int) config('pushimo-dashboard.history', 1000))));
        foreach ([Preferences::class, Connection::class, Catalog::class, Access::class, HealthCheck::class, Notifier::class, Listeners::class] as $class) {
            $this->app->scoped($class);
        }

        // Everything that sends through the SDK uses the connected key and lands in the history.
        $this->app->extend(Pushimo::class, static function (Pushimo $pushimo, Application $app): Pushimo {
            if ($pushimo::class !== Pushimo::class) {
                return $pushimo; // The app brings its own version, or a fake in a test.
            }

            return ConnectedPushimo::make((array) config('pushimo', []), $app->make(Connection::class), $app->make(AccountStatus::class), $app->make(History::class), $app->make(Preferences::class));
        });
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'pushimo-dashboard');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->routes();
        $this->listen();

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);
            $this->publishes([__DIR__ . '/../config/pushimo-dashboard.php' => $this->app->configPath('pushimo-dashboard.php')], 'pushimo-dashboard-config');
            $this->publishes([__DIR__ . '/../database/migrations' => $this->app->databasePath('migrations')], 'pushimo-dashboard-migrations');
            $this->publishes([__DIR__ . '/../resources/views' => $this->app->resourcePath('views/vendor/pushimo-dashboard')], 'pushimo-dashboard-views');
        }
    }

    private function routes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }
        $attributes = array_filter([
            'domain' => config('pushimo-dashboard.domain'),
            'prefix' => trim((string) config('pushimo-dashboard.path', 'pushimo'), '/'),
            'as' => 'pushimo-dashboard.',
        ]);
        Route::group($attributes, function (): void {
            Route::get('assets/{asset}', Http\Controllers\AssetController::class)->where('asset', '[a-z-]+')->name('asset');
            Route::middleware([...(array) config('pushimo-dashboard.middleware', ['web']), Secure::class, Authorize::class])
                ->group(__DIR__ . '/../routes/web.php');
        });
    }

    private function listen(): void
    {
        $self = static fn (): Listeners => app(Listeners::class);
        Listeners::subscribe($this->app->make(Dispatcher::class), $self, config('pushimo-dashboard.events', []));

        $this->callAfterResolving(ExceptionHandler::class, static function (mixed $handler) use ($self): void {
            if ($handler instanceof Handler) {
                $handler->reportable(static function (\Throwable $e) use ($self): void {
                    rescue(static fn () => $self()->exception($e), report: false);
                });
            }
        });
    }
}
