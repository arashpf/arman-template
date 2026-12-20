<?php
namespace Tests\Feature;
use App\Models\Article;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Product;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class CmsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(SettingsSeeder::class); $this->seed(CmsSeeder::class); }
    public function test_published_article_is_visible_and_draft_is_not(): void
    {
        Article::create(['title'=>'مقاله منتشرشده','body'=>'<p>متن</p>','is_published'=>true,'published_at'=>now()->subDay()]);
        Article::create(['title'=>'پیش‌نویس','body'=>'<p>متن</p>','is_published'=>false]);
        $this->get('/articles')->assertOk()->assertSee('مقاله منتشرشده')->assertDontSee('پیش‌نویس');
        $this->get('/articles/پیش‌نویس')->assertNotFound();
    }
    public function test_future_article_is_not_public(): void
    {
        $a = Article::create(['title'=>'آینده','body'=>'x','is_published'=>true,'published_at'=>now()->addDay()]);
        $this->get('/articles/'.$a->slug)->assertNotFound();
    }
    public function test_persian_slug_is_generated_and_stable(): void
    {
        $a = Article::create(['title'=>'سلام دنیا','body'=>'x','is_published'=>true]);
        $this->assertSame('سلام-دنیا', $a->slug);
        $a->update(['title'=>'عنوان تازه']);
        $this->assertSame('سلام-دنیا', $a->fresh()->slug);
        $b = Article::create(['title'=>'سلام دنیا','body'=>'x']);
        $this->assertSame('سلام-دنیا-2', $b->slug);
    }
    public function test_page_product_category_search_and_sitemap(): void
    {
        $cat = Category::create(['name'=>'دسته تست','type'=>'both','is_active'=>true]);
        Product::create(['title'=>'محصول تست','description'=>'<p>توضیح</p>','price'=>123000,'is_published'=>true,'category_id'=>$cat->id]);
        Page::create(['title'=>'برگه تست','body'=>'<p>محتوا</p>','is_published'=>true]);
        $this->get('/products?category='.$cat->slug)->assertOk()->assertSee('محصول تست')->assertSee('۱۲۳٬۰۰۰ تومان');
        $this->get('/page/برگه-تست')->assertOk()->assertSee('محتوا');
        $this->get('/search?q=محصول')->assertOk()->assertSee('محصول تست');
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type','application/xml; charset=UTF-8')->assertSee('/page/', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin');
    }
    public function test_contact_form_stores_message_and_honeypot_blocks_bots(): void
    {
        $this->post('/contact', ['name'=>'علی','email'=>'ali@example.com','message'=>'سلام، پیام تست است.'])->assertSessionHas('success');
        $this->assertDatabaseHas('contact_messages', ['name'=>'علی']);
        $this->post('/contact', ['name'=>'ربات','message'=>'اسپم اسپم','website'=>'https://spam.example'])->assertSessionHas('success');
        $this->assertSame(1, ContactMessage::count());
    }
    public function test_raw_html_is_sanitized_on_front(): void
    {
        $a = Article::create(['title'=>'امنیت','body'=>'<p onclick="alert(1)">متن</p><script>alert(2)</script><a href="javascript:alert(3)">لینک</a>','is_published'=>true]);
        $this->get('/articles/'.$a->slug)->assertOk()->assertSee('متن')->assertDontSee('alert(2)', false)->assertDontSee('javascript:alert', false)->assertDontSee('onclick', false);
    }
}
