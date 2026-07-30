<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\CreateBookingData;
use App\Enums\BookingType;
use App\Enums\RecurrenceFrequency;
use App\Services\RecurrenceGenerator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

final class RecurrenceGeneratorTest extends TestCase
{
    public function test_it_generates_mondays_and_wednesdays_in_period(): void
    {
        $data = new CreateBookingData(
            roomId: '01J00000000000000000000000',
            type: BookingType::Recurring,
            periodStartsOn: CarbonImmutable::parse('2030-01-01'),
            periodEndsOn: CarbonImmutable::parse('2030-01-31'),
            startsAt: '09:00',
            endsAt: '10:00',
            frequency: RecurrenceFrequency::Weekly,
            interval: 1,
            weekdays: [1, 3],
            notes: null,
        );

        $occurrences = app(RecurrenceGenerator::class)->generate($data);

        self::assertCount(9, $occurrences);
        self::assertSame([1, 3], collect($occurrences)->map(fn ($item) => $item->startsAt->dayOfWeekIso)->unique()->sort()->values()->all());
    }
}
