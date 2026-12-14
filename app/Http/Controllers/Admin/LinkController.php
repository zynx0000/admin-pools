<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\ShortLink;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LinkController extends Controller
{
    public function index(Poll $poll) { return view('admin.links.index', ['poll' => $poll, 'links' => $poll->links()->withTrashed()->withCount(['responses as completed_count' => fn ($q) => $q->whereNotNull('completed_at')])->latest()->paginate(20)]); }
    public function create(Poll $poll) { return view('admin.links.form', ['poll' => $poll, 'link' => new ShortLink]); }
    public function store(Request $request, Poll $poll)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:64'], 'limit' => ['nullable', 'integer', 'min:1'], 'expires_at' => ['nullable', 'date', 'after:now']]);
        $link = $poll->links()->create(['created_by' => $request->user('admin')->id, 'code' => $this->code(), 'name' => trim($data['name']), 'limit' => $data['limit'] ?? null, 'expires_at' => isset($data['expires_at']) ? Carbon::parse($data['expires_at'], config('polls.timezone'))->utc() : null, 'opens_count' => 0, 'click_count' => 0, 'start_count' => 0]);
        return redirect()->route('admin.polls.links.index', $poll)->with('success', 'Ссылка создана: '.route('public.poll', $link->code));
    }
    public function edit(Poll $poll, ShortLink $link) { abort_unless($link->poll_id === $poll->id, 404); return view('admin.links.form', compact('poll', 'link')); }
    public function update(Request $request, Poll $poll, ShortLink $link)
    {
        abort_unless($link->poll_id === $poll->id, 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:64'], 'limit' => ['nullable', 'integer', 'min:1'], 'expires_at' => ['nullable', 'date'], 'is_active' => ['nullable', 'boolean']]);
        $link->update(['name' => trim($data['name']), 'limit' => $data['limit'] ?? null, 'expires_at' => isset($data['expires_at']) ? Carbon::parse($data['expires_at'], config('polls.timezone'))->utc() : null, 'is_active' => $request->boolean('is_active')]);
        return redirect()->route('admin.polls.links.index', $poll)->with('success', 'Ссылка обновлена.');
    }
    public function destroy(Poll $poll, ShortLink $link) { abort_unless($link->poll_id === $poll->id, 404); $link->delete(); return back()->with('success', 'Ссылка архивирована.'); }
    private function code(): string
    {
        do { $code = Str::random(config('polls.code_length')); $code = mb_strtolower(preg_replace('/[^a-z0-9]/i', '', $code)); } while (strlen($code) !== config('polls.code_length') || ShortLink::withTrashed()->where('code', $code)->exists());
        return $code;
    }
}
