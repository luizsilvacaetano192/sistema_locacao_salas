<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\DTOs\PaymentLinkData;
use App\Models\Booking;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class InfinitePayGateway implements PaymentGateway
{
    public function createCheckout(Booking $booking): PaymentLinkData
    {
        $booking->loadMissing(['user', 'room', 'occurrences']);

        $payload = [
            'handle' => config('services.infinitepay.handle'),
            'redirect_url' => route('payments.return', ['booking' => $booking->id]),
            'webhook_url' => route('webhooks.infinitepay', array_filter([
                'token' => config('services.infinitepay.webhook_secret'),
            ])),
            'order_nsu' => $booking->booking_number,
            'customer' => array_filter([
                'name' => $booking->user->name,
                'email' => $booking->user->email,
                'phone_number' => $this->normalizePhone($booking->user->phone),
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
            'items' => [[
                'quantity' => 1,
                'price' => (int) round((float) $booking->total * 100),
                'description' => sprintf(
                    '%s - %d horário(s)',
                    $booking->room->name,
                    $booking->occurrences->count(),
                ),
            ]],
        ];

        $response = $this->client()->post('/links', $payload)->throw()->json();
        $url = $response['url'] ?? null;

        if (! is_string($url) || $url === '') {
            throw new RuntimeException('A InfinitePay não retornou o link de pagamento.');
        }

        return new PaymentLinkData($url, $response);
    }

    public function verifyPayment(array $payload): array
    {
        return $this->client()->post('/payment_check', [
            'handle' => config('services.infinitepay.handle'),
            'order_nsu' => $payload['order_nsu'] ?? null,
            'transaction_nsu' => $payload['transaction_nsu'] ?? null,
            'slug' => $payload['slug'] ?? $payload['invoice_slug'] ?? null,
        ])->throw()->json();
    }

    private function client(): PendingRequest
    {
        if (! config('services.infinitepay.handle')) {
            throw new RuntimeException('Configure INFINITEPAY_HANDLE antes de criar pagamentos.');
        }

        return Http::baseUrl((string) config('services.infinitepay.base_url'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->retry(2, 300, throw: false);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return str_starts_with($digits, '55') ? '+'.$digits : '+55'.$digits;
    }
}
