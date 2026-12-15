@extends('layouts.admin')
@section('title', 'Короткие ссылки')
@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow"><a href="{{ route('admin.polls.show', $poll) }}">{{ $poll->title }}</a> / ССЫЛКИ</span>
        <h1>Ссылки опроса</h1>
        <p>Создавайте ссылки с отдельными лимитами.</p>
        @unless($poll->canAcceptResponses())
            <p class="muted">Ссылку можно создать заранее. Ответы начнут приниматься после публикации и в период действия опроса.</p>
        @endunless
    </div>
    <a class="button primary" href="{{ route('admin.polls.links.create', $poll) }}">＋ Новая ссылка</a>
</div>
<div class="panel table-wrap">
    <table>
        <thead><tr><th>Название / URL</th><th>Статус</th><th>Ответы</th><th>Лимит</th><th></th></tr></thead>
        <tbody>
            @forelse($links as $link)
                <tr>
                    <td><strong>{{ $link->name }}</strong><small class="subline"><a href="{{ route('public.poll', $link->code) }}">{{ route('public.poll', $link->code) }}</a> · открытий {{ $link->opens_count }}</small></td>
                    <td><span class="badge {{ $link->is_active ? 'published' : 'closed' }}">{{ $link->is_active ? 'Активна' : 'Отключена' }}</span></td>
                    <td>{{ $link->completed_count }}</td>
                    <td>{{ $link->limit ?? 'Без лимита' }}</td>
                    <td class="actions"><a class="button small" href="{{ route('admin.polls.links.edit', [$poll, $link]) }}">Изменить</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Ссылок пока нет.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination">{{ $links->links() }}</div>
@endsection
