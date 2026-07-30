<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\WebhookEvent;
use App\Models\WhatsAppMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response|JsonResponse
    {
        $mode = (string) $request->query('hub_mode', $request->query('hub.mode'));
        $token = (string) $request->query('hub_verify_token', $request->query('hub.verify_token'));
        $challenge = (string) $request->query('hub_challenge', $request->query('hub.challenge'));

        if ($mode === 'subscribe' && hash_equals((string) config('services.whatsapp.verify_token'), $token)) {
            return response($challenge, SymfonyResponse::HTTP_OK)->header('Content-Type', 'text/plain');
        }

        return response()->json(['message' => 'Falha na verificação.'], SymfonyResponse::HTTP_FORBIDDEN);
    }

    public function receive(Request $request): JsonResponse
    {
        $this->assertSignature($request);
        $payload = $request->json()->all();
        $eventKey = hash('sha256', $request->getContent());
        $event = WebhookEvent::query()->firstOrCreate(
            ['event_key' => $eventKey],
            ['provider' => 'whatsapp', 'payload' => $payload, 'status' => 'received'],
        );

        if ($event->processed_at !== null) {
            return response()->json(['success' => true]);
        }

        foreach (data_get($payload, 'entry', []) as $entry) {
            foreach (data_get($entry, 'changes', []) as $change) {
                foreach (data_get($change, 'value.statuses', []) as $status) {
                    $message = WhatsAppMessage::query()->where('provider_message_id', $status['id'] ?? null)->first();
                    if ($message === null) {
                        continue;
                    }

                    $timestamp = isset($status['timestamp']) ? now()->setTimestamp((int) $status['timestamp']) : now();
                    match ($status['status'] ?? '') {
                        'sent' => $message->update(['status' => 'sent', 'sent_at' => $message->sent_at ?? $timestamp]),
                        'delivered' => $message->update(['status' => 'delivered', 'delivered_at' => $timestamp]),
                        'read' => $message->update(['status' => 'read', 'read_at' => $timestamp]),
                        'failed' => $message->update(['status' => 'failed', 'failed_at' => $timestamp, 'response' => $status]),
                        default => null,
                    };
                }
            }
        }

        $event->update(['status' => 'processed', 'processed_at' => now()]);

        return response()->json(['success' => true]);
    }

    private function assertSignature(Request $request): void
    {
        $secret = (string) config('services.whatsapp.app_secret');
        if ($secret === '') {
            return;
        }

        $received = (string) $request->header('X-Hub-Signature-256');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        abort_unless(hash_equals($expected, $received), 401, 'Assinatura do webhook inválida.');
    }
}
