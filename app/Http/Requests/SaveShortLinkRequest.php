<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveShortLinkRequest extends FormRequest
{
    public function authorize(): bool { return $this->user('admin')?->role->value === 'admin'; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
