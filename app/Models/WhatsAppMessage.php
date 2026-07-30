<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WhatsAppMessage extends Model
{
    use HasUlids;

    protected $fillable = ['booking_id', 'user_id', 'recipient', 'template_name', 'provider_message_id', 'status', 'payload', 'response', 'sent_at', 'delivered_at', 'read_at', 'failed_at'];

    protected function casts(): array
    {
        return ['payload' => 'array', 'response' => 'array', 'sent_at' => 'datetime', 'delivered_at' => 'datetime', 'read_at' => 'datetime', 'failed_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
