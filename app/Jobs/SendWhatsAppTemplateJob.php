<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\WhatsAppClient;
use App\Models\Booking;
use App\Models\Contract;
use App\Models\BookingOccurrence;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class SendWhatsAppTemplateJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 30;

    /**
     * @param array<int, string> $parameters
     */
    public function __construct(
        public readonly string $recipient,
        public readonly string $templateName,
        public readonly array $parameters,
        public readonly ?string $bookingId = null,
        public readonly ?string $userId = null,
    ) {
        $this->onQueue('notifications');
    }

    public function handle(WhatsAppClient $client): void
    {
        $booking = $this->bookingId ? Booking::query()->find($this->bookingId) : null;
        $user = $this->userId ? \App\Models\User::query()->find($this->userId) : null;

        $client->sendTemplate($this->recipient, $this->templateName, $this->parameters, $booking, $user);
    }

    public static function dispatchBookingCreated(Booking $booking): void
    {
        $booking->loadMissing(['user', 'room', 'occurrences']);
        $first = $booking->occurrences->first();

        self::dispatch(
            $booking->user->phone,
            (string) config('services.whatsapp.templates.booking_created'),
            [
                $booking->user->name,
                $booking->room->name,
                $first?->starts_at->format('d/m/Y') ?? '',
                $first?->starts_at->format('H:i') ?? '',
                route('bookings.show', $booking),
            ],
            $booking->id,
            $booking->user_id,
        );
    }

    public static function dispatchAdminNewBooking(Booking $booking): void
    {
        $adminPhone = (string) config('services.whatsapp.admin_phone');
        if ($adminPhone === '') {
            return;
        }

        $booking->loadMissing(['user', 'room', 'occurrences']);
        $first = $booking->occurrences->first();

        self::dispatch(
            $adminPhone,
            (string) config('services.whatsapp.templates.admin_new_booking'),
            [
                $booking->booking_number,
                $booking->user->name,
                $booking->room->name,
                $first?->starts_at->format('d/m/Y H:i') ?? '',
                'R$ '.number_format((float) $booking->total, 2, ',', '.'),
                route('admin.bookings.show', $booking),
            ],
            $booking->id,
            $booking->user_id,
        );
    }

    public static function dispatchBookingCancelled(Booking $booking): void
    {
        $booking->loadMissing(['user', 'room', 'occurrences']);
        self::dispatch(
            $booking->user->phone,
            (string) config('services.whatsapp.templates.booking_cancelled'),
            [$booking->user->name, $booking->room->name, $booking->booking_number],
            $booking->id,
            $booking->user_id,
        );
    }

    public static function dispatchContractReady(Contract $contract): void
    {
        $contract->loadMissing(['booking.user', 'booking.room']);
        self::dispatch(
            $contract->booking->user->phone,
            (string) config('services.whatsapp.templates.contract_ready'),
            [
                $contract->booking->user->name,
                $contract->contract_number,
                route('contracts.show', $contract),
            ],
            $contract->booking_id,
            $contract->booking->user_id,
        );
    }

    public static function dispatchReminder(BookingOccurrence $occurrence, string $kind): void
    {
        $occurrence->loadMissing(['booking.user', 'booking.room']);
        $booking = $occurrence->booking;
        $template = match ($kind) {
            'day', '30_minutes' => (string) config('services.whatsapp.templates.booking_reminder'),
            'started' => (string) config('services.whatsapp.templates.booking_started'),
            'finished' => (string) config('services.whatsapp.templates.booking_finished'),
            default => throw new \InvalidArgumentException('Invalid reminder kind.'),
        };

        self::dispatch(
            $booking->user->phone,
            $template,
            [
                $booking->user->name,
                $booking->room->name,
                $occurrence->starts_at->format('d/m/Y'),
                $occurrence->starts_at->format('H:i'),
                route('bookings.show', $booking),
            ],
            $booking->id,
            $booking->user_id,
        );
    }
}
