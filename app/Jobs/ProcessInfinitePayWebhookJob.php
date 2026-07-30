<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\PaymentWebhookService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ProcessInfinitePayWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;
    public int $backoff = 30;

    /** @param array<string, mixed> $payload */
    public function __construct(public readonly array $payload)
    {
        $this->onQueue('payments');
    }

    public function handle(PaymentWebhookService $service): void
    {
        $service->process($this->payload);
    }
}
