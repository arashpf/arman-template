<?php
namespace Tests\Feature;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingMethod;
use Database\Seeders\CmsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class ThemeBlocksShopTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(CmsSeeder::class);
    }
    public function test_active_theme_changes_home_and_layout(): void
    {
        Product::create(['title'=>'کالای فروشگاهی','price'=>100000,'is_published'=>true]);
        Setting::set('active_theme', 'shop', 'theme');
        $this->get('/')->assertOk()->assertSee('data-theme="shop"', false)
            ->assertSee('محصولات فروشگاه')->assertSee('کالای فروشگاهی');
        Setting::set('active_theme', 'minimal', 'theme');
        $this->get('/')->assertOk()->assertSee('data-theme="minimal"', false);
    }
    public function test_page_builder_blocks_render_safely(): void
    {
        Page::create([
            'title'=>'لندینگ','slug'=>'landing','is_published'=>true,
            'blocks'=>[
                ['type'=>'hero','data'=>['title'=>'عنوان هیرو','subtitle'=>'زیرعنوان']],
                ['type'=>'faq','data'=>['items'=>[['question'=>'سؤال؟','answer'=>'پاسخ']]]],
                ['type'=>'text','data'=>['body'=>'<p onclick="x()">متن</p><script>alert(1)</script>']],
            ],
        ]);
        $this->get('/page/landing')->assertOk()
            ->assertSee('عنوان هیرو')->assertSee('سؤال؟')->assertSee('متن')
            ->assertDontSee('alert(1)', false)->assertDontSee('onclick', false);
    }
    public function test_home_page_blocks_replace_default_home(): void
    {
        Page::create([
            'title'=>'خانه','slug'=>'home-blocks','is_published'=>true,'is_home'=>true,
            'blocks'=>[['type'=>'cta','data'=>['title'=>'دعوت ویژه','button_text'=>'شروع','button_url'=>'/contact']]],
        ]);
        $this->get('/')->assertOk()->assertSee('دعوت ویژه');
    }
    public function test_cart_coupon_checkout_and_zibal_callback(): void
    {
        ShippingMethod::create(['title'=>'پستی','cost'=>50000,'is_active'=>true]);
        Coupon::create(['code'=>'OFF10','type'=>'percent','value'=>10,'is_active'=>true]);
        $product = Product::create([
            'title'=>'محصول خریدنی','price'=>200000,'is_published'=>true,
            'manage_stock'=>true,'stock'=>5,
        ]);
        Setting::set('zibal_merchant', 'test-merchant', 'payment');
        Http::fake([
            'gateway.zibal.ir/v1/request' => Http::response(['result'=>100,'trackId'=>12345]),
            'gateway.zibal.ir/v1/verify' => Http::response([
                'result'=>100,'amount'=>(200000 - 20000 + 50000) * 10,'refNumber'=>98765,
            ]),
        ]);
        $this->post('/cart/add/'.$product->slug, ['quantity'=>1])->assertRedirect('/cart');
        $this->post('/cart/coupon', ['code'=>'OFF10'])->assertSessionHas('success');
        $this->get('/cart')->assertOk()->assertSee('محصول خریدنی');
        $response = $this->post('/checkout', [
            'customer_name'=>'علی رضایی','customer_phone'=>'09120000000',
            'customer_email'=>'ali@example.com','address'=>'تهران، خیابان نمونه',
        ]);
        $response->assertRedirect('https://gateway.zibal.ir/start/12345');
        $order = Order::firstOrFail();
        $this->assertSame(230000, $order->total);
        $this->assertSame('pending', $order->status);
        $this->get('/payment/callback?trackId=12345&success=1')
            ->assertRedirect('/checkout/done/'.$order->number);
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, Coupon::first()->used_count);
        // Callback replay must not decrement stock or coupon again.
        $this->get('/payment/callback?trackId=12345&success=1');
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame(1, Coupon::first()->used_count);
        $this->assertSame('paid', Payment::first()->status);
    }
    public function test_checkout_without_merchant_creates_pending_order(): void
    {
        // No seeded shipping method anymore (fix-14): the shop defines one.
        ShippingMethod::create(['title'=>'پستی','cost'=>0,'is_active'=>true]);
        $product = Product::create(['title'=>'کالا','price'=>50000,'is_published'=>true]);
        $this->post('/cart/add/'.$product->slug);
        $this->post('/checkout', [
            'customer_name'=>'مریم','customer_phone'=>'09120000000','address'=>'اصفهان',
        ])->assertRedirect();
        $this->assertSame('pending', Order::firstOrFail()->status);
    }
    public function test_customer_account_and_orders_are_separate_from_admin(): void
    {
        $this->post('/account/register', [
            'name'=>'مشتری تست','email'=>'customer@example.com',
            'password'=>'secret-password','password_confirmation'=>'secret-password',
        ])->assertRedirect('/account/orders');
        $user = \App\Models\User::where('email', 'customer@example.com')->firstOrFail();
        $this->assertSame('customer', $user->role());
        $this->assertFalse($user->canAccessPanel(new \Filament\Panel()));
        $order = Order::create([
            'user_id'=>$user->id,'number'=>'ARM-TEST-1','status'=>'paid',
            'customer_name'=>'مشتری تست','total'=>1000,'paid_at'=>now(),
        ]);
        $this->get('/account/orders')->assertOk()->assertSee('ARM-TEST-1');
        $this->get('/account/orders/ARM-TEST-1')->assertOk()->assertSee('پرداخت‌شده');
    }
}
