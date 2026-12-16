<?php

return [
    /*
     * Comma-separated list of emails allowed to access the admin CMS.
     * The first sign-in with a listed email creates the account (self-registration);
     * `php artisan admin:set-password <email>` resets a password.
     */
    'admin_emails' => array_values(array_filter(
        array_map('trim', explode(',', env('ADMIN_EMAILS', 'admin@example.com')))
    )),
];