<?php

namespace App\Observers;

use App\Models\Category;
use App\Models\Poll;
use App\Models\PollQuestion;
use App\Models\PollOption;
use App\Models\ShortLink;
use App\Models\PollResponse;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

class AuditObserver
{
    private function eligible(Model $model): bool
    {
        return $model instanceof Category || $model instanceof Poll || $model instanceof PollQuestion || $model instanceof PollOption || $model instanceof ShortLink || $model instanceof PollResponse;
    }
    public function created(Model $model): void { if ($this->eligible($model)) app(AuditLogger::class)->record('created', $model); }
    public function updated(Model $model): void
    {
        if (! $this->eligible($model)) return;
        $changes = [];
        foreach ($model->getChanges() as $key => $value) {
            if (in_array($key, ['updated_at', 'title_key'], true)) continue;
            $changes[$key] = ['old' => $model->getOriginal($key), 'new' => $value];
        }
        if ($changes) app(AuditLogger::class)->record('updated', $model, changes: $changes);
    }
    public function deleted(Model $model): void { if ($this->eligible($model)) app(AuditLogger::class)->record('deleted', $model); }
}
