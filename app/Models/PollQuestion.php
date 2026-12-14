<?php

namespace App\Models;

use App\Enums\QuestionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PollQuestion extends Model
{
    public $timestamps = false;
    protected $fillable = ['position', 'type', 'text', 'required', 'scale_max', 'min_choices', 'max_choices', 'depends_on_question_id', 'depends_on_option_id'];
    protected function casts(): array { return ['type' => QuestionType::class, 'required' => 'boolean']; }
    public function poll(): BelongsTo { return $this->belongsTo(Poll::class); }
    public function options(): HasMany { return $this->hasMany(PollOption::class, 'question_id')->orderBy('position'); }
    public function dependencyQuestion(): BelongsTo { return $this->belongsTo(self::class, 'depends_on_question_id'); }
    public function dependencyOption(): BelongsTo { return $this->belongsTo(PollOption::class, 'depends_on_option_id'); }
    public function answers(): HasMany { return $this->hasMany(PollResponseAnswer::class, 'question_id'); }
}
