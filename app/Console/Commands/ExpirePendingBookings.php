<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Enums\OccurrenceStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire-pending';
    protected $description = 'Release time slots from unpaid bookings whose hold has expired.';

    public function handle(): int
    {
        Booking::query()
            ->where('status', BookingStatus::PendingPayment->value)
            ->where('hold_expires_at', '<=', now())
            ->chunkById(100, function ($bookings): void {
                foreach ($bookings as $booking) {
                    DB::transaction(function () use ($booking): void {
                        $booking->update(['status' => BookingStatus::Expired]);
                        $booking->occurrences()->update(['status' => OccurrenceStatus::Expired]);
                        $booking->payments()->where('status', PaymentStatus::Pending->value)->update(['status' => PaymentStatus::Cancelled]);
                    });
                }
            });

        return self::SUCCESS;
    }
}
