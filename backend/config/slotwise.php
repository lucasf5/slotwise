<?php

return [
    'payments' => [
        'driver' => env('PAYMENTS_DRIVER', 'fake'),
        'webhook_secret' => env('PAYMENTS_WEBHOOK_SECRET'),
        'expires_in_minutes' => (int) env('PIX_EXPIRES_IN_MINUTES', 15),
    ],

    'scheduling' => [
        'step_minutes' => (int) env('SLOT_STEP_MINUTES', 15),
        'minimum_lead_minutes' => (int) env('SLOT_MINIMUM_LEAD_MINUTES', 60),
        'booking_window_days' => (int) env('BOOKING_WINDOW_DAYS', 60),
    ],
];
