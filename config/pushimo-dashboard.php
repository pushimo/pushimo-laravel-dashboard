<?php

return [

    /*
    | Where the dashboard lives: https://your-app.com/pushimo
    | Set a domain to serve it from its own host, for example admin.your-app.com.
    */
    'path' => env('PUSHIMO_DASHBOARD_PATH', 'pushimo'),
    'domain' => env('PUSHIMO_DASHBOARD_DOMAIN'),

    /*
    | Who can open it: the e-mail addresses of users of your app, separated by commas.
    | Everyone else gets a 403. For your own rule (roles, permissions…), define the
    | "viewPushimoDashboard" gate instead, see the README. On your own machine
    | (APP_ENV=local) the dashboard is open.
    */
    'emails' => env('PUSHIMO_DASHBOARD_EMAILS', ''),

    /*
    | Middleware in front of every dashboard page. Keep "web": it brings the session
    | and the CSRF protection. Add your admin guard here if you have one, for
    | example ['web', 'auth:admin'].
    */
    'middleware' => ['web'],

    /*
    | How alerts leave your app. Empty: right after the response is sent, so visitors
    | never wait and no worker is needed. A queue name: through that queue, with
    | retries for several minutes when Pushimo can't be reached (needs a queue worker).
    */
    'queue' => env('PUSHIMO_DASHBOARD_QUEUE'),
    'queue_connection' => env('PUSHIMO_DASHBOARD_QUEUE_CONNECTION'),

    /*
    | Cache store for the settings and the account details. Empty: your app's default
    | store. Redis is the best choice. If the cache is down, the database is used.
    */
    'cache_store' => env('PUSHIMO_DASHBOARD_CACHE'),
    'account_ttl' => 300, // seconds before plan, usage and phones are asked again

    /*
    | Database connection of the two dashboard tables (empty = the default one), the
    | number of notifications kept in the history, and the most alerts one event may
    | send in an hour (it protects your phone and your plan from an error loop).
    */
    'database_connection' => env('PUSHIMO_DASHBOARD_DB'),
    'history' => 1000,
    'hourly_limit' => 30,

    /*
    | Exceptions that never send an alert.
    */
    'ignore_exceptions' => [
        // App\Exceptions\PaymentDeclined::class,
    ],

    /*
    | Your own events. Each one gets a switch on the Events page. "event" is an event
    | class of your app, or an Eloquent event such as 'eloquent.created: App\Models\Order'.
    | {name} is replaced by a public property of the event, or an attribute of the model.
    | Dots go deeper: {order.customer.name}.
    */
    'events' => [
        // 'new-order' => [
        //     'event' => App\Events\OrderPlaced::class,
        //     'label' => 'New order',
        //     'title' => 'New order #{order.id}',
        //     'message' => '{order.items_count} items, €{order.total}',
        //     'url' => '/admin/orders/{order.id}',   // optional, opened when you tap the push
        //     'priority' => 'high',                  // optional: low, normal or high
        //     'enabled' => true,                     // optional: the switch when nobody touched it yet
        // ],
    ],

];
