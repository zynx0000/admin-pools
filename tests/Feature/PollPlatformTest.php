<?php

namespace Tests\Feature;

use App\Enums\PollStatus;
use App\Models\Admin;
use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PollPlatformTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Admin::create(['login'=>'admin','name'=>'Администратор','role'=>'admin','password'=>'toor']);
        $this->category = Category::create(['title'=>'Образование','title_key'=>'образование']);
    }

    private function poll(string $status = 'published'): Poll
    {
        $poll = Poll::create(['category_id'=>$this->category->id,'created_by'=>$this->admin->id,'title'=>'Тестовый опрос','status'=>$status]);
        $q = $poll->questions()->create(['position'=>1,'type'=>'single','text'=>'Выберите вариант','required'=>true]);
        $q->options()->create(['position'=>1,'text'=>'Да']); $q->options()->create(['position'=>2,'text'=>'Нет']);
        return $poll->fresh('questions.options');
    }

    private function link(Poll $poll, ?int $limit = null): ShortLink
    {
        return $poll->links()->create(['created_by'=>$this->admin->id,'code'=>Str::lower(Str::random(8)),'name'=>'Демо','limit'=>$limit]);
    }

    public function test_login_screen_is_available(): void { $this->get('/admin/login')->assertOk()->assertSee('Войти в панель'); }
    public function test_admin_can_login_and_is_redirected_to_dashboard(): void { $this->post('/admin/login',['login'=>'admin','password'=>'toor'])->assertRedirect('/admin'); $this->assertAuthenticatedAs($this->admin,'admin'); }
    public function test_invalid_login_is_rejected(): void { $this->from('/admin/login')->post('/admin/login',['login'=>'admin','password'=>'bad'])->assertRedirect('/admin/login')->assertSessionHasErrors('login'); }
    public function test_logout_clears_admin_session(): void { $this->actingAs($this->admin,'admin')->post('/admin/logout')->assertRedirect('/admin/login'); $this->assertGuest('admin'); }
    public function test_guest_is_redirected_to_login(): void { $this->get('/admin')->assertRedirect('/admin/login'); }
    public function test_authenticated_admin_can_see_dashboard(): void { $this->actingAs($this->admin,'admin')->get('/admin')->assertOk()->assertSee('Добро пожаловать'); }
    public function test_admin_can_list_categories(): void { $this->actingAs($this->admin,'admin')->get('/admin/categories')->assertOk()->assertSee('Образование'); }
    public function test_admin_can_create_category(): void { $this->actingAs($this->admin,'admin')->post('/admin/categories',['title'=>'Новые темы'])->assertRedirect('/admin/categories'); $this->assertDatabaseHas('categories',['title'=>'Новые темы']); }
    public function test_category_titles_are_case_insensitive_unique(): void { $this->actingAs($this->admin,'admin')->post('/admin/categories',['title'=>'ОБРАЗОВАНИЕ'])->assertRedirect(); $this->assertDatabaseCount('categories',1); }
    public function test_category_with_poll_cannot_be_deleted(): void { $this->poll(); $this->actingAs($this->admin,'admin')->delete('/admin/categories/'.$this->category->id)->assertRedirect()->assertSessionHas('error'); $this->assertDatabaseHas('categories',['id'=>$this->category->id]); }
    public function test_analyst_can_view_read_only_admin_sections(): void
    {
        $analyst = Admin::create(['login'=>'analyst','name'=>'Аналитик','role'=>'analyst','password'=>'password']);
        $poll = $this->poll();
        $response = PollResponse::create(['poll_id'=>$poll->id,'short_link_id'=>$this->link($poll)->id,'browser_hash'=>str_repeat('d',64),'issued_at'=>now()->subMinute(),'completed_at'=>now(),'duration_seconds'=>60]);
        $this->actingAs($analyst,'admin');
        $this->get('/admin/categories')->assertOk()->assertSee('Образование');
        $this->get('/admin/polls')->assertOk()->assertSee('Тестовый опрос');
        $this->get("/admin/polls/{$poll->id}")->assertOk()->assertSee('Выберите вариант');
        $this->get('/admin/responses')->assertOk()->assertSee('Тестовый опрос');
        $this->get("/admin/responses/{$response->id}")->assertOk();
        $this->get("/admin/reports?poll_id={$poll->id}")->assertOk();
    }
    public function test_analyst_cannot_change_data_or_open_admin_settings(): void
    {
        $analyst = Admin::create(['login'=>'analyst','name'=>'Аналитик','role'=>'analyst','password'=>'password']);
        $poll = $this->poll();
        $this->actingAs($analyst,'admin');
        $this->get('/admin/categories/create')->assertForbidden();
        $this->get('/admin/polls/create')->assertForbidden();
        $this->get('/admin/api-tokens')->assertForbidden();
        $this->get('/admin/audit')->assertForbidden();
        $this->post("/admin/polls/{$poll->id}/publish")->assertForbidden();
    }
    public function test_poll_list_requires_authentication_and_works_for_admin(): void { $this->get('/admin/polls')->assertRedirect('/admin/login'); $this->actingAs($this->admin,'admin')->get('/admin/polls')->assertOk(); }
    public function test_admin_can_open_poll_creation_form(): void { $this->actingAs($this->admin,'admin')->get('/admin/polls/create')->assertOk()->assertSee('Новый опрос'); }
    public function test_admin_can_save_a_poll_with_questions_and_options(): void
    {
        $payload=['title'=>'Новый опрос','category_id'=>$this->category->id,'questions'=>[['position'=>1,'type'=>'single','text'=>'Выберите ответ','required'=>1,'options'=>[['position'=>1,'text'=>'Да'],['position'=>2,'text'=>'Нет']]]]];
        $this->actingAs($this->admin,'admin')->post('/admin/polls',$payload)->assertRedirect();
        $this->assertDatabaseHas('polls',['title'=>'Новый опрос','status'=>'draft']); $this->assertDatabaseHas('poll_questions',['text'=>'Выберите ответ']); $this->assertDatabaseCount('poll_options',2);
    }
    public function test_admin_can_create_a_short_link(): void
    {
        $poll = $this->poll();
        $this->actingAs($this->admin, 'admin')->post("/admin/polls/{$poll->id}/links", ['name' => 'Рассылка'])->assertRedirect();
        $this->assertDatabaseHas('short_links', ['poll_id' => $poll->id, 'name' => 'Рассылка']);
        $link = $poll->links()->firstOrFail();
        $this->get('/'.$link->code)->assertOk()->assertSee('Выберите вариант');
    }
    public function test_admin_can_create_a_link_for_a_draft_and_use_it_after_publishing(): void
    {
        $poll = $this->poll('draft');
        $this->actingAs($this->admin, 'admin')->get("/admin/polls/{$poll->id}/links/create")->assertOk();
        $this->post("/admin/polls/{$poll->id}/links", ['name' => 'Ссылка заранее'])->assertRedirect();
        $link = $poll->links()->firstOrFail();
        $this->get('/'.$link->code)->assertNotFound();
        app(\App\Services\PollManagementService::class)->publish($poll);
        $this->get('/'.$link->code)->assertOk()->assertSee('Выберите вариант');
    }
    public function test_reseeding_creates_public_links_for_published_polls(): void
    {
        $this->seed(\Database\Seeders\PollSystemSeeder::class);
        $poll = Poll::where('status', PollStatus::Published)->firstOrFail();
        $link = $poll->links()->where('is_active', true)->firstOrFail();
        $this->get('/'.$link->code)->assertOk();
    }
    public function test_public_poll_page_shows_question(): void { $poll=$this->poll(); $link=$this->link($poll); $this->get('/'.$link->code)->assertOk()->assertSee('Выберите вариант'); }
    public function test_public_poll_accepts_a_valid_answer_and_stores_snapshots(): void
    {
        $poll=$this->poll(); $link=$this->link($poll); $this->withCookie('poll_browser','browser-test')->post('/'.$link->code,['answers'=>[$poll->questions[0]->id=>['option'=>$poll->questions[0]->options[0]->id]],'_issued_at'=>now()->subSeconds(30)->timestamp])->assertRedirect();
        $this->assertDatabaseHas('poll_responses',['poll_id'=>$poll->id,'short_link_id'=>$link->id]); $this->assertDatabaseHas('poll_response_answers',['question_text_snapshot'=>'Выберите вариант']); $this->assertDatabaseHas('poll_response_answer_options',['option_text_snapshot'=>'Да']);
    }
    public function test_required_poll_answer_is_validated(): void { $poll=$this->poll(); $link=$this->link($poll); $this->withCookie('poll_browser','visitor')->from('/'.$link->code)->post('/'.$link->code,['answers'=>[]])->assertSessionHasErrors(); $this->assertDatabaseCount('poll_responses',0); }
    public function test_closed_poll_link_is_not_publicly_available(): void { $poll=$this->poll('closed'); $this->get('/'.$this->link($poll)->code)->assertNotFound(); }
    public function test_response_list_displays_completed_responses(): void { $poll=$this->poll(); $link=$this->link($poll); PollResponse::create(['poll_id'=>$poll->id,'short_link_id'=>$link->id,'browser_hash'=>str_repeat('a',64),'issued_at'=>now()->subMinute(),'completed_at'=>now(),'duration_seconds'=>60]); $this->actingAs($this->admin,'admin')->get('/admin/responses')->assertOk()->assertSee($poll->title); }
    public function test_admin_can_exclude_response_from_statistics(): void { $poll=$this->poll(); $link=$this->link($poll); $response=PollResponse::create(['poll_id'=>$poll->id,'short_link_id'=>$link->id,'browser_hash'=>str_repeat('b',64),'issued_at'=>now()->subMinute(),'completed_at'=>now(),'duration_seconds'=>60]); $this->actingAs($this->admin,'admin')->post("/admin/responses/{$response->id}/exclude",['excluded'=>1])->assertRedirect(); $this->assertDatabaseHas('poll_responses',['id'=>$response->id,'is_excluded'=>1]); }
    public function test_api_stats_requires_a_bearer_token(): void { $this->getJson('/api/v1/polls/1/stats')->assertUnauthorized(); }
    public function test_api_stats_returns_404_for_missing_poll(): void { $token=ApiToken::create(['admin_id'=>$this->admin->id,'name'=>'test','token_hash'=>hash('sha256','secret-token')]); $this->withHeader('Authorization','Bearer secret-token')->getJson('/api/v1/polls/999/stats')->assertNotFound(); }
    public function test_api_stats_returns_poll_aggregates(): void { $poll=$this->poll(); ApiToken::create(['admin_id'=>$this->admin->id,'name'=>'test','token_hash'=>hash('sha256','secret-token')]); $this->withHeader('Authorization','Bearer secret-token')->getJson("/api/v1/polls/{$poll->id}/stats")->assertOk()->assertJsonPath('poll.title','Тестовый опрос')->assertJsonPath('responses',0); }
    public function test_revoked_api_token_is_rejected(): void { ApiToken::create(['admin_id'=>$this->admin->id,'name'=>'revoked','token_hash'=>hash('sha256','secret-token'),'revoked_at'=>now()]); $this->withHeader('Authorization','Bearer secret-token')->getJson('/api/v1/polls/1/stats')->assertUnauthorized(); }
    public function test_deleted_poll_is_hidden_from_public_pages(): void { $poll=$this->poll(); $link=$this->link($poll); $poll->delete(); $this->get('/'.$link->code)->assertNotFound(); }
    public function test_admin_can_access_audit_page(): void { $this->actingAs($this->admin,'admin')->get('/admin/audit')->assertOk()->assertSee('Журнал действий'); }
    public function test_analyst_can_view_reports(): void { $analyst=Admin::create(['login'=>'analyst','name'=>'Аналитик','role'=>'analyst','password'=>'password']); $this->actingAs($analyst,'admin')->get('/admin/reports')->assertOk(); }
    public function test_link_limit_prevents_opening_after_quota_is_reached(): void { $poll=$this->poll(); $link=$this->link($poll,1); PollResponse::create(['poll_id'=>$poll->id,'short_link_id'=>$link->id,'browser_hash'=>str_repeat('c',64),'issued_at'=>now()->subMinute(),'completed_at'=>now(),'duration_seconds'=>60]); $this->get('/'.$link->code)->assertNotFound(); }
}
