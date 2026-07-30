<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'price_per_hour' => ['required', 'numeric', 'min:0.01', 'max:99999.99'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'door_access_code' => ['nullable', 'string', 'max:100'],
            'door_access_instructions' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'cover_photo_index' => ['nullable', 'integer', 'min:0'],
            'operating_hours' => ['required', 'array', 'size:7'],
            'operating_hours.*.weekday' => ['required', 'integer', 'between:1,7'],
            'operating_hours.*.opens_at' => ['nullable', 'date_format:H:i'],
            'operating_hours.*.closes_at' => ['nullable', 'date_format:H:i'],
            'operating_hours.*.is_closed' => ['required', 'boolean'],
        ];
    }
}
