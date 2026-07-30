<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ContractStatus;
use App\Enums\OccurrenceStatus;
use App\Jobs\SendWhatsAppTemplateJob;
use App\Models\Contract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class ContractService
{
    public function uploadSigned(Contract $contract, UploadedFile $file): Contract
    {
        if ($contract->status !== ContractStatus::AwaitingSignature) {
            throw new RuntimeException('Este contrato não está aguardando assinatura.');
        }

        $path = $file->storeAs(
            'contracts/'.$contract->booking_id.'/signed',
            $contract->contract_number.'-signed.pdf',
            (string) config('contracts.document_disk'),
        );

        $absolutePath = Storage::disk((string) config('contracts.document_disk'))->path($path);
        $sha256 = hash_file('sha256', $absolutePath);

        DB::transaction(function () use ($contract, $path, $sha256): void {
            $contract->update([
                'status' => ContractStatus::Approved,
                'signed_pdf_path' => $path,
                'signed_pdf_sha256' => $sha256,
                'signed_uploaded_at' => now(),
                'approved_at' => now(),
                'signature_metadata' => [
                    'flow' => 'govbr_portal_manual_upload',
                    'sha256' => $sha256,
                    'uploaded_at' => now()->toIso8601String(),
                ],
            ]);

            $booking = $contract->booking()->firstOrFail();
            $booking->update(['status' => BookingStatus::Confirmed]);
            $booking->occurrences()->where('status', OccurrenceStatus::PendingContract->value)->update([
                'status' => OccurrenceStatus::Confirmed,
            ]);
        });

        SendWhatsAppTemplateJob::dispatchContractReady($contract->fresh(['booking.user', 'booking.room', 'booking.occurrences']));

        return $contract->fresh(['booking.room', 'booking.occurrences']);
    }
}
