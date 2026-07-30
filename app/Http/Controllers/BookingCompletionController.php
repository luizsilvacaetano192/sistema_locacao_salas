<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\BookingStatus;
use App\Enums\OccurrenceStatus;
use App\Http\Requests\Booking\CompleteBookingRequest;
use App\Models\Booking;
use App\Models\BookingOccurrence;
use App\Models\CheckoutChecklist;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

final class BookingCompletionController extends Controller
{
    public function store(CompleteBookingRequest $request, Booking $booking, BookingOccurrence $occurrence): RedirectResponse
    {
        $this->authorize('complete', $booking);
        abort_unless($occurrence->booking_id === $booking->id, 404);
        abort_if($occurrence->ends_at->isFuture(), 422, 'O checklist só pode ser concluído após o término do horário.');

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $request, $booking, $occurrence): void {
            CheckoutChecklist::query()->updateOrCreate(
                ['booking_occurrence_id' => $occurrence->id],
                [
                    'items' => $validated['checklist'],
                    'notes' => $validated['checklist_notes'] ?? null,
                    'completed_at' => now(),
                ],
            );

            Feedback::query()->updateOrCreate(
                ['booking_occurrence_id' => $occurrence->id],
                [
                    'user_id' => $request->user()->id,
                    'rating' => $validated['rating'],
                    'comment' => $validated['comment'] ?? null,
                ],
            );

            $occurrence->update(['status' => OccurrenceStatus::Completed]);

            $hasPendingOccurrences = $booking->occurrences()
                ->whereNotIn('status', [OccurrenceStatus::Completed->value, OccurrenceStatus::Cancelled->value, OccurrenceStatus::Expired->value])
                ->exists();

            if (! $hasPendingOccurrences) {
                $booking->update(['status' => BookingStatus::Completed]);
            }
        });

        return redirect()->route('bookings.show', $booking)->with('success', 'Checklist e avaliação enviados com sucesso.');
    }
}
