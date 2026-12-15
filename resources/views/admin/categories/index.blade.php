@extends('layouts.admin')
@section('title','Категории')
@section('content')
<div class="page-heading"><div><span class="eyebrow">СТРУКТУРА</span><h1>Категории</h1><p>Группируйте опросы по темам.</p></div>@if(auth('admin')->user()->role->value==='admin')<a class="button primary" href="{{ route('admin.categories.create') }}">＋ Новая категория</a>@endif</div>
<div class="panel table-wrap"><table><thead><tr><th>Название</th><th>Опросов</th><th>Создана</th>@if(auth('admin')->user()->role->value==='admin')<th></th>@endif</tr></thead><tbody>
@forelse($categories as $category)
<tr><td><span class="category-icon">▦</span>@if(auth('admin')->user()->role->value==='admin') <a class="strong" href="{{ route('admin.categories.edit',$category) }}">{{ $category->title }}</a>@else <span class="strong">{{ $category->title }}</span>@endif</td><td>{{ $category->poll_total }}</td><td>{{ $category->created_at->timezone(config('polls.timezone'))->format('d.m.Y') }}</td>@if(auth('admin')->user()->role->value==='admin')<td class="actions"><a class="button small" href="{{ route('admin.categories.edit',$category) }}">Изменить</a><form method="post" action="{{ route('admin.categories.destroy',$category) }}">@csrf @method('DELETE')<button class="button small danger" onclick="return confirm('Удалить категорию?')">Удалить</button></form></td>@endif</tr>
@empty<tr><td colspan="4" class="empty">Категорий пока нет.</td></tr>@endforelse</tbody></table></div><div class="pagination">{{ $categories->links() }}</div>
@endsection
