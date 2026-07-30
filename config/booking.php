<?php

declare(strict_types=1);

return [
    'cancellation_hours' => (int) env('BOOKING_CANCELLATION_HOURS', 24),
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 20),
    'max_occurrences' => (int) env('BOOKING_MAX_OCCURRENCES', 366),
];
