<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\PaymentWebhookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class PaymentReturnController extends Controller
{
    public function __invoke(
        Request $request,
        Booking $booking,
        PaymentWebhookService $paymentWebhookService,
    ): RedirectResponse {
        if ($request->user() && $booking->user_id !== $request->user()->id) {
            abort(403);
        }

        $orderNsu = trim((string) $request->query('order_nsu', ''));
        $transactionNsu = trim((string) $request->query('transaction_nsu', ''));
        $slug = trim((string) $request->query('slug', ''));

        if ($orderNsu === '' || $transactionNsu === '' || $slug === '') {
            return redirect()->route('bookings.show', $booking)
                ->with('success', 'Pagamento enviado. A confirmação será atualizada automaticamente.');
        }

        if (! hash_equals((string) $booking->booking_number, $orderNsu)) {
            Log::warning('Retorno da InfinitePay com order_nsu diferente da locação.', [
                'booking_id' => $booking->id,
                'booking_number' => $booking->booking_number,
                'order_nsu' => $orderNsu,
            ]);

            return redirect()->route('bookings.show', $booking)
                ->with('error', 'Não foi possível relacionar o pagamento com esta locação.');
        }

        try {
            $paymentWebhookService->process(array_filter([
                'order_nsu' => $orderNsu,
                'transaction_nsu' => $transactionNsu,
                'slug' => $slug,
                'invoice_slug' => $slug,
                'receipt_url' => $request->query('receipt_url'),
                'capture_method' => $request->query('capture_method'),
            ], static fn (mixed $value): bool => $value !== null && $value !== ''));

            return redirect()->route('bookings.show', $booking)
                ->with('success', 'Pagamento confirmado com sucesso.');
        } catch (Throwable $exception) {
            Log::warning('O retorno da InfinitePay ainda não confirmou o pagamento.', [
                'booking_id' => $booking->id,
                'order_nsu' => $orderNsu,
                'transaction_nsu' => $transactionNsu,
                'slug' => $slug,
                'message' => $exception->getMessage(),
            ]);

            return redirect()->route('bookings.show', $booking)
                ->with('success', 'Pagamento recebido. A confirmação será atualizada automaticamente.');
        }
    }
}
