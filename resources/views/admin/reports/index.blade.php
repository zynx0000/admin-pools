@extends('layouts.admin')
@section('title','Аналитика')
@section('content')
@if(!$poll)
<div class="page-heading"><div><span class="eyebrow">ОТЧЁТЫ</span><h1>Аналитика</h1><p>Создайте опрос, чтобы увидеть результаты.</p></div><a class="button primary" href="{{ route('admin.polls.create') }}">＋ Создать опрос</a></div>
@else
<div class="page-heading"><div><span class="eyebrow">ОТЧЁТЫ</span><h1>Аналитика опроса</h1><p>{{ $poll->title }}</p></div><a class="button" href="{{ route('admin.polls.responses.export',$poll) }}">↓ Выгрузить CSV</a></div>
<div class="panel-head report-select"><form method="get"><select name="poll_id" onchange="this.form.submit()">@foreach(\App\Models\Poll::orderBy('title')->get() as $item)<option value="{{ $item->id }}" @selected($item->id===$poll->id)>{{ $item->title }}</option>@endforeach</select></form><a href="{{ route('admin.responses.index',['poll_id'=>$poll->id]) }}">Ответы опроса →</a></div>
@foreach($poll->questions as $question)
<section class="panel report-card"><div class="eyebrow">ВОПРОС {{ sprintf('%02d',$question->position) }} · {{ $question->type->value }}</div><h2>{{ $question->text }}</h2>
@php($report=$reports[$question->id])
@if(isset($report['counts']))<p class="muted">{{ $report['responses'] }} выборов · проценты округлены до целых</p>@foreach($report['counts'] as $item)<div class="bar-row"><div><span>{{ $item['text'] }}</span><strong>{{ $item['count'] }} · {{ number_format($item['percent'],2) }}%</strong></div><div class="bar-track"><i style="width:{{ min(100,$item['percent']) }}%"></i></div></div>@endforeach
@elseif(isset($report['mean']))<div class="metric-row"><div><strong>{{ $report['mean']??'—' }}</strong><span>Среднее</span></div><div><strong>{{ $report['median']??'—' }}</strong><span>Медиана</span></div><div><strong>{{ $report['count'] }}</strong><span>Ответов</span></div></div><div class="option-chips">@foreach($report['distribution'] as $value=>$count)<span>{{ $value }} баллов · {{ $count }}</span>@endforeach</div>
@else<p class="muted">Текстовых ответов: {{ $report['count'] }}</p>@forelse($report['latest'] as $text)<blockquote>{{ $text }}</blockquote>@empty<p class="empty">Ответов пока нет</p>@endforelse
@endif</section>
@endforeach
@endif
@endsection
