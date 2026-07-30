<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use App\Support\BrazilianDocument;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

final class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email:rfc', 'max:255', 'unique:users,email'],
            'cpf' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
            'clinic_name' => ['required', 'string', 'max:255'],
            'address.street' => ['required', 'string', 'max:255'],
            'address.number' => ['required', 'string', 'max:30'],
            'address.complement' => ['nullable', 'string', 'max:100'],
            'address.district' => ['required', 'string', 'max:100'],
            'address.city' => ['required', 'string', 'max:100'],
            'address.state' => ['required', 'string', 'size:2'],
            'address.postal_code' => ['required', 'string', 'max:10'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'term_id' => ['required', 'ulid', \Illuminate\Validation\Rule::exists('terms', 'id')->where('is_active', true)],
            'terms_accepted' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! BrazilianDocument::isValidCpf((string) $this->input('cpf'))) {
                    $validator->errors()->add('cpf', 'Informe um CPF válido.');
                }

                $cpfHash = hash('sha256', BrazilianDocument::normalizeCpf((string) $this->input('cpf')));
                if (\App\Models\User::query()->where('cpf_hash', $cpfHash)->exists()) {
                    $validator->errors()->add('cpf', 'Este CPF já possui cadastro.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'terms_accepted.accepted' => 'Você precisa aceitar os termos e condições para continuar.',
        ];
    }
}
