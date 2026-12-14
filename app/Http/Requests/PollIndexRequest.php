<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PollIndexRequest extends FormRequest
{
    public function authorize(): bool { return $this->user('admin') !== null; }
    public function rules(): array { return ['q' => ['nullable','string','max:255'], 'category_id' => ['nullable','integer','exists:categories,id'], 'status' => ['nullable','in:draft,published,closed'], 'sort' => ['nullable','in:created_at,response_count'], 'direction' => ['nullable','in:asc,desc']]; }
}
