<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTermsOfUseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:180'],
            'version' => [
                'required',
                'string',
                'max:50',
                Rule::unique('terms_of_use', 'version'),
            ],
            'document' => [
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:20480',
            ],
            'activate_now' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'título',
            'version' => 'versão',
            'document' => 'documento PDF',
            'activate_now' => 'ativar agora',
        ];
    }
}
