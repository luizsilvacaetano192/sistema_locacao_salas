<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use App\Enums\BookingType;
use App\Enums\RecurrenceFrequency;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'ulid', 'exists:rooms,id'],
            'type' => ['required', Rule::enum(BookingType::class)],
            'period_starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'period_ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:period_starts_on'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'frequency' => ['nullable', 'required_if:type,recurring', Rule::enum(RecurrenceFrequency::class)],
            'interval' => ['nullable', 'integer', 'min:1', 'max:12'],
            'weekdays' => ['nullable', 'array'],
            'weekdays.*' => ['integer', 'between:1,7', 'distinct'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
