<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Loan duration
    |--------------------------------------------------------------------------
    */

    'loan_duration_days' => env('CIRCULATION_LOAN_DURATION_DAYS', 21),

    'extension_days' => env('CIRCULATION_EXTENSION_DAYS', 21),

    'max_extensions' => env('CIRCULATION_MAX_EXTENSIONS', 2),

    'due_soon_reminder_days' => env('CIRCULATION_DUE_SOON_REMINDER_DAYS', 2),

    /*
    |--------------------------------------------------------------------------
    | Reservations
    |--------------------------------------------------------------------------
    */

    'reservation_hold_days' => env('CIRCULATION_RESERVATION_HOLD_DAYS', 3),

    /*
    |--------------------------------------------------------------------------
    | Penalties
    |--------------------------------------------------------------------------
    |
    | Amounts are expressed in the smallest unit the library operates with
    | (no decimal subdivision for FCFA). Adjust to your local currency.
    |
    */

    'penalty' => [
        'currency' => env('CIRCULATION_PENALTY_CURRENCY', 'FCFA'),
        'per_day_late' => env('CIRCULATION_PENALTY_PER_DAY', 300),
        'cap_per_copy' => env('CIRCULATION_PENALTY_CAP', 15000),
        'blocking_threshold' => env('CIRCULATION_PENALTY_BLOCKING_THRESHOLD', 3000),
    ],

];
