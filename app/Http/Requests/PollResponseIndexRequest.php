<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PollResponseIndexRequest extends FormRequest
{
    public function authorize(): bool { return in_array($this->user('admin')?->role->value, ['admin', 'analyst'], true); }

    public function rules(): array
    {
        return [
            'poll_id' => ['nullable', 'integer', 'exists:polls,id'],
            'link_id' => ['nullable', 'integer', 'exists:short_links,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'suspicious' => ['nullable', 'in:0,1'],
            'excluded' => ['nullable', 'in:0,1'],
        ];
    }
}
