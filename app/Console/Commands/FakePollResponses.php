<?php

namespace App\Console\Commands;

use App\Models\Poll;
use App\Models\PollResponse;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FakePollResponses extends Command
{
    protected $signature = 'polls:fake-responses {poll : Poll ID} {count : Number of responses}';
    protected $description = 'Create realistic sample answers for a poll';

    public function handle(): int
    {
        $poll = Poll::with('questions.options','links')->findOrFail($this->argument('poll')); $count = (int) $this->argument('count');
        if ($count < 1 || $count > 10000) { $this->error('Count must be between 1 and 10000.'); return self::FAILURE; }
        $link = $poll->links()->first() ?? $poll->links()->create(['created_by'=>$poll->created_by,'code'=>Str::lower(Str::random(8)),'name'=>'Демо']);
        for ($i=0; $i<$count; $i++) DB::transaction(function () use ($poll,$link) {
            $visitor = hash('sha256', Str::random(64)); $started = now()->subSeconds(random_int(60,240));
            $response = PollResponse::create(['poll_id'=>$poll->id,'short_link_id'=>$link->id,'browser_hash'=>$visitor,'issued_at'=>$started,'completed_at'=>$started->copy()->addSeconds(random_int(30,180)),'duration_seconds'=>random_int(30,180)]);
            foreach ($poll->questions as $q) {
                $answer=$response->answers()->create(['question_id'=>$q->id,'question_text_snapshot'=>$q->text,'question_type_snapshot'=>$q->type->value]);
                if ($q->type->value==='single' && $q->options->isNotEmpty()) { $o=$q->options->random(); $answer->selectedOptions()->create(['option_id'=>$o->id,'option_text_snapshot'=>$o->text]); }
                elseif ($q->type->value==='multiple' && $q->options->isNotEmpty()) foreach ($q->options->random(min(random_int(1,$q->options->count()),$q->max_choices ?: $q->options->count())) as $o) $answer->selectedOptions()->create(['option_id'=>$o->id,'option_text_snapshot'=>$o->text]);
                elseif ($q->type->value==='scale') $answer->update(['scale_value'=>random_int(1,$q->scale_max)]);
                elseif ($q->type->value==='text') $answer->update(['text_value'=>['Всё понятно','Можно добавить практики','Хороший вариант'][random_int(0,2)]]);
            }
        });
        $this->info("Created {$count} sample responses for poll {$poll->id}."); return self::SUCCESS;
    }
}
