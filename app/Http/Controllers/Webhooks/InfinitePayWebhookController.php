<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessInfinitePayWebhookJob;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

final class InfinitePayWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $configuredToken = trim((string) config('services.infinitepay.webhook_secret'));
        if ($configuredToken !== '' && ! hash_equals($configuredToken, (string) $request->query('token'))) {
            return $this->error('Token inválido.');
        }

        if (! $request->isJson()) {
            return $this->error('O corpo da requisição deve ser JSON.');
        }

        $payload = $request->json()->all();
        $validator = validator($payload, [
            'order_nsu' => ['required', 'string', 'max:255'],
            'transaction_nsu' => ['required', 'string', 'max:255'],
            'invoice_slug' => ['nullable', 'required_without:slug', 'string', 'max:255'],
            'slug' => ['nullable', 'required_without:invoice_slug', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'installments' => ['nullable', 'integer', 'min:1', 'max:255'],
            'capture_method' => ['nullable', 'string', 'max:50'],
            'receipt_url' => ['nullable', 'url', 'max:2048'],
            'items' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return $this->error($validator->errors()->first());
        }

        $orderNsu = trim((string) $payload['order_nsu']);
        if (! Payment::query()->where('provider_order_id', $orderNsu)->exists()) {
            return $this->error('Pedido não encontrado.');
        }

        try {
            ProcessInfinitePayWebhookJob::dispatch($payload);
        } catch (Throwable $exception) {
            Log::error('Não foi possível enfileirar o webhook da InfinitePay.', [
                'order_nsu' => $orderNsu,
                'transaction_nsu' => $payload['transaction_nsu'] ?? null,
                'exception' => $exception,
            ]);

            return $this->error('Não foi possível processar o pagamento.');
        }

        return response()->json([
            'success' => true,
            'message' => null,
        ], 200);
    }

    private function error(string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 400);
    }
}
