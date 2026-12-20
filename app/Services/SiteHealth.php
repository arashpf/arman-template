<?php
namespace App\Services;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Commerce;
use App\Support\Modules;
use Illuminate\Support\Facades\Schema;
use Throwable;
class SiteHealth
{
    public static function checklist(): array
    {
        $get = fn (string $key) => Schema::hasTable('settings') ? Setting::get($key) : null;
        $hasPages = Schema::hasTable('pages') && Page::published()->exists();
        $hasMenu = Schema::hasTable('menus') && Menu::where('is_active', true)->whereHas('items')->exists();
        $hasProducts = Schema::hasTable('products') && Product::published()->exists();
        $commerceReady = Commerce::mode() === 'direct'
            ? filled($get('zibal_merchant'))
            : (Commerce::mode() !== 'quote' || Modules::enabled('quotes'));
        return [
            ['key'=>'profile','label'=>'انتخاب پروفایل نوع سایت','done'=>filled($get('site_profile')),'hint'=>'از صفحه «پروفایل سایت» یک پروفایل اعمال کنید.'],
            ['key'=>'brand','label'=>'هویت برند (نام، لوگو، رنگ)','done'=>filled($get('site_name')) && filled($get('site_logo')),'hint'=>'در شخصی‌ساز، بخش برند را کامل کنید.'],
            ['key'=>'menu','label'=>'منوی اصلی','done'=>$hasMenu,'hint'=>'منوی هدر را از پنل بسازید.'],
            ['key'=>'pages','label'=>'برگه‌های اصلی منتشرشده','done'=>$hasPages,'hint'=>'درباره ما و خدمات را منتشر کنید.'],
            ['key'=>'products','label'=>'محصول / خدمت نمونه واقعی','done'=>$hasProducts,'hint'=>'حداقل یک محصول یا خدمت واقعی ثبت کنید.'],
            ['key'=>'seo','label'=>'عنوان و توضیح سئو','done'=>filled($get('meta_title')) && filled($get('meta_description')),'hint'=>'در تنظیمات، بخش سئو را پر کنید.'],
            ['key'=>'commerce','label'=>Commerce::mode() === 'direct' ? 'درگاه پرداخت' : 'حالت فروش / استعلام','done'=>$commerceReady,'hint'=>'حالت فروش و مرچنت یا استعلام را بررسی کنید.'],
            ['key'=>'contact','label'=>'اطلاعات تماس','done'=>filled($get('phone')) && filled($get('email')),'hint'=>'تلفن و ایمیل تماس را ثبت کنید.'],
            ['key'=>'backup','label'=>'بکاپ گرفته شده','done'=>self::lastBackup() !== null,'hint'=>'از وضعیت سیستم یک بکاپ بگیرید.'],
            ['key'=>'maintenance','label'=>'خاموش‌بودن حالت تعمیرات','done'=>!filter_var($get('maintenance_enabled'), FILTER_VALIDATE_BOOLEAN),'hint'=>'قبل از انتشار عمومی حالت تعمیرات را خاموش کنید.'],
        ];
    }
    public static function lastBackup(): ?array
    {
        try {
            $backups = BackupService::list();
            return $backups[0] ?? null;
        } catch (Throwable) { return null; }
    }
    public static function uploadSize(): int
    {
        $path = storage_path('app/public');
        if (!is_dir($path)) return 0;
        $size = 0;
        try {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) if ($file->isFile()) $size += $file->getSize();
        } catch (Throwable) {}
        return $size;
    }
    public static function recentErrors(int $lines = 5): array
    {
        $path = storage_path('logs/laravel.log');
        if (!is_file($path) || !is_readable($path)) return [];
        try {
            $content = file_get_contents($path, false, null, max(0, filesize($path) - 65536));
            $matches = [];
            foreach (preg_split('/\R/', (string) $content) as $line) {
                if (str_contains($line, '.ERROR:') || str_contains($line, '.CRITICAL:')) {
                    // Strip absolute paths before showing anything in the panel.
                    $matches[] = mb_substr(preg_replace('#(/[\w.\-]+)+#', '…', $line), 0, 300);
                }
            }
            return array_slice($matches, -$lines);
        } catch (Throwable) { return []; }
    }
}
