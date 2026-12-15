<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuditIndexRequest extends FormRequest
{
    public function authorize(): bool { return $this->user('admin')?->role->value === 'admin'; }

    public function rules(): array
    {
        return [
            'action' => ['nullable', 'string', 'max:64'],
            'entity_type' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }
}
