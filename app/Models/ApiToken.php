<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiToken extends Model
{
    protected $fillable = ['admin_id', 'name', 'token_hash', 'last_used_at', 'revoked_at'];
    protected function casts(): array { return ['last_used_at' => 'datetime', 'revoked_at' => 'datetime']; }
    public function admin(): BelongsTo { return $this->belongsTo(Admin::class); }
}
