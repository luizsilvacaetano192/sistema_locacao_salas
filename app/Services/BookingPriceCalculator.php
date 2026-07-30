<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\BookingOccurrenceData;
use App\Models\Room;

final class BookingPriceCalculator
{
    /**
     * @param array<int, BookingOccurrenceData> $occurrences
     */
    public function total(Room $room, array $occurrences): string
    {
        $totalCents = 0;
        $hourlyCents = (int) round((float) $room->price_per_hour * 100);

        foreach ($occurrences as $occurrence) {
            $minutes = $occurrence->startsAt->diffInMinutes($occurrence->endsAt);
            $totalCents += (int) ceil(($minutes / 60) * $hourlyCents);
        }

        return number_format($totalCents / 100, 2, '.', '');
    }

    public function occurrencePrice(Room $room, BookingOccurrenceData $occurrence): string
    {
        $minutes = $occurrence->startsAt->diffInMinutes($occurrence->endsAt);
        $cents = (int) ceil(($minutes / 60) * ((float) $room->price_per_hour * 100));

        return number_format($cents / 100, 2, '.', '');
    }
}
