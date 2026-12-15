<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitPollResponseRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'array'],
            'answers.*.option' => ['nullable', 'integer'],
            'answers.*.options' => ['nullable', 'array'],
            'answers.*.options.*' => ['integer'],
            'answers.*.scale' => ['nullable', 'integer'],
            'answers.*.text' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
