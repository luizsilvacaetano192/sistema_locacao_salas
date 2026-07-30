<?php

declare(strict_types=1);

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppClient;
use App\Models\Booking;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

final class MetaWhatsAppClient implements WhatsAppClient
{
    public function sendTemplate(
        string $recipient,
        string $templateName,
        array $bodyParameters,
        ?Booking $booking = null,
        ?User $user = null,
    ): void {
        $normalizedRecipient = $this->normalizePhone($recipient);
        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $normalizedRecipient,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => 'pt_BR'],
                'components' => [[
                    'type' => 'body',
                    'parameters' => array_map(
                        fn (string $value): array => ['type' => 'text', 'text' => $value],
                        $bodyParameters,
                    ),
                ]],
            ],
        ];

        $message = WhatsAppMessage::query()->create([
            'booking_id' => $booking?->id,
            'user_id' => $user?->id,
            'recipient' => $normalizedRecipient,
            'template_name' => $templateName,
            'status' => 'sending',
            'payload' => $payload,
        ]);

        if (! config('services.whatsapp.enabled')) {
            $message->update(['status' => 'skipped', 'response' => ['reason' => 'WHATSAPP_ENABLED=false']]);

            return;
        }

        try {
            $response = $this->client()->post($this->messagesPath(), $payload)->throw()->json();
            $message->update([
                'provider_message_id' => data_get($response, 'messages.0.id'),
                'status' => 'sent',
                'response' => $response,
                'sent_at' => now(),
            ]);
        } catch (Throwable $exception) {
            $message->update([
                'status' => 'failed',
                'response' => ['error' => $exception->getMessage()],
                'failed_at' => now(),
            ]);

            throw $exception;
        }
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl('https://graph.facebook.com/'.config('services.whatsapp.graph_version'))
            ->withToken((string) config('services.whatsapp.access_token'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->retry(2, 500, throw: false);
    }

    private function messagesPath(): string
    {
        return '/'.config('services.whatsapp.phone_number_id').'/messages';
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return str_starts_with($digits, '55') ? $digits : '55'.$digits;
    }
}
