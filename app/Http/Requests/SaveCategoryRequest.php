<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool { return $this->user('admin')?->role->value === 'admin'; }
    public function rules(): array { return ['title' => ['required', 'string', 'min:3', 'max:255']]; }
}
