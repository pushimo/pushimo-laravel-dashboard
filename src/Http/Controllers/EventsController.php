<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pushimo\LaravelDashboard\Events\Catalog;

class EventsController extends Controller
{
    public function show(Catalog $catalog): View
    {
        $events = [];
        foreach ($catalog->all() as $event) {
            $events[$event->group][] = $event;
        }

        return $this->page('events', ['catalog' => $catalog, 'events' => $events]);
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
}
