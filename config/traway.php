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

    'booking' => [
        // A pending booking holds limited inventory only for this long.
        'payment_window_minutes' => (int) env('BOOKING_PAYMENT_WINDOW_MINUTES', 30),
        // Quotes are cleanup-only: they never promise a price.
        'checkout_ttl_minutes' => (int) env('CHECKOUT_TTL_MINUTES', 60),
        // Default platform tax/fee, overridable per organization later.
        'tax_rate_bp' => (int) env('BOOKING_TAX_RATE_BP', 0),
        'service_fee_bp' => (int) env('BOOKING_SERVICE_FEE_BP', 0),
        'max_tour_participants' => (int) env('BOOKING_MAX_TOUR_PARTICIPANTS', 50),
        'max_hotel_rooms' => (int) env('BOOKING_MAX_HOTEL_ROOMS', 10),
        'max_hotel_nights' => (int) env('BOOKING_MAX_HOTEL_NIGHTS', 30),
    ],

    'refund' => [
        // Automatic hotel refunds stop this many hours before check-in unless
        // the room type overrides it with free_cancellation_hours_before.
        'hotel_cutoff_hours' => (int) env('REFUND_HOTEL_CUTOFF_HOURS', 72),
    ],

    'documents' => [
        // Legal-document expiry warning horizon used by the daily job.
        'expiry_warning_days' => (int) env('DOCUMENT_EXPIRY_WARNING_DAYS', 40),
    ],

    'uploads' => [
        'max_kb' => (int) env('UPLOAD_MAX_KB', 10240),
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'document_mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    'pagination' => [
        'default' => 20,
        'max' => 100,
    ],

];
