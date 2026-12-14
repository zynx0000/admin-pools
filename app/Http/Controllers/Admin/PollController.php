<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PollStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\PollIndexRequest;
use App\Http\Requests\SavePollRequest;
use App\Models\Category;
use App\Models\Poll;
use App\Services\PollManagementService;
use Illuminate\Http\Request;

class PollController extends Controller
{
    public function index(PollIndexRequest $request)
    {
        $filters = $request->validated();
        $query = Poll::query()->with(['category', 'creator'])->withCount(['responses as response_count' => fn ($q) => $q->whereNotNull('completed_at')->where('is_excluded', false)])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status));
        if (($filters['sort'] ?? null) === 'response_count') $query->orderBy('response_count', $filters['direction'] ?? 'desc');
        else $query->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc');
        $polls = $query->orderByDesc('id')->paginate(10)->withQueryString();
        return view('admin.polls.index', ['polls' => $polls, 'categories' => Category::orderBy('title')->get(), 'filters' => $filters]);
    }

    public function deleted()
    {
        $polls = Poll::onlyTrashed()->with(['category', 'creator'])->withCount(['responses as response_count' => fn ($q) => $q->whereNotNull('completed_at')->where('is_excluded', false)])->latest('deleted_at')->paginate(10);
        return view('admin.polls.deleted', compact('polls'));
    }
    public function create() { return view('admin.polls.form', ['poll' => (new Poll)->load('questions.options'), 'categories' => Category::orderBy('title')->get()]); }
    public function store(SavePollRequest $request, PollManagementService $service)
    {
        $poll = $service->save($request->validated(), $request->user('admin'));
        return redirect()->route('admin.polls.show', $poll)->with('success', 'Опрос создан как черновик.');
    }
    public function show(Poll $poll)
    {
        $poll->load(['category', 'creator', 'questions.options', 'links' => fn ($q) => $q->withCount(['responses as response_count' => fn ($r) => $r->whereNotNull('completed_at')])]);
        return view('admin.polls.show', compact('poll'));
    }
    public function edit(Poll $poll)
    {
        $poll->load('questions.options');
        return view('admin.polls.form', ['poll' => $poll, 'categories' => Category::orderBy('title')->get()]);
    }
    public function update(SavePollRequest $request, Poll $poll, PollManagementService $service)
    {
        $poll = $service->save($request->validated(), $request->user('admin'), $poll);
        return redirect()->route('admin.polls.show', $poll)->with('success', 'Опрос сохранён.');
    }
    public function duplicate(Poll $poll, PollManagementService $service)
    {
        $copy = $service->duplicate($poll, request()->user('admin'));
        return redirect()->route('admin.polls.edit', $copy)->with('success', 'Создан черновик-копия опроса.');
    }
    public function publish(Poll $poll, PollManagementService $service)
    {
        $service->publish($poll);
        return back()->with('success', 'Опрос опубликован.');
    }
    public function close(Poll $poll, PollManagementService $service)
    {
        abort_if($poll->status !== PollStatus::Published, 422, 'Закрыть можно только опубликованный опрос.');
        $service->close($poll);
        return back()->with('success', 'Опрос закрыт.');
    }
    public function destroy(Poll $poll)
    {
        $poll->delete();
        return redirect()->route('admin.polls.index')->with('success', 'Опрос перемещён в удалённые.');
    }
    public function restore(int $id)
    {
        $poll = Poll::onlyTrashed()->findOrFail($id);
        $poll->restore();
        return back()->with('success', 'Опрос восстановлен.');
    }
    public function forceDelete(int $id)
    {
        $poll = Poll::onlyTrashed()->findOrFail($id);
        abort_if($poll->responses()->exists() || $poll->links()->withTrashed()->exists(), 409, 'Нельзя удалить навсегда: существуют ответы или короткие ссылки.');
        $poll->forceDelete();
        return back()->with('success', 'Опрос удалён навсегда.');
    }
}
