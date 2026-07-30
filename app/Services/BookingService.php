<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\DTOs\CreateBookingData;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\OccurrenceStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\BookingCancellationException;
use App\Exceptions\BookingConflictException;
use App\Jobs\SendWhatsAppTemplateJob;
use App\Models\Booking;
use App\Models\BookingOccurrence;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Throwable;

final readonly class BookingService
{
    public function __construct(
        private RecurrenceGenerator $recurrenceGenerator,
        private BookingPriceCalculator $priceCalculator,
        private BookingNumberGenerator $numberGenerator,
        private PaymentGateway $paymentGateway,
    ) {}

    public function create(User $user, CreateBookingData $data): Booking
    {
        $room = Room::query()->with('operatingHours')->whereKey($data->roomId)->where('is_active', true)->firstOrFail();
        $occurrenceData = $this->recurrenceGenerator->generate($data);
        $this->assertFutureDates($occurrenceData);
        $this->assertWithinOperatingHours($room, $occurrenceData);
        $this->assertNoConflicts($room, $occurrenceData);

        $total = $this->priceCalculator->total($room, $occurrenceData);

        try {
            $booking = DB::transaction(function () use ($user, $data, $room, $occurrenceData, $total): Booking {
                $booking = Booking::query()->create([
                    'booking_number' => $this->numberGenerator->generate(),
                    'user_id' => $user->id,
                    'room_id' => $room->id,
                    'type' => $data->type,
                    'status' => BookingStatus::PendingPayment,
                    'recurrence_rule' => $data->type === BookingType::Recurring ? [
                        'frequency' => $data->frequency?->value,
                        'interval' => $data->interval,
                        'weekdays' => $data->weekdays,
                        'period_starts_on' => $data->periodStartsOn->toDateString(),
                        'period_ends_on' => $data->periodEndsOn->toDateString(),
                        'starts_at' => $data->startsAt,
                        'ends_at' => $data->endsAt,
                    ] : null,
                    'subtotal' => $total,
                    'discount' => '0.00',
                    'total' => $total,
                    'currency' => 'BRL',
                    'notes' => $data->notes,
                    'hold_expires_at' => now()->addMinutes((int) config('booking.hold_minutes')),
                ]);

                foreach ($occurrenceData as $occurrence) {
                    $booking->occurrences()->create([
                        'room_id' => $room->id,
                        'starts_at' => $occurrence->startsAt,
                        'ends_at' => $occurrence->endsAt,
                        'status' => OccurrenceStatus::PendingPayment,
                        'price' => $this->priceCalculator->occurrencePrice($room, $occurrence),
                    ]);
                }

                Payment::query()->create([
                    'booking_id' => $booking->id,
                    'provider' => 'infinitepay',
                    'status' => PaymentStatus::Pending,
                    'amount' => $total,
                    'currency' => 'BRL',
                    'provider_order_id' => $booking->booking_number,
                ]);

                return $booking->load(['user', 'room', 'occurrences', 'payments']);
            }, 3);
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23P01') {
                throw new BookingConflictException('Um dos horários selecionados acabou de ser reservado por outra pessoa.');
            }

            throw $exception;
        }

        try {
            $checkout = $this->paymentGateway->createCheckout($booking);
            $booking->payments()->latest()->firstOrFail()->update([
                'checkout_url' => $checkout->url,
                'payload' => $checkout->rawResponse,
            ]);
        } catch (Throwable $exception) {
            DB::transaction(function () use ($booking): void {
                $booking->update(['status' => BookingStatus::Expired]);
                $booking->occurrences()->update(['status' => OccurrenceStatus::Expired]);
                $booking->payments()->update(['status' => PaymentStatus::Failed]);
            });

            throw $exception;
        }

        SendWhatsAppTemplateJob::dispatchAdminNewBooking($booking->fresh(['user', 'room', 'occurrences']));

        return $booking->fresh(['room.photos', 'occurrences', 'payments', 'contract']);
    }

    public function cancel(Booking $booking, ?string $reason = null): void
    {
        $cutoff = now()->addHours((int) config('booking.cancellation_hours'));
        $activeOccurrences = $booking->occurrences()
            ->whereIn('status', [
                OccurrenceStatus::PendingPayment->value,
                OccurrenceStatus::PendingContract->value,
                OccurrenceStatus::Confirmed->value,
            ])
            ->get();

        if ($activeOccurrences->contains(fn (BookingOccurrence $occurrence): bool => $occurrence->starts_at->lessThan($cutoff))) {
            throw new BookingCancellationException('O cancelamento deve ser solicitado com pelo menos 24 horas de antecedência.');
        }

        DB::transaction(function () use ($booking, $reason): void {
            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            $booking->occurrences()->whereNotIn('status', [OccurrenceStatus::Completed->value])->update([
                'status' => OccurrenceStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $booking->payments()->where('status', PaymentStatus::Pending->value)->update(['status' => PaymentStatus::Cancelled]);
        });

        SendWhatsAppTemplateJob::dispatchBookingCancelled($booking->fresh(['user', 'room', 'occurrences']));
    }

    /**
     * @param array<int, \App\DTOs\BookingOccurrenceData> $occurrences
     */
    private function assertFutureDates(array $occurrences): void
    {
        if (collect($occurrences)->contains(fn ($occurrence): bool => $occurrence->startsAt->lessThanOrEqualTo(CarbonImmutable::now(config('app.timezone'))))) {
            throw new \DomainException('Todas as datas da reserva devem estar no futuro.');
        }
    }

    /**
     * @param array<int, \App\DTOs\BookingOccurrenceData> $occurrences
     */
    private function assertWithinOperatingHours(Room $room, array $occurrences): void
    {
        $hoursByWeekday = $room->operatingHours->keyBy('weekday');

        foreach ($occurrences as $occurrence) {
            $hours = $hoursByWeekday->get($occurrence->startsAt->dayOfWeekIso);

            if ($hours === null || $hours->is_closed) {
                throw new \DomainException('A sala não funciona em uma das datas selecionadas.');
            }

            $opening = CarbonImmutable::parse($occurrence->startsAt->toDateString().' '.$hours->opens_at, config('app.timezone'));
            $closing = CarbonImmutable::parse($occurrence->startsAt->toDateString().' '.$hours->closes_at, config('app.timezone'));

            if ($occurrence->startsAt->lessThan($opening) || $occurrence->endsAt->greaterThan($closing)) {
                throw new \DomainException('Um dos horários está fora do período de funcionamento da sala.');
            }
        }
    }

    /**
     * @param array<int, \App\DTOs\BookingOccurrenceData> $occurrences
     */
    private function assertNoConflicts(Room $room, array $occurrences): void
    {
        foreach ($occurrences as $occurrence) {
            $conflict = BookingOccurrence::query()
                ->where('room_id', $room->id)
                ->whereIn('status', [
                    OccurrenceStatus::PendingPayment->value,
                    OccurrenceStatus::PendingContract->value,
                    OccurrenceStatus::Confirmed->value,
                    OccurrenceStatus::InProgress->value,
                ])
                ->where('starts_at', '<', $occurrence->endsAt)
                ->where('ends_at', '>', $occurrence->startsAt)
                ->exists();

            if ($conflict) {
                throw new BookingConflictException('A sala já está reservada em pelo menos um dos horários selecionados.');
            }
        }
    }
}
