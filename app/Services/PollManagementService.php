<?php

namespace App\Services;

use App\Enums\PollStatus;
use App\Models\Admin;
use App\Models\Poll;
use App\Models\PollQuestion;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PollManagementService
{
    public function save(array $data, Admin $admin, ?Poll $poll = null): Poll
    {
        return DB::transaction(function () use ($data, $admin, $poll) {
            $poll = $poll ? Poll::lockForUpdate()->with('questions.options')->findOrFail($poll->id) : new Poll;
            $hasResponses = $poll->exists && $poll->hasResponses();
            $editableStructure = ! $poll->exists || ($poll->status === PollStatus::Draft && ! $hasResponses);
            if (! $editableStructure) $this->assertStructureUnchanged($poll, $data['questions']);

            $attributes = [
                'title' => trim($data['title']), 'description' => isset($data['description']) ? trim($data['description']) : null,
                'starts_at' => $this->localToUtc($data['starts_at'] ?? null), 'ends_at' => $this->localToUtc($data['ends_at'] ?? null),
            ];
            if (! $hasResponses) $attributes['category_id'] = $data['category_id'];
            if (! $poll->exists) { $attributes['created_by'] = $admin->id; $attributes['status'] = PollStatus::Draft; }
            $poll->fill($attributes)->save();
            $this->syncQuestions($poll, $data['questions'], $editableStructure);
            return $poll->fresh(['questions.options']);
        });
    }

    public function publish(Poll $poll): void
    {
        DB::transaction(function () use ($poll) {
            $poll = Poll::lockForUpdate()->with('questions.options')->findOrFail($poll->id);
            if ($poll->status === PollStatus::Closed) {
                if ($poll->ends_at && $poll->ends_at->isPast()) throw ValidationException::withMessages(['status' => 'Нельзя повторно открыть опрос после даты окончания.']);
                $poll->update(['status' => PollStatus::Published->value]);
                return;
            }
            if ($poll->questions->isEmpty()) throw ValidationException::withMessages(['questions' => 'Добавьте хотя бы один вопрос.']);
            foreach ($poll->questions as $question) if (in_array($question->type->value, ['single', 'multiple'], true) && $question->options->count() < 2) throw ValidationException::withMessages(['questions' => 'Для каждого вопроса добавьте минимум 2 варианта.']);
            $poll->update(['status' => PollStatus::Published->value]);
        });
    }

    public function close(Poll $poll): void { $poll->update(['status' => PollStatus::Closed->value]); }

    public function duplicate(Poll $source, Admin $admin): Poll
    {
        return DB::transaction(function () use ($source, $admin) {
            $source->load('questions.options');
            $title = $source->title.' (копия)'; $base = $title; $i = 2;
            while (Poll::where('title', $title)->exists()) $title = $base.' '.$i++;
            $copy = Poll::create(['category_id' => $source->category_id, 'created_by' => $admin->id, 'title' => $title, 'description' => $source->description, 'status' => PollStatus::Draft, 'starts_at' => $source->starts_at, 'ends_at' => $source->ends_at]);
            $map = [];
            foreach ($source->questions as $question) {
                $new = $copy->questions()->create($question->only(['position','type','text','required','scale_max','min_choices','max_choices']));
                $map[$question->id] = $new;
                foreach ($question->options as $option) $new->options()->create($option->only(['position','text']));
            }
            foreach ($source->questions as $question) {
                if ($question->depends_on_question_id && isset($map[$question->depends_on_question_id])) {
                    $new = $map[$question->id];
                    $option = $map[$question->depends_on_question_id]->options()->where('position', $question->dependencyOption?->position)->first();
                    $new->update(['depends_on_question_id' => $map[$question->depends_on_question_id]->id, 'depends_on_option_id' => $option?->id]);
                }
            }
            return $copy;
        });
    }

    private function assertStructureUnchanged(Poll $poll, array $questions): void
    {
        $existing = $poll->questions->keyBy('id');
        if ($existing->count() !== count($questions)) throw ValidationException::withMessages(['questions' => 'Нельзя добавлять или удалять вопросы после публикации.']);
        foreach ($questions as $item) {
            $question = $existing->get((int) ($item['id'] ?? 0));
            if (! $question) throw ValidationException::withMessages(['questions' => 'Список вопросов опроса нельзя подменить.']);
            foreach (['type','required','scale_max','min_choices','max_choices'] as $field) {
                $old = $question->{$field} instanceof \BackedEnum ? $question->{$field}->value : $question->{$field};
                $new = $field === 'required' ? isset($item[$field]) : ($item[$field] ?? null);
                if ((string) $old !== (string) $new) throw ValidationException::withMessages(["questions.{$field}" => 'После публикации тип вопроса и его параметры менять нельзя.']);
            }
            $options = $question->options->keyBy('id'); $posted = $item['options'] ?? [];
            if ($options->count() !== count($posted)) throw ValidationException::withMessages(['questions' => 'После публикации нельзя добавлять или удалять варианты.']);
            foreach ($posted as $option) if (! $options->has((int) ($option['id'] ?? 0))) throw ValidationException::withMessages(['questions' => 'Варианты ответа нельзя подменить.']);
        }
    }

    private function syncQuestions(Poll $poll, array $items, bool $editableStructure): void
    {
        $existing = $poll->questions()->with('options')->get()->keyBy('id'); $kept = []; $byPosition = [];
        if ($existing->isNotEmpty()) $poll->questions()->update(['position' => DB::raw('position + 10000')]);
        foreach (array_values($items) as $index => $item) {
            $id = $item['id'] ?? null;
            $attributes = ['position' => $index + 1, 'type' => $item['type'], 'text' => trim($item['text']), 'required' => isset($item['required']) && (bool) $item['required'], 'scale_max' => $item['type'] === 'scale' ? ($item['scale_max'] ?? null) : null, 'min_choices' => $item['type'] === 'multiple' ? ($item['min_choices'] ?? null) : null, 'max_choices' => $item['type'] === 'multiple' ? ($item['max_choices'] ?? null) : null];
            $question = $id && $existing->has((int) $id) ? $existing->get((int) $id) : $poll->questions()->make();
            $question->fill($attributes); $question->poll()->associate($poll); $question->save(); $kept[] = $question->id; $byPosition[$index + 1] = $question;
            if ($editableStructure) {
                $optionIds = [];
                $question->options()->update(['position' => DB::raw('position + 10000')]);
                foreach (array_values($item['options'] ?? []) as $optionIndex => $optionData) {
                    $option = isset($optionData['id']) ? $question->options()->whereKey($optionData['id'])->first() : null;
                    $option ??= $question->options()->make();
                    $option->fill(['position' => $optionIndex + 1, 'text' => trim($optionData['text'])]); $option->question()->associate($question); $option->save(); $optionIds[] = $option->id;
                }
                $question->options()->whereNotIn('id', $optionIds ?: [0])->delete();
            } else {
                $question->options()->update(['position' => DB::raw('position + 10000')]);
                foreach (array_values($item['options'] ?? []) as $optionIndex => $optionData) $question->options()->whereKey($optionData['id'])->update(['position' => $optionIndex + 1, 'text' => trim($optionData['text'])]);
            }
        }
        foreach (array_values($items) as $index => $item) {
            $question = $byPosition[$index + 1]; $dependsPosition = $item['depends_on_question_id'] ?? null;
            if ($dependsPosition) {
                $parent = $byPosition[(int) $dependsPosition] ?? PollQuestion::find((int) $dependsPosition);
                $option = $parent?->options()->find((int) ($item['depends_on_option_id'] ?? 0));
                if (! $parent || $parent->poll_id !== $poll->id || $parent->position >= $question->position || ! $option || $option->question_id !== $parent->id || $parent->type->value !== 'single') throw ValidationException::withMessages(["questions.{$index}.depends_on_option_id" => 'Условие должно ссылаться на вариант предыдущего вопроса типа «один вариант».']);
                $question->update(['depends_on_question_id' => $parent->id, 'depends_on_option_id' => $option->id]);
            } elseif ($editableStructure || $poll->questions()->find($question->id)?->depends_on_question_id) $question->update(['depends_on_question_id' => null, 'depends_on_option_id' => null]);
        }
        if ($editableStructure) {
            $poll->questions()->whereNotIn('id', $kept ?: [0])->delete();
            $poll->questions()->where('position', '>=', 10001)->update(['position' => DB::raw('position - 10000')]);
        }
        $poll->questions()->where('position', '>=', 10001)->update(['position' => DB::raw('position - 10000')]);
        foreach ($poll->questions as $question) $question->options()->where('position', '>=', 10001)->update(['position' => DB::raw('position - 10000')]);
    }

    private function localToUtc(?string $value): ?string { return $value ? Carbon::parse($value, config('polls.timezone'))->utc()->toDateTimeString() : null; }
}
