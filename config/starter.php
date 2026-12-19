<?php

/*
|--------------------------------------------------------------------------
| Starter stack settings
|--------------------------------------------------------------------------
|
| Values that belong to this Railway starter rather than to Laravel itself.
| Everything here is the same in every deployment except the administrator
| password, which Railway provides per deployment as ADMIN_PASSWORD.
|
*/

return [

    /*
    | Demo job
    |
    | When enabled, the scheduler enqueues a small job every minute. The worker
    | processes it, records a row and broadcasts an event, so a fresh deployment
    | shows the scheduler, the queue worker, Horizon and Reverb working. Turn it
    | off by setting STARTER_DEMO=false on the scheduler service.
    |
    */

    'demo' => (bool) env('STARTER_DEMO', true),

    /*
    | Seeded administrator
    |
    | The first start of the web service creates this account once (guarded by
    | a marker row in the database) with the password from ADMIN_PASSWORD. It is
    | the only account that may open the Horizon dashboard.
    |
    */

    'admin' => [
        'name' => env('STARTER_ADMIN_NAME', 'Administrator'),
        'email' => env('STARTER_ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
