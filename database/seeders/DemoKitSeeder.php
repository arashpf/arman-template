<?php
namespace Database\Seeders;
use App\Models\Article;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Seeder;
/**
 * Starter kits. Idempotent: existing rows are kept unless $force is set,
 * so running it on a live site never silently overwrites real content.
 */
class DemoKitSeeder extends Seeder
{
    public string $kit = 'corporate';
    public bool $force = false;
    public function run(): void
    {
        match ($this->kit) {
            'shop' => $this->shop(),
            default => $this->corporate(),
        };
    }
    private function put(string $model, array $match, array $values): void
    {
        if ($this->force) $model::updateOrCreate($match, $values);
        else $model::firstOrCreate($match, $values);
    }
    private function menu(array $items): void
    {
        foreach (['header'=>'منوی اصلی','footer'=>'منوی فوتر'] as $location => $name) {
            $menu = Menu::firstOrCreate(['location'=>$location], ['name'=>$name,'is_active'=>true]);
            if ($menu->items()->doesntExist()) {
                foreach ($items as $i => $item) {
                    $menu->items()->create([...$item,'sort_order'=>$i,'is_active'=>true]);
                }
            }
        }
    }
    private function corporate(): void
    {
        Setting::set('active_theme', 'corporate', 'theme');
        $services = Category::firstOrCreate(['slug'=>'services'], ['name'=>'خدمات','type'=>'both','is_active'=>true]);
        $this->put(Page::class, ['slug'=>'about'], [
            'title'=>'درباره ما','is_published'=>true,'sort_order'=>1,
            'excerpt'=>'با مجموعه ما بیشتر آشنا شوید.',
            'body'=>'<p>ما به کسب‌وکارها کمک می‌کنیم حضور حرفه‌ای در وب داشته باشند.</p>',
            'blocks'=>[
                ['type'=>'hero','data'=>['title'=>'درباره مجموعه ما','subtitle'=>'تیم ما در کنار شماست','button_text'=>'تماس با ما','button_url'=>'/contact']],
                ['type'=>'stats','data'=>['items'=>[
                    ['value'=>'+۱۲۰','label'=>'پروژه انجام‌شده'],['value'=>'۹۸٪','label'=>'رضایت مشتری'],
                    ['value'=>'+۱۰','label'=>'سال تجربه'],
                ]]],
                ['type'=>'faq','data'=>['items'=>[
                    ['question'=>'چطور شروع کنیم؟','answer'=>'از صفحه تماس پیام بفرستید تا مشاوره رایگان بگیرید.'],
                    ['question'=>'پشتیبانی دارید؟','answer'=>'بله، پشتیبانی پس از تحویل ارائه می‌شود.'],
                ]]],
            ],
        ]);
        $this->put(Page::class, ['slug'=>'services'], [
            'title'=>'خدمات','is_published'=>true,'sort_order'=>2,
            'body'=>'<p>خدمات اصلی ما:</p>',
            'blocks'=>[
                ['type'=>'features','data'=>['title'=>'خدمات ما','items'=>[
                    ['title'=>'طراحی سایت','text'=>'سایت شرکتی سریع و راست‌چین'],
                    ['title'=>'سئو','text'=>'بهینه‌سازی برای موتورهای جستجو'],
                    ['title'=>'پشتیبانی','text'=>'نگهداری و به‌روزرسانی مداوم'],
                ]]],
                ['type'=>'cta','data'=>['title'=>'پروژه‌ای در ذهن دارید؟','button_text'=>'درخواست مشاوره','button_url'=>'/contact']],
            ],
        ]);
        $this->put(Article::class, ['slug'=>'welcome'], [
            'title'=>'به سایت ما خوش آمدید','body'=>'<p>این یک مقاله نمونه است؛ از پنل مدیریت ویرایشش کنید.</p>',
            'is_published'=>true,'published_at'=>now(),'category_id'=>$services->id,
        ]);
        $this->menu([
            ['title'=>'خانه','url'=>'/'],['title'=>'خدمات','url'=>'/page/services'],
            ['title'=>'مقالات','url'=>'/articles'],['title'=>'درباره ما','url'=>'/page/about'],
            ['title'=>'تماس با ما','url'=>'/contact'],
        ]);
    }
    private function shop(): void
    {
        Setting::set('active_theme', 'shop', 'theme');
        Setting::set('shop_enabled', '1', 'shop');
        $cat = Category::firstOrCreate(['slug'=>'demo-products'], ['name'=>'محصولات نمونه','type'=>'product','is_active'=>true]);
        $products = [
            ['title'=>'محصول نمونه یک','price'=>450000,'sale_price'=>390000,'stock'=>20],
            ['title'=>'محصول نمونه دو','price'=>890000,'sale_price'=>null,'stock'=>12],
            ['title'=>'محصول نمونه سه','price'=>1250000,'sale_price'=>null,'stock'=>5],
        ];
        foreach ($products as $i => $p) {
            $this->put(Product::class, ['slug'=>'demo-product-'.($i+1)], [
                ...$p,'description'=>'<p>توضیحات محصول نمونه؛ از پنل مدیریت ویرایش کنید.</p>',
                'excerpt'=>'محصول نمونه برای شروع فروشگاه','is_published'=>true,
                'manage_stock'=>true,'category_id'=>$cat->id,'sort_order'=>$i,
                'sku'=>'DEMO-'.($i+1),
            ]);
        }
        $this->put(Page::class, ['slug'=>'about'], [
            'title'=>'درباره فروشگاه','is_published'=>true,
            'body'=>'<p>فروشگاه ما با هدف ارائه محصول باکیفیت و ارسال سریع راه‌اندازی شده است.</p>',
            'blocks'=>[
                ['type'=>'pricing','data'=>['title'=>'روش‌های ارسال','items'=>[
                    ['title'=>'ارسال عادی','price'=>'رایگان','features'=>'۳ تا ۵ روز کاری'],
                    ['title'=>'ارسال سریع','price'=>'تماس بگیرید','features'=>'۱ تا ۲ روز کاری'],
                ]]],
            ],
        ]);
        $this->menu([
            ['title'=>'خانه','url'=>'/'],['title'=>'محصولات','url'=>'/products'],
            ['title'=>'سبد خرید','url'=>'/cart'],['title'=>'درباره ما','url'=>'/page/about'],
            ['title'=>'تماس با ما','url'=>'/contact'],
        ]);
    }
}
