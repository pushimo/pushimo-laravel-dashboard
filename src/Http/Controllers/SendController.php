<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Pushimo\LaravelDashboard\ManualPush;

class SendController extends Controller
{
    public function show(Request $request, ManualPush $push): View|RedirectResponse
    {
        if ($this->settings->available() && !$this->connection->isConnected()) {
            return $this->back('home', 'Connect this app first, then you can send a push.', 'warning');
        }

        $form = ManualPush::clean((array) $request->session()->getOldInput());
        $form['source'] = $form['source'] ?: $push->lastSource($this->user($request), $request->getHost());
        // One form is one push, however often it is sent: after a failure the same number is used again.
        $form['id'] = Str::isUuid($form['id']) ? $form['id'] : (string) Str::uuid();

        return $this->page('send', ['phones' => $push->phones(), 'form' => $form]);
    }

    public function send(Request $request, ManualPush $push): RedirectResponse
    {
        if (!$this->settings->available() || !$this->connection->isConnected()) {
            return $this->back('home', 'Connect this app first, then you can send a push.', 'warning');
        }
        $in = ManualPush::clean($request->post());
        $result = $push->send($in, $this->user($request));
        $response = redirect()->route('pushimo-dashboard.send')->with('pushimo_sent', $result);

        // The text is kept when it could not be sent.
        return $result['ok'] ? $response : $response->withInput($in);
    }

    private function user(Request $request): string
    {
        $id = $request->user()?->getAuthIdentifier();

        return \is_scalar($id) ? mb_substr((string) $id, 0, 64) : 'guest';
    }
}
