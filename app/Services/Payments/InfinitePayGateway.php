<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\DTOs\PaymentLinkData;
use App\Models\Booking;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as ClientResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

final class InfinitePayGateway implements PaymentGateway
{
    public function createCheckout(Booking $booking): PaymentLinkData
    {
        $booking->loadMissing(['user', 'room', 'occurrences']);

        $amountInCents = (int) round((float) $booking->total * 100);
        if ($amountInCents < 1) {
            throw new RuntimeException('O valor do checkout deve ser maior que zero.');
        }

        $minimalPayload = [
            'handle' => $this->handle(),
            'order_nsu' => trim((string) $booking->booking_number),
            'items' => [[
                'quantity' => 1,
                'price' => $amountInCents,
                'description' => $this->checkoutDescription($booking),
            ]],
        ];

        $payload = $minimalPayload;
        $callbacks = $this->publicCallbacks($booking);
        if ($callbacks !== []) {
            $payload = array_merge($payload, $callbacks);
        }

        $customer = $this->customerPayload($booking);
        if ($customer !== null) {
            $payload['customer'] = $customer;
        }

        $response = $this->sendCheckoutRequest($payload);

        if ($response->status() === 422 && $payload !== $minimalPayload) {
            Log::warning('A InfinitePay rejeitou campos opcionais do checkout; uma nova tentativa será feita com o payload mínimo.', [
                'booking_id' => $booking->id,
                'order_nsu' => $minimalPayload['order_nsu'],
                'status' => $response->status(),
                'provider_response' => $this->providerResponseForLog($response),
                'had_redirect_url' => array_key_exists('redirect_url', $payload),
                'had_webhook_url' => array_key_exists('webhook_url', $payload),
                'had_customer' => array_key_exists('customer', $payload),
            ]);

            $response = $this->sendCheckoutRequest($minimalPayload);
        }

        if (! $response->successful()) {
            Log::error('A InfinitePay não criou o link de checkout.', [
                'booking_id' => $booking->id,
                'order_nsu' => $minimalPayload['order_nsu'],
                'status' => $response->status(),
                'provider_response' => $this->providerResponseForLog($response),
            ]);

            throw new RuntimeException($this->checkoutFailureMessage($response));
        }

        $responseData = $response->json();
        if (! is_array($responseData)) {
            throw new RuntimeException('A InfinitePay retornou uma resposta inválida ao criar o checkout.');
        }

        $url = $responseData['url'] ?? null;
        if (! is_string($url) || trim($url) === '') {
            throw new RuntimeException('A InfinitePay não retornou o link de pagamento.');
        }

        return new PaymentLinkData(trim($url), $responseData);
    }

    public function verifyPayment(array $payload): array
    {
        $orderNsu = trim((string) ($payload['order_nsu'] ?? ''));
        $transactionNsu = trim((string) ($payload['transaction_nsu'] ?? ''));
        $slug = trim((string) ($payload['slug'] ?? $payload['invoice_slug'] ?? ''));

        if ($orderNsu === '' || $transactionNsu === '' || $slug === '') {
            throw new RuntimeException('Não foi possível consultar o pagamento: order_nsu, transaction_nsu e slug são obrigatórios.');
        }

        try {
            $response = $this->client()->post('/payment_check', [
                'handle' => $this->handle(),
                'order_nsu' => $orderNsu,
                'transaction_nsu' => $transactionNsu,
                'slug' => $slug,
            ]);
        } catch (Throwable $exception) {
            throw new RuntimeException('Não foi possível conectar à InfinitePay para consultar o pagamento.', 0, $exception);
        }

        if (! $response->successful()) {
            Log::warning('A InfinitePay recusou a consulta do pagamento.', [
                'order_nsu' => $orderNsu,
                'transaction_nsu' => $transactionNsu,
                'slug' => $slug,
                'status' => $response->status(),
                'provider_response' => $this->providerResponseForLog($response),
            ]);

            throw new RuntimeException('A InfinitePay não conseguiu confirmar o pagamento neste momento.');
        }

        $responseData = $response->json();
        if (! is_array($responseData)) {
            throw new RuntimeException('A InfinitePay retornou uma resposta inválida na consulta do pagamento.');
        }

        return $responseData;
    }

