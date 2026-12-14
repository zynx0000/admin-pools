<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PollStatsController extends Controller
{
    public function __invoke(Request $request, int $id)
    {
        $key = 'api-stats:'.$request->attributes->get('apiAdmin')->id;
        $count = cache()->get($key, 0);
        if ($count >= 60) return response()->json(['message' => 'Too many requests.'], 429);
        cache()->put($key, $count + 1, 60);
        $poll = Poll::with('questions.options')->findOrFail($id);
        $questions = [];
        foreach ($poll->questions as $question) {
            $base = DB::table('poll_response_answers as a')->join('poll_responses as r','r.id','=','a.response_id')->where('r.poll_id',$poll->id)->whereNotNull('r.completed_at')->where('r.is_excluded',false)->where('a.question_id',$question->id);
            if (in_array($question->type->value,['single','multiple'],true)) {
                $counts = DB::table('poll_response_answer_options as ao')->join('poll_response_answers as a','a.id','=','ao.answer_id')->join('poll_responses as r','r.id','=','a.response_id')->where('r.poll_id',$poll->id)->whereNotNull('r.completed_at')->where('r.is_excluded',false)->where('a.question_id',$question->id)->select('ao.option_text_snapshot')->selectRaw('count(*) as total')->groupBy('ao.option_text_snapshot')->pluck('total','ao.option_text_snapshot');
                $questions[] = ['id'=>$question->id,'text'=>$question->text,'type'=>$question->type->value,'options'=>$question->options->map(fn($o)=>['text'=>$o->text,'count'=>(int)($counts[$o->text]??0)])];
            } elseif ($question->type->value === 'scale') $questions[] = ['id'=>$question->id,'text'=>$question->text,'type'=>'scale','count'=>(clone $base)->whereNotNull('scale_value')->count(),'average'=>round((float)(clone $base)->avg('scale_value'),3)];
            else $questions[] = ['id'=>$question->id,'text'=>$question->text,'type'=>'text','count'=>(clone $base)->whereNotNull('text_value')->count()];
        }
        return response()->json(['poll'=>['id'=>$poll->id,'title'=>$poll->title,'status'=>$poll->status->value],'responses'=>$poll->responses()->whereNotNull('completed_at')->where('is_excluded',false)->count(),'questions'=>$questions]);
    }
}
