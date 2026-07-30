<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\OccurrenceStatus;
use App\Exceptions\BookingCancellationException;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BookingCancellationPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_cannot_be_cancelled_inside_24_hour_window(): void
    {
        $user = User::factory()->create();
        $room = Room::factory()->create();
        $booking = Booking::query()->create([
            'booking_number' => 'LOC-TEST-001', 'user_id' => $user->id, 'room_id' => $room->id,
            'type' => BookingType::OneTime, 'status' => BookingStatus::Confirmed,
            'subtotal' => 60, 'discount' => 0, 'total' => 60, 'currency' => 'BRL',
        ]);
        $booking->occurrences()->create([
            'room_id' => $room->id, 'starts_at' => now()->addHours(12), 'ends_at' => now()->addHours(13),
            'status' => OccurrenceStatus::Confirmed, 'price' => 60,
        ]);

        $this->expectException(BookingCancellationException::class);
        app(BookingService::class)->cancel($booking);
    }
}
