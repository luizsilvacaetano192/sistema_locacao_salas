<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OccurrenceStatus;
use App\Models\BookingOccurrence;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AvailabilityController extends Controller
{
    public function __invoke(Request $request, Room $room): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $room->loadMissing('operatingHours');
        $timezone = (string) config('app.timezone');
        $currentTime = now($timezone);

        $occurrences = BookingOccurrence::query()
            ->where('room_id', $room->id)
            ->whereIn('status', [
                OccurrenceStatus::PendingPayment->value,
                OccurrenceStatus::PendingContract->value,
                OccurrenceStatus::Confirmed->value,
                OccurrenceStatus::InProgress->value,
            ])
            ->where('starts_at', '<=', $validated['to'].' 23:59:59')
            ->where('ends_at', '>=', $validated['from'].' 00:00:00')
            ->orderBy('starts_at')
            ->get(['starts_at', 'ends_at'])
            ->map(function (BookingOccurrence $occurrence) use ($timezone): array {
                $startsAt = $occurrence->starts_at->timezone($timezone);
                $endsAt = $occurrence->ends_at->timezone($timezone);

                return [
                    'starts_at' => $startsAt->toIso8601String(),
                    'ends_at' => $endsAt->toIso8601String(),
                    'starts_on' => $startsAt->toDateString(),
                    'starts_time' => $startsAt->format('H:i'),
                    'ends_on' => $endsAt->toDateString(),
                    'ends_time' => $endsAt->format('H:i'),
                ];
            })
            ->values();

        return response()->json([
            'room_id' => $room->id,
            'room_slug' => $room->slug,
            'timezone' => $timezone,
            'current_date' => $currentTime->toDateString(),
            'current_time' => $currentTime->format('H:i'),
            'operating_hours' => $room->operatingHours
                ->map(fn ($hour): array => [
                    'weekday' => (int) $hour->weekday,
                    'opens_at' => $hour->opens_at !== null ? substr((string) $hour->opens_at, 0, 5) : null,
                    'closes_at' => $hour->closes_at !== null ? substr((string) $hour->closes_at, 0, 5) : null,
                    'is_closed' => (bool) $hour->is_closed,
                ])
                ->values(),
            'busy' => $occurrences,
        ]);
    }
}
