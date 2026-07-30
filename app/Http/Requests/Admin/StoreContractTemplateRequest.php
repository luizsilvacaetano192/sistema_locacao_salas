<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class StoreContractTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'version' => ['required', 'string', 'max:30', 'unique:contract_templates,version'],
            'file' => ['required', 'file', 'mimes:docx', 'max:10240'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
