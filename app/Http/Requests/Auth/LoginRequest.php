<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Support\BrazilianDocument;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cpf' => BrazilianDocument::normalizeCpf((string) $this->input('cpf')),
        ]);
    }

    public function rules(): array
    {
        return [
            'cpf' => ['required', 'string', 'size:11'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! BrazilianDocument::isValidCpf((string) $this->input('cpf'))) {
                    $validator->errors()->add('cpf', 'Informe um CPF válido.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'cpf' => 'CPF',
            'password' => 'senha',
        ];
    }
}
