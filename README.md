# Laravel Notification Dashboard with Push Alerts on Your Phone

**Know at once when your Laravel app has an error, a failed job or a new order.** This free Laravel notification dashboard sends each event as a push notification to your phone through [Pushimo](https://pushimo.com/). Install it, paste your API key, choose your events. No code needed.

<p>
<picture>
  <source media="(prefers-color-scheme: dark)" srcset="assets/laravel-notification-dashboard-dark.svg">
  <img alt="A failed job, a new user and a new order in a Laravel app arrive as push notifications on the phone" src="assets/laravel-notification-dashboard-light.svg" width="100%">
</picture>
</p>

📖 More about it: **[Laravel notification dashboard](https://pushimo.com/laravel-notification-dashboard/)**

- [Install](#install)
- [What it does](#what-it-does)
- [Events](#events)
- [Your own events](#your-own-events)
- [Send from your code](#send-from-your-code)
- [Who can open it](#who-can-open-it)
- [Settings](#settings)
- [Security](#security)
- [Troubleshooting](#troubleshooting)

## What you need

- Laravel 10, 11, 12 or 13, with PHP 8.1 or later.
- A free [Pushimo account](https://pushimo.com/signup/) and the Pushimo app on your phone ([download](https://pushimo.com/download/)).

## Install

1. Add the package. It also installs [pushimo/pushimo-laravel](https://github.com/pushimo/pushimo-laravel), the official Pushimo package for Laravel, if you don't have it yet:

   ```sh
   composer require pushimo/pushimo-laravel-dashboard
   ```

2. Create its two small tables and choose who may open it:

   ```sh
   php artisan pushimo-dashboard:install --email=you@example.com
   ```

3. Open `https://your-app.com/pushimo`, paste a one-time code from your [Pushimo dashboard](https://pushimo.com/dashboard/?tab=sites) (**Connect your website with a code**) or an [API key](https://pushimo.com/dashboard/?tab=keys), and click **Connect**.

4. Click **Send test notification**. Your phone shows **It works!**

If your app caches its configuration, run `php artisan config:cache` again after step 2.

## What it does

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="assets/dashboard-dark.webp">
  <img alt="Pushimo dashboard inside a Laravel app with plan, usage, linked phones and recent notifications" src="assets/dashboard.webp" width="100%">
</picture>

- **Dashboard:** your plan, usage, linked phones and latest notifications, straight from your Pushimo account.
- **Send a push:** write your own notification, choose the phones and send it, or send it as a TODO that stays on top until you complete it.
- **Events:** one switch for each alert.
- **Website Health Check** (paid [website plans](https://pushimo.com/pricing/#wordpress-plans)): Pushimo opens your app from outside every 5 minutes and alerts you when it goes down and when it is back, and before the SSL certificate or the domain name expires. Connect in the dashboard to use it, not with `PUSHIMO_API_KEY`.
- **Notifications:** everything your app sent, with search and filters, and the reason when a push failed.
- **Settings:** quiet hours, which phone gets what, and what the alerts may say.
- **Help:** documentation, apps and contact.
- Light and dark mode, on desktop and mobile.

## Events

Errors and jobs:

- Application error (the same error alerts you once an hour)
- Queued job failed
- Scheduled task failed
- Queue is too long (needs `php artisan queue:monitor` in your scheduler)

Users and logins:

- New user
- Administrator login
- Too many login attempts
- Failed login and password reset (off at first)

Application:

- Maintenance mode on and off
- Database migrated (off at first)

<img alt="Events page with a switch for each Laravel alert" src="assets/events.webp" width="100%">

## Your own events

Add any event of your app to `config/pushimo-dashboard.php`. It gets its own switch on the Events page.

**A new order**, from an event class:

```php
'events' => [
    'new-order' => [
        'event' => App\Events\OrderPlaced::class,
        'title' => 'New order #{order.id}',
        'message' => '{order.items_count} items, €{order.total}',
        'url' => '/admin/orders/{order.id}',
        'priority' => 'high',
    ],
],
```

`{order.id}` is the `id` of the public property `$order` of your event.

**A new contact message**, from a model, without an event class:

```php
'new-message' => [
    'event' => 'eloquent.created: App\Models\ContactMessage',
    'title' => 'Message from {name}',
    'message' => '{subject}',
],
```

Only `event` is required. `url` opens when you tap the push. `priority` is `low`, `normal` or `high`.

## Send from your code

The key you connected also works in your own code, and these pushes appear in the history:

```php
use Pushimo\Facades\Pushimo;

Pushimo::send(
    title: 'Weekly report is ready',
    message: '1,204 visits, 38 orders',
);
```

Laravel notifications with `via(): ['pushimo']` work too. See [pushimo/pushimo-laravel](https://github.com/pushimo/pushimo-laravel).

## Who can open it

On your own machine (`APP_ENV=local`), everyone. Anywhere else, only the users you list in `.env`:

```dotenv
PUSHIMO_DASHBOARD_EMAILS="you@example.com,colleague@example.com"
```

For your own rule, for example a role, define this gate in `AppServiceProvider`. It then replaces the list and the local exception:

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

Gate::define('viewPushimoDashboard', fn (User $user) => $user->hasRole('admin'));
```

Admins with their own guard: set `'middleware' => ['web', 'auth:admin']` in `config/pushimo-dashboard.php`.

## Settings

All optional, in `.env`:

- `PUSHIMO_API_KEY`: the key, if you don't want to paste it in the dashboard. It always wins over a pasted key.
- `PUSHIMO_DASHBOARD_PATH`: the address of the dashboard. Default: `pushimo`.
- `PUSHIMO_DASHBOARD_DOMAIN`: serve it from its own host.
- `PUSHIMO_DASHBOARD_QUEUE`: send alerts through this queue, with retries when Pushimo can't be reached. Empty: right after the response, so no worker is needed and visitors never wait.
- `PUSHIMO_DASHBOARD_CACHE`: the cache store. Default: your app's. Redis is the fastest. If the cache is down, the database is used.

`config/pushimo-dashboard.php` has a few more, such as exceptions to ignore and the hourly limit of an event (30).

## Security

- The API key is checked first, then stored encrypted in your own database. The dashboard never shows it again.
- Nobody can open the dashboard until you allow them, and every change needs a CSRF token.
- The pages only load their own files: no CDN, no tracking, nothing to publish or build, and no effect on your app's CSS or JavaScript.
- Alerts say "User #42" unless you turn on names and e-mail addresses. Values of database queries never leave your server.
- The history keeps titles and results, never the text of a notification.
- A failed push never breaks your app.

Report vulnerabilities as described in [SECURITY.md](SECURITY.md).

## Troubleshooting

- **403 on `/pushimo`.** Your user's e-mail address is not in `PUSHIMO_DASHBOARD_EMAILS`, or it is not verified yet. Run `php artisan config:clear` after a change.
- **"This code was created for another address".** A code only works for the address you typed when you made it. Use the address you open the dashboard with.
- **"Pushimo does not accept this API key".** Copy it again. It starts with `pak_live_`. The User Key (`PUSHIMO-…`) only links phones.
- **Sent, but nothing on the phone.** Check that the phone is linked in the Pushimo app and allows its notifications.
- **"Could not reach Pushimo".** Your server must be allowed to open connections to `api.pushimo.com`.
- **No alert for an exception.** Laravel doesn't report every exception: 404 pages and validation errors never alert you.
- **Connected before, not any more.** `APP_KEY` changed, so the saved key can't be read. Paste it again.

## Is it free?

Yes. The dashboard is open source, and the Free plan of Pushimo includes one website and 1,000 notifications a month. See [pricing](https://pushimo.com/pricing/#wordpress-plans) for more.

## Update and remove

```sh
composer update pushimo/pushimo-laravel-dashboard
```

To remove it, click **Disconnect**, then run `composer remove pushimo/pushimo-laravel-dashboard`. You can drop the tables `pushimo_dashboard_settings` and `pushimo_dashboard_notifications`.

## Help

[Documentation](https://pushimo.com/docs/) · [Contact](https://pushimo.com/contact/) · [Suggest an event](https://pushimo.com/contact/?topic=feature) · [Issues](https://github.com/pushimo/pushimo-laravel-dashboard/issues)

## License

[MIT](LICENSE)
