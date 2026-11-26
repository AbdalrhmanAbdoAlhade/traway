<?php

return [

    'settlement' => [
        // First day of the very first fixed block. Never change it once a period exists.
        'anchor_date' => env('SETTLEMENT_ANCHOR_DATE', '2026-11-01'),

        // Day boundaries are computed in this timezone.
        'timezone' => env('SETTLEMENT_TIMEZONE', 'UTC'),

        // Length of one settlement window in days (15-day cycle).
        'cycle_days' => (int) env('SETTLEMENT_CYCLE_DAYS', 15),
    ],

];
