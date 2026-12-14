<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PollStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Poll;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $recent = Poll::query()->with('category')->withCount(['responses as response_count' => fn ($q) => $q->whereNotNull('completed_at')->where('is_excluded', false)])->latest()->limit(5)->get();
        return view('admin.dashboard', [
            'admin' => auth('admin')->user(), 'polls' => Poll::count(), 'categories' => Category::count(),
            'published' => Poll::where('status', PollStatus::Published->value)->count(),
            'responses' => \App\Models\PollResponse::whereNotNull('completed_at')->where('is_excluded', false)->count(),
            'recent' => $recent, 'audit' => AuditLog::with('admin')->latest('created_at')->limit(5)->get(),
        ]);
    }
}
