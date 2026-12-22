<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Pushimo\LaravelDashboard\AccountStatus;
use Pushimo\LaravelDashboard\Connection;
use Pushimo\LaravelDashboard\DashboardServiceProvider;
use Pushimo\LaravelDashboard\Settings;
use Pushimo\LaravelDashboard\Support\Links;

abstract class Controller
{
    public function __construct(
        protected readonly Settings $settings,
        protected readonly Connection $connection,
        protected readonly AccountStatus $status,
    ) {
    }

    /** @param array<string, mixed> $data */
    protected function page(string $view, array $data = []): View
    {
        if (!$this->settings->available()) {
            $view = 'install';
        }

        return view('pushimo-dashboard::' . $view, $data + [
            'page' => $view,
            'theme' => request()->cookie('pushimo_dashboard_theme') === 'dark' ? 'dark' : 'light',
            'connected' => $this->connection->isConnected(),
            'connection' => $this->connection,
            'account' => $view === 'install' ? [] : $this->status->get(),
            'version' => DashboardServiceProvider::VERSION,
            'links' => Links::all(),
        ]);
    }

    protected function back(string $route, string $message, string $tone = 'success'): RedirectResponse
    {
        return redirect()->route('pushimo-dashboard.' . $route)->with('pushimo_toast', ['tone' => $tone, 'text' => $message]);
    }
}
