<?php

namespace App\Models;

use App\Enums\PollStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Poll extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['category_id', 'created_by', 'title', 'description', 'status', 'starts_at', 'ends_at', 'shuffle_options', 'is_imported'];
    protected function casts(): array { return ['status' => PollStatus::class, 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'shuffle_options' => 'boolean', 'is_imported' => 'boolean']; }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function creator(): BelongsTo { return $this->belongsTo(Admin::class, 'created_by'); }
    public function questions(): HasMany { return $this->hasMany(PollQuestion::class)->orderBy('position'); }
    public function links(): HasMany { return $this->hasMany(ShortLink::class); }
    public function responses(): HasMany { return $this->hasMany(PollResponse::class); }
    public function scopePublished(Builder $query): Builder { return $query->where('status', PollStatus::Published->value)->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now())); }
    public function canAcceptResponses(): bool { return $this->status === PollStatus::Published && (! $this->starts_at || $this->starts_at->isPast()) && (! $this->ends_at || $this->ends_at->isFuture()); }
    public function hasResponses(): bool { return $this->responses()->whereNotNull('completed_at')->exists(); }
}
