<?php

return [
    // Public demo site: seeded demo accounts can explore and run parcel workflows, but cannot change
    // passwords, users, settings, integrations or the license. Owner accounts (admins whose email is
    // not @delix.test, i.e. the admin you created in the installer) are not restricted.
    'enabled' => (bool) env('DEMO_MODE', false),

    // Nightly reset (php artisan demo:reset), in the app timezone. Only runs on a database that was
    // prepared with `php artisan demo:reset --init`.
    'reset_at' => env('DEMO_RESET_AT', '03:00'),

    // Seeded demo accounts end with this domain. Shown on the login page; password "password".
    'account_domain' => '@delix.test',
];
