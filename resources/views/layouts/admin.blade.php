<!doctype html>
<html lang="ru">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title','Панель опросов') · Pulse</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><div class="shell">
<aside class="sidebar">
    <a class="brand" href="{{ route('admin.dashboard') }}"><span class="brand-icon">P</span><span>pulse<small>ОПРОСЫ И АНАЛИТИКА</small></span></a>
    <div class="nav-label">РАБОЧЕЕ ПРОСТРАНСТВО</div>
    <a href="{{ route('admin.dashboard') }}">⌂ <span>Обзор</span></a>
    <a href="{{ route('admin.polls.index') }}">▤ <span>Опросы</span></a>
    <a href="{{ route('admin.categories.index') }}">▦ <span>Категории</span></a>
    <a href="{{ route('admin.responses.index') }}">☷ <span>Ответы</span></a>
    <a href="{{ route('admin.reports') }}">◷ <span>Аналитика</span></a>
    @if(auth('admin')->user()->role->value==='admin')
    <div class="nav-label">УПРАВЛЕНИЕ</div>
    <a href="{{ route('admin.api-tokens.index') }}">⌘ <span>API токены</span></a>
    <a href="{{ route('admin.audit.index') }}">◴ <span>Журнал действий</span></a>
    @endif
    <div class="sidebar-foot"><span class="avatar">{{ mb_substr(auth('admin')->user()->name,0,1) }}</span><div>{{ auth('admin')->user()->name }}<small>{{ auth('admin')->user()->role->value }}</small></div><form method="post" action="{{ route('admin.logout') }}">@csrf<button class="icon-button" title="Выйти">↗</button></form></div>
</aside>
<main class="main"><header class="topbar"><div><span class="crumb">КОНСОЛЬ</span><span class="slash">/</span> @yield('title','Обзор')</div><div class="top-right"><span class="live-dot"></span> Система активна <span class="avatar small-avatar">{{ mb_substr(auth('admin')->user()->name,0,1) }}</span></div></header>
<div class="content">@if(session('success'))<div class="notice">{{ session('success') }}</div>@endif @if(session('error'))<div class="notice error">{{ session('error') }}</div>@endif @if($errors->any())<div class="notice error">{{ $errors->first() }}</div>@endif @yield('content')</div></main>
</div></body></html>
