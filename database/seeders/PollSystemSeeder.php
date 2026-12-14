<?php

namespace Database\Seeders;

use App\Enums\PollStatus;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Poll;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PollSystemSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect(json_decode(file_get_contents(base_path('media/categories.json')), true))
            ->mapWithKeys(fn ($item) => [$item['title'] => Category::updateOrCreate(['title_key' => mb_strtolower(trim($item['title']))], ['title' => trim($item['title'])])]);
        $admin = Admin::where('login', 'admin')->firstOrFail();
        foreach (json_decode(file_get_contents(base_path('media/polls.json')), true) as $item) {
            if (Poll::where('title', $item['title'])->exists()) continue;
            DB::transaction(function () use ($item, $categories, $admin) {
                $poll = Poll::create(['category_id' => $categories[$item['category']]->id, 'created_by' => $admin->id, 'title' => $item['title'], 'description' => $item['description'], 'status' => PollStatus::Draft, 'starts_at' => $item['starts_at'], 'ends_at' => $item['ends_at'], 'is_imported' => true]);
                $position = 0;
                foreach ($item['questions'] as $questionData) {
                    $question = $poll->questions()->create(['position' => ++$position, 'type' => $questionData['type'], 'text' => $questionData['text'], 'required' => $questionData['required'], 'scale_max' => $questionData['scale_max'] ?? null, 'min_choices' => $questionData['min_choices'] ?? null, 'max_choices' => $questionData['max_choices'] ?? null]);
                    foreach ($questionData['options'] ?? [] as $i => $option) $question->options()->create(['position' => $i + 1, 'text' => $option]);
                }
                $poll->update(['status' => $item['status']]);
            });
        }
    }
}
