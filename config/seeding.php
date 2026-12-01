<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Initial Admin Account
    |--------------------------------------------------------------------------
    |
    | Used only by AdminUserSeeder. The password is never stored in code.
    | Type it in .env (SEED_ADMIN_PASSWORD) before you run db:seed.
    |
    */

    'admin_username' => env('SEED_ADMIN_USERNAME', 'admin'),

    'admin_password' => env('SEED_ADMIN_PASSWORD'),

];
