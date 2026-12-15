<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreApiTokenRequest extends FormRequest
{
    public function authorize(): bool { return $this->user('admin')?->role->value === 'admin'; }

    public function rules(): array { return ['name' => ['required', 'string', 'max:100']]; }
}
