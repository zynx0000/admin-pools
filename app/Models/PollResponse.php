<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PollResponse extends Model
{
    protected $fillable = ['poll_id', 'short_link_id', 'browser_hash', 'ip_address', 'user_agent', 'issued_at', 'completed_at', 'duration_seconds', 'is_suspicious', 'is_excluded'];
    protected function casts(): array { return ['issued_at' => 'datetime', 'completed_at' => 'datetime', 'is_suspicious' => 'boolean', 'is_excluded' => 'boolean']; }
    public function poll(): BelongsTo { return $this->belongsTo(Poll::class); }
    public function shortLink(): BelongsTo { return $this->belongsTo(ShortLink::class); }
    public function answers(): HasMany { return $this->hasMany(PollResponseAnswer::class, 'response_id'); }
}
