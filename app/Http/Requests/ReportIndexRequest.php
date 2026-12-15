<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportIndexRequest extends FormRequest
{
    public function authorize(): bool { return in_array($this->user('admin')?->role->value, ['admin', 'analyst'], true); }

    public function rules(): array { return ['poll_id' => ['nullable', 'integer', 'exists:polls,id']]; }
}
