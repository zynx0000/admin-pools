<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['action' => ['nullable', 'string', 'max:64'], 'entity_type' => ['nullable', 'string', 'max:120'], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $logs = AuditLog::with('admin')->when($filters['action'] ?? null, fn ($q,$v) => $q->where('action',$v))->when($filters['entity_type'] ?? null, fn ($q,$v) => $q->where('entity_type',$v))->when($filters['from'] ?? null, fn ($q,$v) => $q->whereDate('created_at','>=',now()->parse($v,config('polls.timezone'))->utc()))->when($filters['to'] ?? null, fn ($q,$v) => $q->whereDate('created_at','<=',now()->parse($v,config('polls.timezone'))->utc()))->latest('created_at')->paginate(30)->withQueryString();
        return view('admin.audit.index', compact('logs','filters'));
    }
}
