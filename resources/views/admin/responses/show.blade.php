@extends('layouts.admin')
@section('title','Ответ #'.$response->id)
@section('content')
<div class="page-heading"><div><span class="eyebrow">ОТВЕТЫ / #{{ $response->id }}</span><h1>{{ $response->poll->title }}</h1><p>{{ $response->completed_at->timezone(config('polls.timezone'))->format('d.m.Y H:i:s') }} · {{ $response->duration_seconds }} секунд</p></div>@if(auth('admin')->user()->role->value==='admin')<form method="post" action="{{ route('admin.responses.exclude',$response) }}">@csrf<input type="hidden" name="excluded" value="{{ $response->is_excluded?0:1 }}"><button class="button {{ $response->is_excluded?'primary':'danger' }}">{{ $response->is_excluded?'Вернуть в статистику':'Исключить из статистики' }}</button></form>@endif</div>
@foreach($response->answers as $answer)<section class="panel response-answer"><span class="eyebrow">{{ $answer->question_type_snapshot }}</span><h2>{{ $answer->question_text_snapshot }}</h2><p>{{ $answer->selectedOptions->pluck('option_text_snapshot')->join(', ') ?: ($answer->scale_value ?? $answer->text_value ?? 'Без ответа') }}</p></section>@endforeach
@endsection
