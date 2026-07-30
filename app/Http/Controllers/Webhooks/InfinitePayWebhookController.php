<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessInfinitePayWebhookJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class InfinitePayWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $configuredToken = (string) config('services.infinitepay.webhook_secret');
        if ($configuredToken !== '' && ! hash_equals($configuredToken, (string) $request->query('token'))) {
            return response()->json(['success' => false, 'message' => 'Token inválido.'], 401);
        }

        ProcessInfinitePayWebhookJob::dispatch($request->json()->all());

        return response()->json(['success' => true, 'message' => null]);
    }
}
