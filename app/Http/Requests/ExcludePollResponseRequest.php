<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExcludePollResponseRequest extends FormRequest
{
    public function authorize(): bool { return $this->user('admin')?->role->value === 'admin'; }

    public function rules(): array { return ['excluded' => ['required', 'boolean']]; }
}
