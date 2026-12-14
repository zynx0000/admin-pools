<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PollOption extends Model
{
    public $timestamps = false;
    protected $fillable = ['position', 'text'];
    public function question(): BelongsTo { return $this->belongsTo(PollQuestion::class, 'question_id'); }
}
