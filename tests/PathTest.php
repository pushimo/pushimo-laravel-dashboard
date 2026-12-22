<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Tests;

final class PathTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('pushimo-dashboard.path', '/admin/alerts/');
    }

    public function testThePathCanBeChanged(): void
    {
        $this->admin()->get('/admin/alerts/events')->assertOk()->assertSee('/admin/alerts/assets/style', false);
        $this->get('/pushimo')->assertNotFound();
    }
}
