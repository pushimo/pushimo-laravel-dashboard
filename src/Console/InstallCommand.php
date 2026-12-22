<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Console;

use Illuminate\Console\Command;
use Pushimo\LaravelDashboard\Connection;

class InstallCommand extends Command
{
    protected $signature = 'pushimo-dashboard:install
        {--email= : E-mail address of the user who may open the dashboard}
        {--force : Run the migration in production without asking}';

    protected $description = 'Set up the Pushimo dashboard: configuration, tables and access';

    public function handle(Connection $connection): int
    {
        $this->callSilently('vendor:publish', ['--tag' => 'pushimo-dashboard-config']);
        $this->components->info('config/pushimo-dashboard.php is ready.');

        $path = 'database/migrations';
        $code = $this->call('migrate', ['--path' => [\dirname(__DIR__, 2) . '/' . $path], '--realpath' => true, '--force' => (bool) $this->option('force')]);
        if ($code !== self::SUCCESS) {
            return $code;
        }

        $this->access();
        $this->newLine();
        $this->components->info('Open the dashboard: ' . route('pushimo-dashboard.home'));
        if (!$connection->isConnected()) {
            $this->line('  Then paste your API key. Create a free one on https://pushimo.com/dashboard/?tab=keys');
        }

        return self::SUCCESS;
    }

    private function access(): void
    {
        if (trim((string) (\is_array($emails = config('pushimo-dashboard.emails')) ? implode(',', $emails) : $emails)) !== '') {
            return;
        }
        $email = trim((string) ($this->option('email') ?: ($this->input->isInteractive() ? $this->ask('Which e-mail address may open the dashboard? (a user of your app)') : '')));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->components->warn('Nobody can open the dashboard outside your own machine yet. Add PUSHIMO_DASHBOARD_EMAILS=you@example.com to .env.');

            return;
        }
        $file = $this->laravel->environmentFilePath();
        $env = is_file($file) ? (string) file_get_contents($file) : null;
        $line = 'PUSHIMO_DASHBOARD_EMAILS="' . $email . '"';
        if ($env === null || !is_writable($file) || preg_match('/^PUSHIMO_DASHBOARD_EMAILS=/m', $env) === 1) {
            $this->components->warn("Add this line to your environment: {$line}");

            return;
        }
        file_put_contents($file, rtrim($env) . PHP_EOL . PHP_EOL . $line . PHP_EOL);
        $this->components->info("{$email} can open the dashboard.");
        if ($this->laravel->configurationIsCached()) {
            $this->components->warn('Your configuration is cached. Run "php artisan config:cache" again.');
        }
    }
}
