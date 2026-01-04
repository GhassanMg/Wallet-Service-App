<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported Currencies
    |--------------------------------------------------------------------------
    |
    | List of supported ISO 4217 currency codes for wallet creation.
    | Add or remove currencies as needed for your application.
    |
    */

    'supported_currencies' => [
        'USD', // US Dollar
        'EUR', // Euro
        'GBP', // British Pound
        'JPY', // Japanese Yen
        'CAD', // Canadian Dollar
        'AUD', // Australian Dollar
        'CHF', // Swiss Franc
        'CNY', // Chinese Yuan
        'INR', // Indian Rupee
        'BRL', // Brazilian Real
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Currency
    |--------------------------------------------------------------------------
    |
    | The default currency to use when not specified.
    |
    */

    'default_currency' => env('WALLET_DEFAULT_CURRENCY', 'USD'),

    /*
    |--------------------------------------------------------------------------
    | Monetary Precision
    |--------------------------------------------------------------------------
    |
    | Number of decimal places for monetary values.
    | Default is 2 (cents for most currencies).
    |
    */

    'precision' => 2,

    /*
    |--------------------------------------------------------------------------
    | Minor Units Per Major Unit
    |--------------------------------------------------------------------------
    |
    | How many minor units (cents) in one major unit (dollar).
    | For most currencies this is 100, but some currencies like JPY use 1.
    |
    */

    'minor_units_per_major' => 100,

    /*
    |--------------------------------------------------------------------------
    | Transaction Limits
    |--------------------------------------------------------------------------
    |
    | Minimum and maximum transaction amounts in minor units (cents).
    | Set to null for no limit.
    |
    */

    'limits' => [
        'min_transaction_amount' => 1, // Minimum 1 cent
        'max_transaction_amount' => null, // No maximum by default
        'min_balance' => 0, // Minimum balance (cannot go negative)
    ],

    /*
    |--------------------------------------------------------------------------
    | Idempotency Settings
    |--------------------------------------------------------------------------
    |
    | Configure idempotency key handling behavior.
    |
    */

    'idempotency' => [
        'enabled' => true,
        'key_expiry_hours' => 24, // Idempotency keys expire after 24 hours
        'min_key_length' => 10,
        'max_key_length' => 255,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    |
    | Default pagination settings for wallet and transaction lists.
    |
    */

    'pagination' => [
        'default_per_page' => 15,
        'max_per_page' => 100,
    ],

];

