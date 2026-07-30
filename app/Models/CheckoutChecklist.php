<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CheckoutChecklist extends Model
{
    use HasUlids;

    protected $fillable = ['booking_occurrence_id', 'items', 'notes', 'completed_at'];

    protected function casts(): array
    {
        return ['items' => 'array', 'completed_at' => 'datetime'];
    }

    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(BookingOccurrence::class, 'booking_occurrence_id');
    }
}
