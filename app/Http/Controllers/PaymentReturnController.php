<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class PaymentReturnController extends Controller
{
    public function __invoke(Request $request, Booking $booking): RedirectResponse
    {
        if ($request->user() && $booking->user_id !== $request->user()->id) {
            abort(403);
        }

        return redirect()->route('bookings.show', $booking)
            ->with([
                'success' => 'Pagamento enviado. Confira abaixo os dados da sua reserva.',
                'show_booking_access' => true,
            ]);
    }
}
