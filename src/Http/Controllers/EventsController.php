<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pushimo\Exception\PushimoException;
use Pushimo\LaravelDashboard\Events\Catalog;
use Pushimo\LaravelDashboard\HealthCheck;
use Pushimo\LaravelDashboard\Support\Text;

class EventsController extends Controller
{
    public function show(Catalog $catalog, HealthCheck $health): View
    {
        $events = [];
        foreach ($catalog->all() as $event) {
            $events[$event->group][] = $event;
        }

        return $this->page('events', ['catalog' => $catalog, 'events' => $events, 'health' => $health->card()]);
    }

    /** One switch from the script, or the whole page without JavaScript. */
    public function save(Request $request, Catalog $catalog): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            $event = $request->input('event');
            abort_unless(\is_string($event) && isset($catalog->all()[$event]), 422);
            $catalog->switch([$event => $request->boolean('on')]);

            return response()->json(['on' => $catalog->isOn($event)]);
        }
        $on = (array) $request->input('events', []);
        $catalog->switch(array_map(static fn ($e): bool => \in_array($e->key, $on, true), $catalog->all()));

        return $this->back('events', 'Events saved.');
    }

    /** One switch of the Website Health Check card, or all three without JavaScript. Saved only when Pushimo accepts it. */
    public function health(Request $request, HealthCheck $health): JsonResponse|RedirectResponse
    {
        abort_unless($this->connection->isConnected(), 422);
        $script = $request->expectsJson();
        if ($script) {
            $check = $request->input('check');
            abort_unless(\is_string($check) && \in_array($check, HealthCheck::CHECKS, true), 422);
            $changes = [$check => $request->boolean('on')];
        } else {
            $on = (array) $request->input('checks', []);
            $changes = array_combine(HealthCheck::CHECKS, array_map(static fn (string $c): bool => \in_array($c, $on, true), HealthCheck::CHECKS));
        }
        $error = null;
        try {
            $health->save($changes, $request->root());
        } catch (PushimoException $e) {
            $error = Text::error($e);
        }
        if ($script) {
            return response()->json(['error' => $error, 'html' => $this->page('health', ['health' => $health->card()])->render()]);
        }

        return $this->back('events', $error ?? 'Website Health Check saved.', $error === null ? 'success' : 'danger');
    }
}
