<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pushimo\Exception\ConnectionException;
use Pushimo\Exception\PushimoException;
use Pushimo\Laravel\Pushimo;
use Pushimo\LaravelDashboard\ConnectCode;
use Pushimo\LaravelDashboard\Connection;
use Pushimo\LaravelDashboard\Events\EventMessage;
use Pushimo\LaravelDashboard\History;
use Pushimo\LaravelDashboard\Support\SafeCache;
use Pushimo\LaravelDashboard\Support\Text;

class ConnectionController extends Controller
{
    public function connect(Request $request, Pushimo $pushimo, ConnectCode $code): RedirectResponse
    {
        if ($this->connection->managedByEnv()) {
            return $this->back('home', 'The API key comes from PUSHIMO_API_KEY in your .env file. Change it there.', 'warning');
        }
        $key = $request->input('api_key');
        $key = \is_string($key) ? trim($key) : '';
        $isCode = ConnectCode::looksLike($key);
        if (!$isCode && ($problem = Connection::problem($key)) !== null) {
            return $this->back('home', $problem, 'danger');
        }
        try {
            $key = $isCode ? $code->redeem($key, $request->root()) : $code->exchange($key, $request->root());
        } catch (PushimoException $e) {
            return $this->back('home', $isCode && !$e instanceof ConnectionException ? $e->getMessage() : Text::error($e), 'danger');
        }
        $this->connection->save($key, own: true);
        try {
            $this->status->use($pushimo->withKey($key)->account());
        } catch (PushimoException) {
            // Connected all the same: the key is made. The page asks for the account again.
        }

        return $this->back('home', 'Connected. Send yourself a test to see it on your phone.');
    }

    public function disconnect(ConnectCode $code): RedirectResponse
    {
        $own = $this->connection->ownKey();
        $this->status->forget();
        $this->connection->forget();
        if ($own !== null) {
            $code->revoke($own);
        }

        return $this->back('home', 'Disconnected. The key is deleted here; your events and settings are kept.');
    }

    public function refresh(): RedirectResponse
    {
        try {
            $this->status->refresh();
        } catch (PushimoException $e) {
            return $this->back('home', Text::error($e), 'danger');
        }

        return $this->back('home', 'Plan, usage and phones are up to date.');
    }

    public function test(Pushimo $pushimo, SafeCache $cache): RedirectResponse
    {
        if (!$this->connection->isConnected()) {
            return $this->back('home', 'Connect your API key first.', 'danger');
        }
        if (($cache->count('test', 60) ?? 0) > 5) {
            return $this->back('home', 'That was a lot of tests. Wait a minute, then try again.', 'warning');
        }
        try {
            $result = $pushimo->sendMessage(EventMessage::for(History::TEST, 'It works!', 'Your Laravel app can now reach your phone.', 'high'));
        } catch (PushimoException $e) {
            return $this->back('home', Text::error($e), 'danger');
        }
        $this->settings->save(['tested' => true]);

        return $result->devices === 0
            ? $this->back('home', 'Pushimo accepted the test, but no phone is linked yet. Open the Pushimo app and enter your User Key.', 'warning')
            : $this->back('home', 'Test sent. Look at your phone.');
    }
}
