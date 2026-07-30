<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Jobs\SendWhatsAppTemplateJob;
use App\Models\Booking;
use App\Services\ContractDocumentGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class GenerateContractJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 60;
    public int $timeout = 120;

    public function __construct(public readonly string $bookingId)
    {
        $this->onQueue('contracts');
    }

    public function handle(ContractDocumentGenerator $generator): void
    {
        $booking = Booking::query()->with(['user', 'room', 'occurrences'])->findOrFail($this->bookingId);
        $contract = $generator->generate($booking);
        SendWhatsAppTemplateJob::dispatchContractReady($contract);
    }
}