    private function sendCheckoutRequest(array $payload): ClientResponse
    {
        try {
            return $this->client()->post('/links', $payload);
        } catch (Throwable $exception) {
            throw new RuntimeException('Não foi possível conectar à InfinitePay para criar o pagamento.', 0, $exception);
        }
    }

    private function client(): PendingRequest
    {
        $baseUrl = rtrim(trim((string) config('services.infinitepay.base_url')), '/');
        if ($baseUrl === '') {
            throw new RuntimeException('Configure INFINITEPAY_BASE_URL antes de criar pagamentos.');
        }

        return Http::baseUrl($baseUrl)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->retry(2, 300, throw: false);
    }

    private function handle(): string
    {
        $handle = ltrim(trim((string) config('services.infinitepay.handle')), '$');

        if ($handle === '') {
            throw new RuntimeException('Configure INFINITEPAY_HANDLE com sua InfiniteTag, sem o símbolo $.');
        }

        return $handle;
    }

    private function checkoutDescription(Booking $booking): string
    {
        $description = sprintf(
            '%s - %d horário(s)',
            trim((string) $booking->room->name),
            $booking->occurrences->count(),
        );

        return mb_substr($description, 0, 255);
    }

    private function publicCallbacks(Booking $booking): array
    {
        if (! $this->hasPublicHttpsApplicationUrl()) {
            return [];
        }

        $webhookParameters = [];
        $secret = trim((string) config('services.infinitepay.webhook_secret'));
        if ($secret !== '') {
            $webhookParameters['token'] = $secret;
        }

        return [
            'redirect_url' => route('payments.return', ['booking' => $booking->id]),
            'webhook_url' => route('webhooks.infinitepay', $webhookParameters),
        ];
    }

    private function hasPublicHttpsApplicationUrl(): bool
    {
        $url = trim((string) config('app.url'));
        $parts = parse_url($url);

        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }

        $host = strtolower(trim((string) ($parts['host'] ?? '')));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.test')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            ) !== false;
        }

        return str_contains($host, '.');
    }

    private function customerPayload(Booking $booking): ?array
    {
        $name = trim((string) $booking->user->name);
        $email = trim((string) $booking->user->email);
        $phone = $this->normalizePhone($booking->user->phone);

        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || $phone === null) {
            return null;
        }

        return [
            'name' => mb_substr($name, 0, 255),
            'email' => $email,
            'phone_number' => $phone,
        ];
    }

    private function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return null;
        }

        if (! str_starts_with($digits, '55')) {
            $digits = '55'.$digits;
        }

        if (strlen($digits) < 12 || strlen($digits) > 13) {
            return null;
        }

        return '+'.$digits;
    }

    private function checkoutFailureMessage(ClientResponse $response): string
    {
        if ($response->status() === 422) {
            return 'A InfinitePay recusou a criação do checkout. Confirme se o Checkout Integrado está habilitado na sua conta e se INFINITEPAY_HANDLE contém sua InfiniteTag sem o símbolo $. Em localhost, as URLs de retorno e webhook são omitidas automaticamente.';
        }

        if ($response->status() === 401 || $response->status() === 403) {
            return 'A InfinitePay recusou a identificação da conta. Confira a InfiniteTag configurada em INFINITEPAY_HANDLE.';
        }

        if ($response->serverError()) {
            return 'A InfinitePay está indisponível no momento. Tente novamente em alguns instantes.';
        }

        return sprintf('Não foi possível criar o checkout na InfinitePay (HTTP %d).', $response->status());
    }

    private function providerResponseForLog(ClientResponse $response): array|string|null
    {
        $json = $response->json();
        if (is_array($json)) {
            return $json;
        }

        $body = trim($response->body());

        return $body === '' ? null : mb_substr($body, 0, 2000);
    }
}
