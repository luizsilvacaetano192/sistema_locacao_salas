<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateDoorAccessCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'door_access_code' => ['nullable', 'string', 'max:100'],
            'door_access_instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'door_access_code' => 'senha de liberação da porta',
            'door_access_instructions' => 'instruções de acesso à porta',
        ];
    }
}
