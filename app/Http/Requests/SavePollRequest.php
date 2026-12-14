<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SavePollRequest extends FormRequest
{
    public function authorize(): bool { return $this->user('admin')?->role->value === 'admin'; }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.position' => ['required', 'integer', 'min:1'],
            'questions.*.type' => ['required', 'in:single,multiple,scale,text'],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.required' => ['nullable', 'boolean'],
            'questions.*.scale_max' => ['nullable', 'integer', 'in:5,10'],
            'questions.*.min_choices' => ['nullable', 'integer', 'min:1'],
            'questions.*.max_choices' => ['nullable', 'integer', 'min:1'],
            'questions.*.depends_on_question_id' => ['nullable', 'integer'],
            'questions.*.depends_on_option_id' => ['nullable', 'integer'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
            'questions.*.options.*.position' => ['required_with:questions.*.options', 'integer', 'min:1'],
            'questions.*.options.*.text' => ['required_with:questions.*.options', 'string', 'min:1', 'max:128'],
            'questions.*.options_text' => ['nullable', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->filled('starts_at') && $this->filled('ends_at') && strtotime($this->input('ends_at')) <= strtotime($this->input('starts_at'))) $validator->errors()->add('ends_at', 'Дата завершения должна быть позже даты начала.');
            $questions = array_values($this->input('questions', []));
            $positions = [];
            foreach ($questions as $i => $question) {
                $path = "questions.{$i}";
                $positions[] = (int) ($question['position'] ?? 0);
                $type = $question['type'] ?? '';
                $options = array_values(array_filter($question['options'] ?? [], fn ($option) => trim((string) ($option['text'] ?? '')) !== ''));
                $count = count($options);
                if (in_array($type, ['single', 'multiple'], true) && ($count < 2 || $count > 6)) $validator->errors()->add("{$path}.options", 'Нужно от 2 до 6 вариантов ответа.');
                if (in_array($type, ['single', 'multiple'], true) && count(array_unique(array_map(fn ($o) => mb_strtolower(trim($o['text'] ?? '')), $options))) !== $count) $validator->errors()->add("{$path}.options", 'Варианты ответа должны различаться.');
                if ($type === 'multiple' && ((int) ($question['min_choices'] ?? 0) < 1 || (int) ($question['max_choices'] ?? 0) < (int) ($question['min_choices'] ?? 0) || (int) ($question['max_choices'] ?? 0) > $count)) $validator->errors()->add("{$path}.max_choices", 'Проверьте min и max число вариантов.');
                if ($type === 'scale' && ! in_array((int) ($question['scale_max'] ?? 0), [5, 10], true)) $validator->errors()->add("{$path}.scale_max", 'Шкала должна быть от 1 до 5 или от 1 до 10.');
                if (in_array($type, ['scale', 'text'], true) && $count) $validator->errors()->add("{$path}.options", 'Для этого типа вопроса варианты не задаются.');
                if (! empty($question['depends_on_question_id']) && empty($question['depends_on_option_id'])) $validator->errors()->add("{$path}.depends_on_option_id", 'Выберите вариант, при котором показывается вопрос.');
            }
            if (count(array_unique($positions)) !== count($positions)) $validator->errors()->add('questions', 'Порядок вопросов должен быть уникальным.');
        });
    }
}
