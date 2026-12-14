<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PollResponseAnswerOption extends Model
{
    public $timestamps = false;
    protected $fillable = ['option_id', 'option_text_snapshot'];
    public function answer(): BelongsTo { return $this->belongsTo(PollResponseAnswer::class, 'answer_id'); }
    public function option(): BelongsTo { return $this->belongsTo(PollOption::class, 'option_id'); }
}
