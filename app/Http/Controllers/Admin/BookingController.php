<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class BookingController extends Controller
{
    public function index(Request $request): Response
    {
        $bookings = Booking::query()
            ->with(['user', 'room', 'occurrences', 'payments', 'contract'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $rawSearch = $request->string('search')->toString();
                $search = '%'.$rawSearch.'%';
                $cpf = preg_replace('/\D+/', '', $rawSearch) ?? '';

                $query->where(function ($query) use ($search, $cpf): void {
                    $query->where('booking_number', 'like', $search)
                        ->orWhereHas('user', function ($query) use ($search, $cpf): void {
                            $query->where('name', 'like', $search)
                                ->orWhere('email', 'like', $search);

                            if (strlen($cpf) === 11) {
                                $query->orWhere('cpf_hash', hash('sha256', $cpf));
                            }
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Booking $booking): array => $this->serialize($booking));

        return Inertia::render('admin/bookings/index', [
            'bookings' => $bookings,
            'filters' => $request->only(['status', 'search']),
        ]);
    }

    public function show(Booking $booking): Response
    {
        $booking->load(['user', 'room.photos', 'occurrences.checklist', 'occurrences.feedback', 'payments', 'contract']);

        return Inertia::render('admin/bookings/show', ['booking' => $this->serialize($booking, true)]);
    }

    private function serialize(Booking $booking, bool $detailed = false): array
    {
        return [
            'id' => $booking->id,
            'booking_number' => $booking->booking_number,
            'type' => $booking->type->value,
            'status' => $booking->status->value,
            'total' => (float) $booking->total,
            'created_at' => $booking->created_at->toIso8601String(),
            'customer' => [
                'name' => $booking->user->name,
                'email' => $booking->user->email,
                'phone' => $booking->user->phone,
                'clinic_name' => $booking->user->clinic_name,
            ],
            'room' => ['name' => $booking->room->name, 'slug' => $booking->room->slug],
            'occurrences' => $booking->occurrences->map(fn ($occurrence): array => [
                'id' => $occurrence->id,
                'starts_at' => $occurrence->starts_at->toIso8601String(),
                'ends_at' => $occurrence->ends_at->toIso8601String(),
                'status' => $occurrence->status->value,
                'price' => (float) $occurrence->price,
                'checklist' => $detailed ? $occurrence->checklist?->items : null,
                'feedback' => $detailed && $occurrence->feedback ? ['rating' => $occurrence->feedback->rating, 'comment' => $occurrence->feedback->comment] : null,
            ])->values(),
            'payments' => $booking->payments->map(fn ($payment): array => [
                'status' => $payment->status->value,
                'amount' => (float) $payment->amount,
                'paid_amount' => (float) $payment->paid_amount,
                'capture_method' => $payment->capture_method,
                'receipt_url' => $payment->receipt_url,
                'paid_at' => $payment->paid_at?->toIso8601String(),
            ]),
            'contract' => $booking->contract ? [
                'id' => $booking->contract->id,
                'number' => $booking->contract->contract_number,
                'status' => $booking->contract->status->value,
                'has_signed_pdf' => $booking->contract->signed_pdf_path !== null,
            ] : null,
        ];
    }
}
