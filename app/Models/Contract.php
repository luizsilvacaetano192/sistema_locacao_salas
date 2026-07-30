<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContractStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Contract extends Model
{
    use HasUlids;

    protected $fillable = [
        'contract_number',
        'booking_id',
        'contract_template_id',
        'status',
        'generated_docx_path',
        'generated_pdf_path',
        'signed_pdf_path',
        'signed_pdf_sha256',
        'signature_provider',
        'signature_metadata',
        'generated_at',
        'signed_uploaded_at',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContractStatus::class,
            'signature_metadata' => 'array',
            'generated_at' => 'datetime',
            'signed_uploaded_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ContractTemplate::class, 'contract_template_id');
    }
}
