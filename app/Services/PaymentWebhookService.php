<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Enums\BookingStatus;
use App\Enums\BookingType;
use App\Enums\OccurrenceStatus;
use App\Enums\PaymentStatus;
use App\Jobs\GenerateContractJob;
use App\Jobs\SendWhatsAppTemplateJob;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final readonly class PaymentWebhookService
{
    public function __construct(private PaymentGateway $paymentGateway) {}

    public function process(array $payload): bool
    {
        $orderNsu = trim((string) ($payload['order_nsu'] ?? ''));
        $transactionNsu = trim((string) ($payload['transaction_nsu'] ?? ''));
        $invoiceSlug = trim((string) ($payload['invoice_slug'] ?? $payload['slug'] ?? ''));

        if ($orderNsu === '' || $transactionNsu === '' || $invoiceSlug === '') {
            throw new RuntimeException('Pagamento sem order_nsu, transaction_nsu ou slug.');
        }

        if (! Payment::query()->where('provider_order_id', $orderNsu)->exists()) {
            throw new RuntimeException('Pedido não encontrado.');
        }

        $verification = $this->paymentGateway->verifyPayment([
            'order_nsu' => $orderNsu,
            'transaction_nsu' => $transactionNsu,
            'slug' => $invoiceSlug,
        ]);

        if (($verification['success'] ?? false) !== true || ($verification['paid'] ?? false) !== true) {
            throw new RuntimeException('O pagamento não foi confirmado pela InfinitePay.');
        }

        $verifiedAmount = $this->integerValue($verification['amount'] ?? null, 'amount');
        $verifiedPaidAmount = $this->integerValue(
            $verification['paid_amount'] ?? $verification['amount'] ?? null,
            'paid_amount',
        );

        $normalizedPayload = array_replace($payload, $verification, [
            'order_nsu' => $orderNsu,
            'transaction_nsu' => $transactionNsu,
            'invoice_slug' => $invoiceSlug,
            'slug' => $invoiceSlug,
            'amount' => $verifiedAmount,
            'paid_amount' => $verifiedPaidAmount,
            'receipt_url' => $payload['receipt_url'] ?? $verification['receipt_url'] ?? null,
            'capture_method' => $verification['capture_method'] ?? $payload['capture_method'] ?? null,
            'installments' => $verification['installments'] ?? $payload['installments'] ?? null,
        ]);

        $eventKey = hash('sha256', 'infinitepay|'.$orderNsu.'|'.$transactionNsu);
        $event = WebhookEvent::query()->firstOrCreate(
            ['event_key' => $eventKey],
            [
                'provider' => 'infinitepay',
                'payload' => $normalizedPayload,
                'status' => 'received',
            ],
        );

        if ($event->processed_at === null && ! $event->wasRecentlyCreated) {
            $event->update([
                'payload' => $normalizedPayload,
                'status' => 'received',
                'error_message' => null,
            ]);
        }

        try {
            $result = DB::transaction(function () use (
                $event,
                $normalizedPayload,
                $orderNsu,
                $transactionNsu,
                $invoiceSlug,
                $verifiedAmount,
                $verifiedPaidAmount,
            ): array {
                /** @var WebhookEvent $lockedEvent */
                $lockedEvent = WebhookEvent::query()
                    ->whereKey($event->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedEvent->processed_at !== null) {
                    return ['booking' => null, 'confirmed_now' => false];
                }

                /** @var Payment $payment */
                $payment = Payment::query()
                    ->where('provider_order_id', $orderNsu)
                    ->lockForUpdate()
                    ->firstOrFail();

                $expectedCents = (int) round((float) $payment->amount * 100);
                if ($verifiedAmount !== $expectedCents) {
                    throw new RuntimeException('O valor confirmado não corresponde ao valor da reserva.');
                }

                if ($payment->status === PaymentStatus::Paid) {
                    $payment->update(array_filter([
                        'provider_transaction_id' => $payment->provider_transaction_id ?: $transactionNsu,
                        'provider_invoice_slug' => $payment->provider_invoice_slug ?: $invoiceSlug,
                        'capture_method' => $payment->capture_method ?: ($normalizedPayload['capture_method'] ?? null),
                        'installments' => $payment->installments ?: ($normalizedPayload['installments'] ?? null),
                        'receipt_url' => $payment->receipt_url ?: ($normalizedPayload['receipt_url'] ?? null),
                        'payload' => $normalizedPayload,
                    ], static fn (mixed $value): bool => $value !== null && $value !== ''));

                    $lockedEvent->update([
                        'payload' => $normalizedPayload,
                        'status' => 'processed',
                        'processed_at' => now(),
                        'error_message' => null,
                    ]);

                    return ['booking' => null, 'confirmed_now' => false];
                }

                $payment->update([
                    'status' => PaymentStatus::Paid,
                    'paid_amount' => number_format($verifiedPaidAmount / 100, 2, '.', ''),
                    'provider_transaction_id' => $transactionNsu,
                    'provider_invoice_slug' => $invoiceSlug,
                    'capture_method' => $normalizedPayload['capture_method'] ?? null,
                    'installments' => $normalizedPayload['installments'] ?? null,
                    'receipt_url' => $normalizedPayload['receipt_url'] ?? null,
                    'payload' => $normalizedPayload,
                    'paid_at' => now(),
                ]);

                $booking = $payment->booking()->lockForUpdate()->firstOrFail();
                $requiresContract = $booking->type === BookingType::Recurring;
                $bookingStatus = $requiresContract ? BookingStatus::PendingContract : BookingStatus::Confirmed;
                $occurrenceStatus = $requiresContract ? OccurrenceStatus::PendingContract : OccurrenceStatus::Confirmed;

                $booking->update([
                    'status' => $bookingStatus,
                    'hold_expires_at' => null,
                ]);
                $booking->occurrences()->update(['status' => $occurrenceStatus]);

                $lockedEvent->update([
                    'payload' => $normalizedPayload,
                    'status' => 'processed',
                    'processed_at' => now(),
                    'error_message' => null,
                ]);

                return [
                    'booking' => $booking->load(['user', 'room', 'occurrences']),
                    'confirmed_now' => true,
                ];
            }, 3);

            /** @var Booking|null $booking */
            $booking = $result['booking'];
            if (($result['confirmed_now'] ?? false) === true && $booking instanceof Booking) {
                if ($booking->type === BookingType::Recurring) {
                    GenerateContractJob::dispatch($booking->id);
                }

                SendWhatsAppTemplateJob::dispatchBookingCreated($booking);
            }

            return true;
        } catch (Throwable $exception) {
            WebhookEvent::query()
                ->whereKey($event->id)
                ->whereNull('processed_at')
                ->update([
                    'status' => 'failed',
                    'error_message' => Str::limit($exception->getMessage(), 2000),
                ]);

            throw $exception;
        }
    }

    private function integerValue(mixed $value, string $field): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^\d+$/', $value) === 1) {
            return (int) $value;
        }

        throw new RuntimeException(sprintf('A InfinitePay retornou o campo %s em formato inválido.', $field));
    }
}
