<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Seed
    |--------------------------------------------------------------------------
    |
    | Null draws from PHP's CSPRNG, so every run is different. An integer makes
    | the whole application's card generation reproducible: the same seed
    | produces the same numbers in the same order, which is what you want when a
    | CI failure has to be reproducible on a laptop.
    |
    | Set TEST_CARDS_SEED in phpunit.xml or .env.testing rather than .env, so
    | only the test suite is deterministic.
    |
    */

    'seed' => env('TEST_CARDS_SEED'),

    /*
    |--------------------------------------------------------------------------
    | Expiry window
    |--------------------------------------------------------------------------
    |
    | Generated expiry dates land between one and this many years from today.
    | Raise it if your fixtures outlive the default window and start failing an
    | "expires soon" check for reasons that have nothing to do with the code.
    |
    */

    'expiry_years_ahead' => 5,

    /*
    |--------------------------------------------------------------------------
    | Networks accepted by the `test_card` validation rule
    |--------------------------------------------------------------------------
    |
    | An empty array accepts every network in the table. Narrow it to the ones
    | your payment provider actually settles — there is no point accepting a
    | Troy number if your acquirer has never seen one.
    |
    | Keys: visa, mastercard, amex, discover, jcb, diners, maestro, unionpay, troy
    |
    */

    'accepted_networks' => [],

];
