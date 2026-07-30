<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Payment extends Model
{
    use HasUlids;

    protected $fillable = [
        'booking_id',
        'provider',
        'status',
        'amount',
        'paid_amount',
        'currency',
        'checkout_url',
        'provider_order_id',
        'provider_transaction_id',
        'provider_invoice_slug',
        'capture_method',
        'installments',
        'receipt_url',
        'payload',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'installments' => 'integer',
            'payload' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
