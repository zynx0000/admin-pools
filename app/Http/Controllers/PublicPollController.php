<?php

namespace App\Http\Controllers;

use App\Enums\PollStatus;
use App\Http\Requests\SubmitPollResponseRequest;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PublicPollController extends Controller
{
    public function show(Request $request, string $code)
    {
        $link = ShortLink::available()->where('code', $code)->whereHas('poll')->with('poll.questions.options', 'poll.category')->firstOrFail();
        $poll = $link->poll;
        abort_unless($poll->status === PollStatus::Published && (! $poll->starts_at || $poll->starts_at->isPast()) && (! $poll->ends_at || $poll->ends_at->isFuture()), 404);
        $visitor = $request->cookie('poll_browser') ?: Str::random(48);
        $hash = hash('sha256', $visitor);
        if (PollResponse::where('short_link_id', $link->id)->where('browser_hash', $hash)->whereNotNull('completed_at')->exists()) return response()->view('public.poll-done', compact('poll'))->withCookie(cookie('poll_browser', $visitor, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'Lax'));
        $key = 'poll-open:'.$link->id.':'.$hash;
        if (! cache()->has($key)) { $link->increment('opens_count'); cache()->put($key, true, now()->addMinutes(30)); }
        if (! session()->has('poll-started:'.$link->id.':'.$hash)) { $link->increment('start_count'); session()->put('poll-started:'.$link->id.':'.$hash, true); }
        session()->put('poll-issued:'.$link->id.':'.$hash, now()->timestamp);
        $cookie = cookie('poll_browser', $visitor, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'Lax');
        return response()->view('public.poll', compact('poll', 'link'))->withCookie($cookie);
    }

    public function submit(SubmitPollResponseRequest $request, string $code)
    {
        $key = 'poll-submit:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) return response()->json(['message' => 'Подождите минуту перед следующей отправкой.'], 429);
        RateLimiter::hit($key, 60);
        $link = ShortLink::available()->where('code', $code)->whereHas('poll')->firstOrFail();
        $poll = Poll::with('questions.options')->findOrFail($link->poll_id);
        abort_unless((! $poll->starts_at || $poll->starts_at->isPast()) && (! $poll->ends_at || $poll->ends_at->isFuture()) && $poll->status === PollStatus::Published, 404);
        $browser = $request->cookie('poll_browser');
        abort_unless($browser, 419, 'Сначала откройте опрос в браузере.');
        $hash = hash('sha256', $browser);
        $questions = $poll->questions->keyBy('id');
        $data = $request->validated();
        $issued = (int) session()->pull('poll-issued:'.$link->id.':'.$hash, now()->timestamp);
        DB::transaction(function () use ($request, $link, $poll, $questions, $data, $hash, $issued) {
            $locked = ShortLink::whereKey($link->id)->lockForUpdate()->firstOrFail();
            if ($locked->limit !== null && $locked->responses()->whereNotNull('completed_at')->count() >= $locked->limit) throw ValidationException::withMessages(['poll' => 'Лимит ответов достигнут.']);
            if (PollResponse::where('short_link_id', $link->id)->where('browser_hash', $hash)->exists()) throw ValidationException::withMessages(['poll' => 'Вы уже отправили ответ.']);
            $answers = $data['answers']; $visible = [];
            foreach ($questions as $question) {
                $isVisible = ! $question->depends_on_question_id || (($answers[$question->depends_on_question_id]['option'] ?? null) == $question->depends_on_option_id);
                if (! $isVisible) continue;
                $visible[] = $question;
                $value = $answers[$question->id] ?? null;
                if ($question->required && ($value === null || $value === '' || $value === [])) throw ValidationException::withMessages(["answers.{$question->id}" => 'Ответьте на обязательный вопрос.']);
                if ($value === null || $value === '') continue;
                if ($question->type->value === 'single') abort_unless($question->options->contains('id', (int) $value['option']), 422);
                if ($question->type->value === 'multiple') {
                    $ids = array_map('intval', $value['options'] ?? []);
                    abort_unless(count($ids) >= $question->min_choices && count($ids) <= $question->max_choices && count(array_unique($ids)) === count($ids) && $question->options->whereIn('id', $ids)->count() === count($ids), 422);
                }
                if ($question->type->value === 'scale') abort_unless(filter_var($value['scale'] ?? null, FILTER_VALIDATE_INT) && $value['scale'] >= 1 && $value['scale'] <= $question->scale_max, 422);
                if ($question->type->value === 'text') abort_unless(is_string($value['text'] ?? null) && mb_strlen($value['text']) <= 5000, 422);
            }
            foreach ($answers as $id => $_) abort_unless($questions->has((int) $id), 422);
            $duration = max(0, now()->timestamp - $issued);
            $response = PollResponse::create(['poll_id' => $poll->id, 'short_link_id' => $link->id, 'browser_hash' => $hash, 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000), 'issued_at' => now()->subSeconds(min($duration, 86400)), 'completed_at' => now(), 'duration_seconds' => $duration, 'is_suspicious' => $duration < count($visible) * config('polls.seconds_per_question')]);
            foreach ($visible as $question) {
                $value = $answers[$question->id] ?? []; $answer = $response->answers()->create(['question_id' => $question->id, 'question_text_snapshot' => $question->text, 'question_type_snapshot' => $question->type->value, 'scale_value' => $value['scale'] ?? null, 'text_value' => $value['text'] ?? null]);
                $ids = $question->type->value === 'single' ? [($value['option'] ?? null)] : ($value['options'] ?? []);
                foreach ($question->options->whereIn('id', array_filter($ids)) as $option) $answer->selectedOptions()->create(['option_id' => $option->id, 'option_text_snapshot' => $option->text]);
            }
        });
        return redirect()->route('public.poll', $code);
    }
}
