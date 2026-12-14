<?php

namespace App\Models;

use App\Enums\LinkStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;
    protected $fillable = ['poll_id', 'created_by', 'code', 'name', 'limit', 'expires_at', 'is_active', 'opens_count', 'click_count', 'start_count'];
    protected function casts(): array { return ['expires_at' => 'datetime', 'is_active' => 'boolean']; }
    public function poll(): BelongsTo { return $this->belongsTo(Poll::class); }
    public function creator(): BelongsTo { return $this->belongsTo(Admin::class, 'created_by'); }
    public function responses(): HasMany { return $this->hasMany(PollResponse::class); }
    public function scopeAvailable(Builder $query): Builder { return $query->where('is_active', true)->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->where(fn ($q) => $q->whereNull('limit')->orWhereRaw('(select count(*) from poll_responses where poll_responses.short_link_id = short_links.id and poll_responses.completed_at is not null) < short_links.`limit`')); }
    public function status(): LinkStatus
    {
        if (! $this->is_active) return LinkStatus::Inactive;
        if ($this->expires_at && $this->expires_at->isPast()) return LinkStatus::Expired;
        if ($this->limit !== null && $this->responses()->whereNotNull('completed_at')->count() >= $this->limit) return LinkStatus::Exhausted;
        return LinkStatus::Active;
    }
}
