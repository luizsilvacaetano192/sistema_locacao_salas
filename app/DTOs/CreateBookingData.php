<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\BookingType;
use App\Enums\RecurrenceFrequency;
use Carbon\CarbonImmutable;

final readonly class CreateBookingData
{
    /**
     * @param array<int, int> $weekdays ISO-8601 weekday numbers (1=Monday, 7=Sunday)
     */
    public function __construct(
        public string $roomId,
        public BookingType $type,
        public CarbonImmutable $periodStartsOn,
        public CarbonImmutable $periodEndsOn,
        public string $startsAt,
        public string $endsAt,
        public ?RecurrenceFrequency $frequency = null,
        public int $interval = 1,
        public array $weekdays = [],
        public ?string $notes = null,
    ) {}
}
