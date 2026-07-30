<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

final class CompleteBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'checklist.windows_closed' => ['accepted'],
            'checklist.blinds_closed' => ['accepted'],
            'checklist.lights_off' => ['accepted'],
            'checklist.air_conditioning_off' => ['accepted'],
            'checklist.trash_collected' => ['accepted'],
            'checklist.personal_items_checked' => ['accepted'],
            'checklist.door_locked' => ['accepted'],
            'checklist_notes' => ['nullable', 'string', 'max:2000'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
