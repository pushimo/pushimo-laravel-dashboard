<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pushimo\LaravelDashboard\Events\Catalog;
use Pushimo\LaravelDashboard\History;

class NotificationsController extends Controller
{
    public const STATUSES = ['' => 'All statuses', 'sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Skipped'];
    public const PERIODS = ['' => 'Any time', '1' => 'Last 24 hours', '7' => 'Last 7 days', '30' => 'Last 30 days'];

    public function show(Request $request, Catalog $catalog, History $history): View
    {
        if (!$this->settings->available()) {
            return $this->page('notifications');
        }
        $groups = ['' => 'All events'] + array_map(static fn (array $g): string => $g['label'], $catalog->groups()) + [History::MANUAL => 'Sent by hand', History::CODE => 'Sent by your code', History::TEST => 'Tests'];
        $filter = [
            'status' => $this->choice($request, 'status', self::STATUSES),
            'group' => $this->choice($request, 'group', $groups),
            'days' => $this->choice($request, 'days', self::PERIODS),
            'q' => mb_substr(trim(\is_string($request->query('q')) ? $request->query('q') : ''), 0, 100),
        ];
        $events = match ($filter['group']) {
            '' => [],
            History::MANUAL, History::CODE, History::TEST => [$filter['group']],
            default => array_keys(array_filter($catalog->all(), static fn ($e): bool => $e->group === $filter['group'])) ?: ['-'],
        };

        return $this->page('notifications', [
            'catalog' => $catalog,
            'groups' => $groups,
            'filter' => $filter,
            'filtered' => array_filter($filter) !== [],
            'rows' => $history->page(['status' => $filter['status'], 'events' => $events, 'q' => $filter['q'], 'days' => (int) $filter['days']]),
        ]);
    }

    public function clear(History $history): RedirectResponse
    {
        $history->clear();

        return $this->back('notifications', 'History cleared.');
    }

    /** @param array<array-key, string> $choices */
    private function choice(Request $request, string $name, array $choices): string
    {
        $value = $request->query($name);

        return \is_string($value) && isset($choices[$value]) ? $value : '';
    }
}
