<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OccurrenceStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class BookingOccurrence extends Model
{
    use HasUlids;

    protected $fillable = [
        'booking_id',
        'room_id',
        'starts_at',
        'ends_at',
        'status',
        'price',
        'reminder_day_sent_at',
        'reminder_30_minutes_sent_at',
        'started_message_sent_at',
        'finished_message_sent_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => OccurrenceStatus::class,
            'price' => 'decimal:2',
            'reminder_day_sent_at' => 'datetime',
            'reminder_30_minutes_sent_at' => 'datetime',
            'started_message_sent_at' => 'datetime',
            'finished_message_sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function checklist(): HasOne
    {
        return $this->hasOne(CheckoutChecklist::class, 'booking_occurrence_id');
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(Feedback::class, 'booking_occurrence_id');
    }
}
