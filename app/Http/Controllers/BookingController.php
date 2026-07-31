<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SignatureProvider;
use App\DTOs\CreateBookingData;
use App\Enums\BookingType;
use App\Enums\RecurrenceFrequency;
use App\Http\Requests\Booking\CancelBookingRequest;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Services\BookingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $bookings = Booking::query()
            ->where('user_id', $request->user()->id)
            ->with(['room.photos', 'occurrences.checklist', 'occurrences.feedback', 'payments', 'contract'])
            ->latest()
            ->paginate(10)
            ->through(fn (Booking $booking): array => $this->serialize($booking));

        return Inertia::render('bookings/index', ['bookings' => $bookings]);
    }

    public function create(Request $request): Response
    {
        $rooms = Room::query()
            ->where('is_active', true)
            ->with(['photos', 'operatingHours'])
            ->orderBy('sort_order')
            ->get();
        $selectedRoomId = $request->string('room')->toString();

        return Inertia::render('bookings/create', [
            'rooms' => $rooms->map(fn (Room $room): array => [
                'id' => $room->id,
                'slug' => $room->slug,
                'name' => $room->name,
                'price_per_hour' => (float) $room->price_per_hour,
                'capacity' => $room->capacity,
                'photo_url' => $room->photos->first()?->url,
                'operating_hours' => $room->operatingHours->map(fn ($hour): array => [
                    'weekday' => (int) $hour->weekday,
                    'opens_at' => $hour->opens_at !== null ? substr((string) $hour->opens_at, 0, 5) : null,
                    'closes_at' => $hour->closes_at !== null ? substr((string) $hour->closes_at, 0, 5) : null,
                    'is_closed' => (bool) $hour->is_closed,
                ])->values(),
            ]),
            'selectedRoomId' => $selectedRoomId,
            'bookingRules' => [
                'cancellation_hours' => (int) config('booking.cancellation_hours'),
                'max_occurrences' => (int) config('booking.max_occurrences'),
            ],
        ]);
    }

    public function store(StoreBookingRequest $request, BookingService $service): SymfonyResponse
    {
        $validated = $request->validated();
        $type = BookingType::from($validated['type']);
        $data = new CreateBookingData(
            roomId: $validated['room_id'],
            type: $type,
            periodStartsOn: CarbonImmutable::parse($validated['period_starts_on'], config('app.timezone'))->startOfDay(),
            periodEndsOn: CarbonImmutable::parse($validated['period_ends_on'], config('app.timezone'))->startOfDay(),
            startsAt: $validated['starts_at'],
            endsAt: $validated['ends_at'],
            frequency: $type === BookingType::Recurring ? RecurrenceFrequency::from($validated['frequency']) : null,
            interval: (int) ($validated['interval'] ?? 1),
            weekdays: array_map('intval', $validated['weekdays'] ?? []),
            notes: $validated['notes'] ?? null,
        );

        try {
            $booking = $service->create($request->user(), $data);
        } catch (RuntimeException $exception) {
            Log::warning('Não foi possível concluir a criação do checkout da locação.', [
                'user_id' => $request->user()->id,
                'room_id' => $validated['room_id'],
                'message' => $exception->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        $checkoutUrl = $booking->payments()
            ->whereNotNull('checkout_url')
            ->latest()
            ->value('checkout_url');

        if (! is_string($checkoutUrl) || trim($checkoutUrl) === '') {
            return redirect()
                ->route('bookings.show', $booking)
                ->with('error', 'A locação foi criada, mas o link de pagamento não foi encontrado.');
        }

        return Inertia::location(trim($checkoutUrl));
    }

    public function show(Booking $booking, SignatureProvider $signatureProvider): Response
    {
        $this->authorize('view', $booking);
        $booking->load(['room.photos', 'occurrences.checklist', 'occurrences.feedback', 'payments', 'contract']);
        $signatureInstructions = $booking->contract ? $signatureProvider->instructions($booking->contract) : null;

        return Inertia::render('bookings/show', [
            'booking' => $this->serialize($booking),
            'signatureInstructions' => $signatureInstructions ? [
                'portal_url' => $signatureInstructions->portalUrl,
                'message' => $signatureInstructions->message,
            ] : null,
            'cancellationHours' => (int) config('booking.cancellation_hours'),
        ]);
    }

    public function cancel(CancelBookingRequest $request, Booking $booking, BookingService $service): RedirectResponse
    {
        $this->authorize('cancel', $booking);
        $service->cancel($booking, $request->validated('reason'));

        return redirect()->route('bookings.show', $booking)->with('success', 'Locação cancelada com sucesso.');
    }

    private function serialize(Booking $booking): array
    {
        $payment = $booking->payments->first();
        $canViewDoorCode = $booking->room->door_access_code !== null
            && $booking->room->door_access_code !== ''
            && ($payment?->status->value === 'paid' || in_array($booking->status->value, ['confirmed', 'in_progress', 'completed'], true));

        return [
            'id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'type' => $booking->type->value,
            'status' => $booking->status->value,
            'recurrence_rule' => $booking->recurrence_rule,
            'subtotal' => (float) $booking->subtotal,
            'discount' => (float) $booking->discount,
            'total' => (float) $booking->total,
            'notes' => $booking->notes,
            'hold_expires_at' => $booking->hold_expires_at?->toIso8601String(),
            'cancelled_at' => $booking->cancelled_at?->toIso8601String(),
            'room' => [
                'id' => $booking->room->id,
                'name' => $booking->room->name,
                'slug' => $booking->room->slug,
                'door_access_code' => $canViewDoorCode ? $booking->room->door_access_code : null,
                'door_access_code_available' => $canViewDoorCode,
                'door_access_instructions' => $canViewDoorCode ? $booking->room->door_access_instructions : null,
                'photos' => $booking->room->photos->map(fn ($photo): array => ['id' => $photo->id, 'url' => $photo->url, 'alt_text' => $photo->alt_text]),
            ],
            'occurrences' => $booking->occurrences->map(fn ($occurrence): array => [
                'id' => $occurrence->id,
                'starts_at' => $occurrence->starts_at->toIso8601String(),
                'ends_at' => $occurrence->ends_at->toIso8601String(),
                'status' => $occurrence->status->value,
                'price' => (float) $occurrence->price,
                'can_complete' => $occurrence->ends_at->isPast() && $occurrence->checklist === null,
                'checklist' => $occurrence->checklist?->only(['id', 'items', 'notes', 'completed_at']),
                'feedback' => $occurrence->feedback?->only(['id', 'rating', 'comment']),
            ])->values(),
            'payment' => optional($payment, fn ($payment): array => [
                'status' => $payment->status->value,
                'checkout_url' => $payment->checkout_url,
                'receipt_url' => $payment->receipt_url,
                'capture_method' => $payment->capture_method,
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ]),
            'contract' => $booking->contract ? [
                'id' => $booking->contract->id,
                'number' => $booking->contract->contract_number,
                'status' => $booking->contract->status->value,
                'has_generated_pdf' => $booking->contract->generated_pdf_path !== null,
                'has_signed_pdf' => $booking->contract->signed_pdf_path !== null,
            ] : null,
            'created_at' => $booking->created_at->toIso8601String(),
        ];
    }
}
