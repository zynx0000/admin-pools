<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PollResponseAnswer extends Model
{
    protected $fillable = ['question_id', 'question_text_snapshot', 'question_type_snapshot', 'scale_value', 'text_value'];
    public function response(): BelongsTo { return $this->belongsTo(PollResponse::class, 'response_id'); }
    public function question(): BelongsTo { return $this->belongsTo(PollQuestion::class, 'question_id'); }
    public function selectedOptions(): HasMany { return $this->hasMany(PollResponseAnswerOption::class, 'answer_id'); }
}
