<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pushimo\LaravelDashboard\Events\Catalog;
use Pushimo\LaravelDashboard\History;

class DashboardController extends Controller
{
    public function show(Catalog $catalog, History $history): View
    {
        if (!$this->settings->available() || !$this->connection->isConnected()) {
            return $this->page('dashboard', ['catalog' => $catalog, 'app' => $this->appName()]);
        }

        return $this->page('dashboard', [
            'catalog' => $catalog,
            'app' => $this->appName(),
            'totals' => $history->totals(),
            'latest' => $history->latest(6),
            'eventsOn' => \count(array_filter(array_keys($catalog->all()), $catalog->isOn(...))),
            'tested' => (bool) $this->settings->get('tested', false),
        ]);
    }

    public function help(): View
    {
        return $this->page('help', ['environment' => [
            'Dashboard' => \Pushimo\LaravelDashboard\DashboardServiceProvider::VERSION,
            'Laravel' => Application::VERSION,
            'PHP' => PHP_VERSION,
            'Sending' => config('pushimo-dashboard.queue') ? 'Queue "' . config('pushimo-dashboard.queue') . '"' : 'After the response',
            'Cache' => (string) (config('pushimo-dashboard.cache_store') ?: config('cache.default')),
        ]]);
    }

    public function theme(Request $request): RedirectResponse
    {
        $theme = $request->input('theme') === 'dark' ? 'dark' : 'light';

        return redirect()->back(fallback: route('pushimo-dashboard.home'))
            ->withCookie(cookie('pushimo_dashboard_theme', $theme, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));
    }

    private function appName(): string
    {
        return (string) (config('pushimo.source') ?: config('app.name') ?: 'My app');
    }
}
