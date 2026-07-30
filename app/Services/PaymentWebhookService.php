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

    public function process(array $payload): void
    {
        $orderNsu = (string) ($payload['order_nsu'] ?? '');
        $transactionNsu = (string) ($payload['transaction_nsu'] ?? '');

        if ($orderNsu === '' || $transactionNsu === '') {
            throw new RuntimeException('Webhook de pagamento sem identificadores obrigatórios.');
        }

        $verification = $this->paymentGateway->verifyPayment($payload);
        if (($verification['success'] ?? false) !== true || ($verification['paid'] ?? false) !== true) {
            throw new RuntimeException('O pagamento não foi confirmado pela InfinitePay.');
        }
        $payload = array_merge($payload, $verification, [
            'order_nsu' => $orderNsu,
            'transaction_nsu' => $transactionNsu,
        ]);

        $eventKey = hash('sha256', 'infinitepay|'.$orderNsu.'|'.$transactionNsu);
        $event = WebhookEvent::query()->firstOrCreate(
            ['event_key' => $eventKey],
            ['provider' => 'infinitepay', 'payload' => $payload, 'status' => 'received'],
        );

        if ($event->processed_at !== null) {
            return;
        }

        try {
            $booking = DB::transaction(function () use ($payload, $orderNsu, $transactionNsu): Booking {
                /** @var Payment $payment */
                $payment = Payment::query()
                    ->where('provider_order_id', $orderNsu)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($payment->status === PaymentStatus::Paid) {
                    return $payment->booking()->with(['user', 'room', 'occurrences'])->firstOrFail();
                }

                $expectedCents = (int) round((float) $payment->amount * 100);
                $receivedCents = (int) ($payload['amount'] ?? 0);

                if ($receivedCents !== $expectedCents) {
                    throw new RuntimeException('O valor recebido não corresponde ao valor da reserva.');
                }

                $payment->update([
                    'status' => PaymentStatus::Paid,
                    'paid_amount' => number_format(((int) ($payload['paid_amount'] ?? $receivedCents)) / 100, 2, '.', ''),
                    'provider_transaction_id' => $transactionNsu,
                    'provider_invoice_slug' => $payload['invoice_slug'] ?? $payload['slug'] ?? null,
                    'capture_method' => $payload['capture_method'] ?? null,
                    'installments' => $payload['installments'] ?? null,
                    'receipt_url' => $payload['receipt_url'] ?? null,
                    'payload' => $payload,
                    'paid_at' => now(),
                ]);

                $booking = $payment->booking()->lockForUpdate()->firstOrFail();
                $requiresContract = $booking->type === BookingType::Recurring;
                $bookingStatus = $requiresContract ? BookingStatus::PendingContract : BookingStatus::Confirmed;
                $occurrenceStatus = $requiresContract ? OccurrenceStatus::PendingContract : OccurrenceStatus::Confirmed;

                $booking->update(['status' => $bookingStatus, 'hold_expires_at' => null]);
                $booking->occurrences()->update(['status' => $occurrenceStatus]);

                return $booking->load(['user', 'room', 'occurrences']);
            }, 3);

            if ($booking->type === BookingType::Recurring) {
                GenerateContractJob::dispatch($booking->id);
            }

            SendWhatsAppTemplateJob::dispatchBookingCreated($booking);
            $event->update(['status' => 'processed', 'processed_at' => now()]);
        } catch (Throwable $exception) {
            $event->update([
                'status' => 'failed',
                'error_message' => Str::limit($exception->getMessage(), 2000),
            ]);

            throw $exception;
        }
    }
}
