<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollQuestion;
use App\Models\ShortLink;
use App\Models\PollResponse;
use App\Observers\AuditObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Enums\AdminRole;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-polls', fn ($admin) => $admin->role === AdminRole::Administrator);
        Gate::define('view-reports', fn ($admin) => in_array($admin->role, [AdminRole::Administrator, AdminRole::Analyst], true));
        Gate::define('manage-api-tokens', fn ($admin) => $admin->role === AdminRole::Administrator);
        Category::observe(AuditObserver::class);
        Poll::observe(AuditObserver::class);
        PollQuestion::observe(AuditObserver::class);
        PollOption::observe(AuditObserver::class);
        ShortLink::observe(AuditObserver::class);
        PollResponse::observe(AuditObserver::class);
    }
}
