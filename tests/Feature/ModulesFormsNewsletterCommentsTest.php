<?php
namespace Tests\Feature;
use App\Models\Article;
use App\Models\Comment;
use App\Models\CustomForm;
use App\Models\FormSubmission;
use App\Models\NewsletterSubscriber;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class ModulesFormsNewsletterCommentsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(SettingsSeeder::class); }
    public function test_disabled_module_gates_routes(): void
    {
        $this->get('/cart')->assertOk();
        Setting::set('module_shop_enabled', '0', 'modules');
        $this->get('/cart')->assertNotFound();
        Setting::set('module_shop_enabled', '1', 'modules');
        $this->get('/cart')->assertOk();
    }
    public function test_custom_form_submission_and_validation(): void
    {
        $form = CustomForm::create([
            'title'=>'درخواست مشاوره','slug'=>'consult','is_active'=>true,
            'fields'=>[
                ['name'=>'full_name','label'=>'نام کامل','type'=>'text','required'=>true],
                ['name'=>'topic','label'=>'موضوع','type'=>'select','required'=>true,'options'=>'فروش,پشتیبانی'],
            ],
        ]);
        $this->get('/forms/consult')->assertOk()->assertSee('درخواست مشاوره');
        $this->post('/forms/consult', ['full_name'=>'سارا','topic'=>'فروش'])
            ->assertSessionHas('success');
        $this->assertSame(1, FormSubmission::count());
        $this->post('/forms/consult', ['full_name'=>'سارا','topic'=>'نامعتبر'])
            ->assertSessionHasErrors('topic');
        $this->post('/forms/consult', ['full_name'=>'ربات','topic'=>'فروش','website'=>'spam'])
            ->assertSessionHas('success');
        $this->assertSame(1, FormSubmission::count());
    }
    public function test_newsletter_confirm_and_unsubscribe(): void
    {
        $this->post('/newsletter/subscribe', ['email'=>'news@example.com'])
            ->assertSessionHas('success');
        $subscriber = NewsletterSubscriber::firstOrFail();
        $this->assertNull($subscriber->confirmed_at);
        $this->get('/newsletter/confirm/'.$subscriber->token)->assertRedirect('/');
        $this->assertNotNull($subscriber->fresh()->confirmed_at);
        $this->get('/newsletter/unsubscribe/'.$subscriber->token)->assertRedirect('/');
        $this->assertNotNull($subscriber->fresh()->unsubscribed_at);
    }
    public function test_comments_wait_for_moderation_then_show(): void
    {
        Setting::set('comments_require_approval','1');
        $article = Article::create(['title'=>'مقاله نظر','body'=>'متن','is_published'=>true]);
        $this->post('/comments/article/'.$article->slug, [
            'name'=>'خواننده','body'=>'نظر خوبی بود، ممنون.',
        ])->assertSessionHas('success');
        $comment = Comment::firstOrFail();
        $this->assertSame('pending', $comment->status);
        $this->get('/articles/'.$article->slug)->assertOk()->assertDontSee('نظر خوبی بود');
        $comment->update(['status'=>'approved']);
        $this->get('/articles/'.$article->slug)->assertOk()->assertSee('نظر خوبی بود');
    }
    public function test_staff_roles_and_policies(): void
    {
        $editor = User::create(['name'=>'ویراستار','email'=>'editor@example.com',
            'password'=>Hash::make('secret-password'),'role'=>'editor']);
        $shopManager = User::create(['name'=>'فروش','email'=>'shop@example.com',
            'password'=>Hash::make('secret-password'),'role'=>'shop_manager']);
        $author = User::create(['name'=>'نویسنده','email'=>'author@example.com',
            'password'=>Hash::make('secret-password'),'role'=>'author']);
        $this->assertTrue($editor->canAccessPanel(new \Filament\Panel()));
        $this->assertTrue($editor->can('create', Article::class));
        $this->assertFalse($editor->can('viewAny', \App\Models\Order::class));
        $this->assertTrue($shopManager->can('viewAny', \App\Models\Order::class));
        $this->assertFalse($shopManager->can('viewAny', User::class));
        $this->assertTrue($author->can('create', Article::class));
        $this->assertFalse($author->can('delete', $editor));
    }
}
