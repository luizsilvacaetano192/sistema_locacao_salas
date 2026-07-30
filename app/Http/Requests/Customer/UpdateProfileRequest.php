<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $address = (array) $this->input('address', []);

        $this->merge([
            'email' => ($email = trim((string) $this->input('email'))) !== '' ? mb_strtolower($email) : null,
            'phone' => preg_replace('/\D+/', '', (string) $this->input('phone')),
            'address' => [
                ...$address,
                'state' => mb_strtoupper(trim((string) ($address['state'] ?? ''))),
                'postal_code' => preg_replace('/\D+/', '', (string) ($address['postal_code'] ?? '')),
            ],
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($this->user()?->id)],
            'phone' => ['required', 'digits_between:10,13'],
            'clinic_name' => ['required', 'string', 'max:255'],
            'address.street' => ['required', 'string', 'max:255'],
            'address.number' => ['required', 'string', 'max:30'],
            'address.complement' => ['nullable', 'string', 'max:100'],
            'address.district' => ['required', 'string', 'max:100'],
            'address.city' => ['required', 'string', 'max:100'],
            'address.state' => ['required', 'string', 'size:2'],
            'address.postal_code' => ['required', 'digits:8'],
        ];
    }
}
