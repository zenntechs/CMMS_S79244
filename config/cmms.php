<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Project settings
    |--------------------------------------------------------------------------
    |
    | Values that are specific to the Shipyard CMMS assignment. Secrets such as
    | the seed password must only ever live in the untracked .env file.
    |
    */

    'student_id' => env('CMMS_STUDENT_ID', 'S79244'),

    'test_date' => env('CMMS_TEST_DATE', '2026-12-02'),

    'seed_password' => env('CMMS_SEED_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Demo credentials
    |--------------------------------------------------------------------------
    |
    | Fresh installations use a protected file of plaintext per-account demo
    | passwords (email<TAB>password). The shared CMMS_SEED_PASSWORD fallback is
    | only used when CMMS_ALLOW_LEGACY_SEED_PASSWORD is explicitly enabled.
    |
    */

    'demo_passwords_file' => env('CMMS_DEMO_PASSWORDS_FILE'),

    'allow_legacy_seed_password' => (bool) env('CMMS_ALLOW_LEGACY_SEED_PASSWORD', false),

];
