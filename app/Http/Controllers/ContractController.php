<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\SignatureProvider;
use App\Http\Requests\Customer\UploadSignedContractRequest;
use App\Models\Contract;
use App\Services\ContractService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ContractController extends Controller
{
    public function show(Contract $contract, SignatureProvider $provider): InertiaResponse
    {
        $this->authorize('view', $contract);
        $contract->load(['booking.user', 'booking.room', 'booking.occurrences']);
        $instructions = $provider->instructions($contract);

        return Inertia::render('bookings/contract', [
            'contract' => [
                'id' => $contract->id,
                'number' => $contract->contract_number,
                'status' => $contract->status->value,
                'booking_id' => $contract->booking_id,
                'room_name' => $contract->booking->room->name,
                'has_pdf' => $contract->generated_pdf_path !== null,
                'has_signed_pdf' => $contract->signed_pdf_path !== null,
            ],
            'signatureInstructions' => [
                'portal_url' => $instructions->portalUrl,
                'message' => $instructions->message,
            ],
        ]);
    }

    public function download(Contract $contract): StreamedResponse
    {
        $this->authorize('view', $contract);
        abort_if($contract->generated_pdf_path === null, 404);

        return Storage::disk((string) config('contracts.document_disk'))->download(
            $contract->generated_pdf_path,
            $contract->contract_number.'.pdf',
        );
    }

    public function downloadSigned(Contract $contract): StreamedResponse
    {
        $this->authorize('view', $contract);
        abort_if($contract->signed_pdf_path === null, 404);

        return Storage::disk((string) config('contracts.document_disk'))->download(
            $contract->signed_pdf_path,
            $contract->contract_number.'-assinado.pdf',
        );
    }

    public function uploadSigned(UploadSignedContractRequest $request, Contract $contract, ContractService $service): RedirectResponse
    {
        $this->authorize('uploadSigned', $contract);
        $service->uploadSigned($contract, $request->file('signed_contract'));

        return redirect()->route('contracts.show', $contract)->with('success', 'Contrato assinado enviado e reserva ativada.');
    }
}
