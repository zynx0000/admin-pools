<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\PollResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResponseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['poll_id' => ['nullable', 'integer', 'exists:polls,id'], 'link_id' => ['nullable', 'integer'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'suspicious' => ['nullable', 'in:0,1'], 'excluded' => ['nullable', 'in:0,1']]);
        $responses = PollResponse::with(['poll', 'shortLink'])->whereNotNull('completed_at')->when(isset($filters['poll_id']), fn ($q) => $q->where('poll_id', $filters['poll_id']))->when(isset($filters['link_id']), fn ($q) => $q->where('short_link_id', $filters['link_id']))->when(isset($filters['from']), fn ($q) => $q->whereDate('completed_at', '>=', now()->parse($filters['from'], config('polls.timezone'))->utc()))->when(isset($filters['to']), fn ($q) => $q->whereDate('completed_at', '<=', now()->parse($filters['to'], config('polls.timezone'))->utc()))->when(isset($filters['suspicious']), fn ($q) => $q->where('is_suspicious', (bool) $filters['suspicious']))->when(isset($filters['excluded']), fn ($q) => $q->where('is_excluded', (bool) $filters['excluded']))->latest('completed_at')->paginate(20)->withQueryString();
        return view('admin.responses.index', ['responses' => $responses, 'polls' => Poll::orderBy('title')->get(), 'filters' => $filters]);
    }
    public function show(PollResponse $response) { $response->load('poll', 'shortLink', 'answers.selectedOptions'); return view('admin.responses.show', compact('response')); }
    public function exclude(Request $request, PollResponse $response)
    {
        $request->validate(['excluded' => ['required', 'boolean']]);
        $response->update(['is_excluded' => $request->boolean('excluded')]);
        return back()->with('success', 'Статус ответа в отчётах обновлён.');
    }
    public function export(Poll $poll): StreamedResponse
    {
        $questions = $poll->questions()->orderBy('position')->get();
        return response()->streamDownload(function () use ($poll, $questions) {
            $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_merge(['ID ответа', 'Дата по времени Asia/Almaty', 'Ссылка', 'Подозрительный', 'Исключён'], $questions->map(fn ($q) => $q->text)->all()), ';');
            $poll->responses()->whereNotNull('completed_at')->where('is_excluded', false)->with('answers.selectedOptions', 'shortLink')->orderBy('id')->chunkById(50000, function ($responses) use ($out, $questions) {
                foreach ($responses as $response) {
                    $answers = $response->answers->keyBy('question_id'); $row = [$response->id, $response->completed_at->timezone(config('polls.timezone'))->format('Y-m-d H:i:s'), $response->shortLink->code, $response->is_suspicious ? 'Да' : 'Нет', $response->is_excluded ? 'Да' : 'Нет'];
                    foreach ($questions as $question) { $answer = $answers->get($question->id); $row[] = $answer ? ($answer->selectedOptions->pluck('option_text_snapshot')->join(' | ') ?: ($answer->scale_value ?? $answer->text_value ?? '')) : ''; }
                    fputcsv($out, $row, ';');
                }
            }); fclose($out);
        }, 'poll-'.$poll->id.'-responses.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
    public function reports(Request $request)
    {
        $poll = Poll::with('questions.options')->find($request->integer('poll_id') ?: Poll::query()->value('id'));
        if (! $poll) return view('admin.reports.index', ['poll' => null, 'reports' => []]);
        $reports = [];
        foreach ($poll->questions as $question) {
            $base = DB::table('poll_response_answers as a')->join('poll_responses as r', 'r.id', '=', 'a.response_id')->where('r.poll_id', $poll->id)->whereNotNull('r.completed_at')->where('r.is_excluded', false)->where('a.question_id', $question->id);
            if ($question->type->value === 'single' || $question->type->value === 'multiple') {
                $counts = DB::table('poll_response_answer_options as ao')->join('poll_response_answers as a', 'a.id', '=', 'ao.answer_id')->join('poll_responses as r', 'r.id', '=', 'a.response_id')->leftJoin('poll_options as o', 'o.id', '=', 'ao.option_id')->where('r.poll_id', $poll->id)->whereNotNull('r.completed_at')->where('r.is_excluded', false)->where('a.question_id', $question->id)->select('ao.option_text_snapshot', 'o.position')->selectRaw('count(*) as aggregate')->groupBy('ao.option_text_snapshot', 'o.position')->get()->keyBy('option_text_snapshot');
                $total = $counts->sum('aggregate'); $floors = []; $remainders = []; $used = 0;
                foreach ($question->options as $option) { $count = (int) ($counts[$option->text]->aggregate ?? 0); $raw = $total ? 10000 * $count / $total : 0; $floors[$option->id] = (int) floor($raw); $remainders[$option->id] = $raw - floor($raw); $used += $floors[$option->id]; }
                $ids = $question->options->pluck('id')->all(); usort($ids, fn ($a,$b) => ($remainders[$b] <=> $remainders[$a]) ?: (($question->options->firstWhere('id',$a)->position) <=> ($question->options->firstWhere('id',$b)->position)));
                foreach (array_slice($ids, 0, 10000 - $used) as $id) $floors[$id]++;
                $reports[$question->id] = ['counts' => $question->options->map(fn ($o) => ['text' => $o->text, 'count' => (int) ($counts[$o->text]->aggregate ?? 0), 'percent' => round(($floors[$o->id] ?? 0) / 100, 2)]), 'responses' => (int) $total];
            } elseif ($question->type->value === 'scale') {
                $values = (clone $base)->whereNotNull('a.scale_value')->orderBy('a.scale_value')->pluck('a.scale_value')->map(fn ($x) => (int) $x); $n = $values->count();
                $reports[$question->id] = ['count' => $n, 'mean' => $n ? round($values->avg(), 3) : null, 'median' => $n ? ($n % 2 ? $values[intdiv($n,2)] : ($values[$n/2-1]+$values[$n/2])/2) : null, 'distribution' => $values->countBy()->all()];
            } else $reports[$question->id] = ['count' => (clone $base)->whereNotNull('a.text_value')->count(), 'latest' => (clone $base)->whereNotNull('a.text_value')->orderByDesc('a.id')->limit(10)->pluck('a.text_value')];
        }
        return view('admin.reports.index', compact('poll', 'reports'));
    }
}
