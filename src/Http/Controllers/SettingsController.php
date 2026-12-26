<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pushimo\Exception\PushimoException;
use Pushimo\LaravelDashboard\Events\Catalog;
use Pushimo\LaravelDashboard\HealthCheck;
use Pushimo\LaravelDashboard\Preferences;
use Pushimo\LaravelDashboard\Support\Text;

class SettingsController extends Controller
{
    public function show(Catalog $catalog, Preferences $preferences): View
    {
        return $this->page('settings', ['catalog' => $catalog, 'preferences' => $preferences]);
    }

    public function save(Request $request, Catalog $catalog, Preferences $preferences, HealthCheck $health): RedirectResponse
    {
        $phones = [];
        foreach ([HealthCheck::GROUP, ...array_keys($catalog->groups())] as $group) {
            $ids = array_filter((array) $request->input('phones.' . $group, []), static fn (mixed $id): bool => \is_string($id) && preg_match('/^dev_[0-9A-Za-z]{10,40}$/', $id) === 1);
            if ($ids !== []) {
                $phones[$group] = \array_slice(array_values(array_unique($ids)), 0, 20);
            }
        }
        $before = $preferences->phones(HealthCheck::GROUP);
        $source = $request->input('source');
        $this->settings->save([
            'source' => \is_string($source) && trim($source) !== '' ? mb_substr(trim($source), 0, 60) : null,
            'show_errors' => $request->boolean('show_errors'),
            'show_people' => $request->boolean('show_people'),
            'quiet' => [
                'enabled' => $request->boolean('quiet.enabled'),
                'start' => min(23, max(0, $request->integer('quiet.start'))),
                'end' => min(23, max(0, $request->integer('quiet.end'))),
                'level' => $request->input('quiet.level') === 'low' ? 'low' : 'normal',
            ],
            // The phones are not on the page while Pushimo can't be reached: keep the choice.
            ...($request->boolean('has_phones') ? ['phones' => $phones] : []),
        ]);

        if ($preferences->phones(HealthCheck::GROUP) !== $before && $health->isOn()) {
            try {
                $health->save([], $request->root()); // Pushimo sends these alerts itself and has to know the phones.
            } catch (PushimoException $e) {
                return $this->back('settings', 'Saved, except the phones of Website Health Check. ' . Text::error($e), 'warning');
            }
        }

        return $this->back('settings', 'Settings saved.');
    }
}
