<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContractStatus;
use App\Models\Booking;
use App\Models\Contract;
use App\Models\ContractTemplate;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\TemplateProcessor;
use RuntimeException;
use Symfony\Component\Process\Process;

final readonly class ContractDocumentGenerator
{
    public function __construct(private BookingNumberGenerator $numberGenerator) {}

    public function generate(Booking $booking): Contract
    {
        $booking->loadMissing(['user', 'room', 'occurrences']);
        $template = ContractTemplate::query()->where('is_active', true)->latest()->first();

        if ($template === null) {
            throw new RuntimeException('Nenhum modelo de contrato ativo foi cadastrado.');
        }

        $disk = Storage::disk((string) config('contracts.template_disk'));
        $documentDisk = Storage::disk((string) config('contracts.document_disk'));
        $templatePath = $this->absolutePath($disk, $template->path);

        if (! is_file($templatePath)) {
            throw new RuntimeException('O arquivo do modelo de contrato não foi encontrado.');
        }

        $contract = Contract::query()->firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'contract_number' => $this->numberGenerator->contractNumber(),
                'contract_template_id' => $template->id,
                'status' => ContractStatus::Generated,
                'signature_provider' => 'govbr_portal',
            ],
        );

        $directory = 'contracts/'.$booking->id;
        $docxRelativePath = $directory.'/'.$contract->contract_number.'.docx';
        $pdfRelativePath = $directory.'/'.$contract->contract_number.'.pdf';
        $docxAbsolutePath = $this->absolutePath($documentDisk, $docxRelativePath);
        $pdfAbsolutePath = $this->absolutePath($documentDisk, $pdfRelativePath);
        $outputDirectory = dirname($docxAbsolutePath);

        if (! is_dir($outputDirectory) && ! mkdir($outputDirectory, 0775, true) && ! is_dir($outputDirectory)) {
            throw new RuntimeException('Não foi possível criar o diretório do contrato.');
        }

        $processor = new TemplateProcessor($templatePath);
        foreach ($this->values($booking, $contract) as $key => $value) {
            $processor->setValue($key, $value);
        }
        $processor->saveAs($docxAbsolutePath);

        $process = new Process([
            (string) config('contracts.libreoffice_binary'),
            '--headless',
            '--convert-to',
            'pdf',
            '--outdir',
            $outputDirectory,
            $docxAbsolutePath,
        ]);
        $process->setTimeout(60);
        $process->mustRun();

        if (! is_file($pdfAbsolutePath)) {
            throw new RuntimeException('O PDF do contrato não foi gerado pelo LibreOffice.');
        }

        $contract->update([
            'status' => ContractStatus::AwaitingSignature,
            'generated_docx_path' => $docxRelativePath,
            'generated_pdf_path' => $pdfRelativePath,
            'generated_at' => now(),
        ]);

        return $contract->fresh(['booking.user', 'booking.room', 'booking.occurrences']);
    }

    /**
     * @return array<string, string>
     */
    private function values(Booking $booking, Contract $contract): array
    {
        $dates = $booking->occurrences
            ->map(fn ($occurrence): string => $occurrence->starts_at->format('d/m/Y H:i').' às '.$occurrence->ends_at->format('H:i'))
            ->implode('; ');
        $first = $booking->occurrences->first();
        $last = $booking->occurrences->last();

        return [
            'CLIENT_NAME' => $booking->user->name,
            'CLIENT_CPF' => (string) $booking->user->cpf,
            'CLIENT_EMAIL' => $booking->user->email ?? '',
            'CLIENT_PHONE' => $booking->user->phone,
            'CLIENT_ADDRESS' => $booking->user->formattedAddress(),
            'CLINIC_NAME' => $booking->user->clinic_name,
            'ROOM_NAME' => $booking->room->name,
            'BOOKING_START' => $first?->starts_at->format('d/m/Y H:i') ?? '',
            'BOOKING_END' => $last?->ends_at->format('d/m/Y H:i') ?? '',
            'BOOKING_DATES' => $dates,
            'TOTAL_AMOUNT' => 'R$ '.number_format((float) $booking->total, 2, ',', '.'),
            'CONTRACT_NUMBER' => $contract->contract_number,
            'CURRENT_DATE' => now()->translatedFormat('d \d\e F \d\e Y'),
        ];
    }

    private function absolutePath(FilesystemAdapter $disk, string $relativePath): string
    {
        $path = $disk->path($relativePath);

        if (! is_string($path)) {
            throw new RuntimeException('O disco de contratos deve ser um disco local.');
        }

        return $path;
    }
}
