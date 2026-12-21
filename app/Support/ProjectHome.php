<?php
namespace App\Support;
use App\Models\Setting;
use App\Models\Site;
use Illuminate\Support\Facades\Schema;
use Throwable;
/** v10: data for the Photoshop-like project home of the admin panel. */
class ProjectHome
{
    public const STEPS = [
        ['key'=>'info','title'=>'اطلاعات مهم','desc'=>'نام سایت، مشتری، صنف و دامنه'],
        ['key'=>'theme','title'=>'انتخاب قالب','desc'=>'از کارت‌های پیش‌نمایش قالب را انتخاب کنید'],
        ['key'=>'features','title'=>'فیچرها','desc'=>'صفحه‌ها، منو، محصولات، فرم تماس و سبد خرید'],
        ['key'=>'customize','title'=>'شخصی‌سازی','desc'=>'رنگ، فونت، هدر، فوتر و صفحه اصلی'],
        ['key'=>'delivery','title'=>'بررسی و تحویل','desc'=>'چک‌لیست تحویل و انتشار برای مشتری'],
    ];
    /** @return array<int,array<string,mixed>> */
    public static function projects(): array
    {
        try {
            if (Schema::hasTable('sites')) {
                $sites = Site::query()->orderByDesc('is_primary')->orderBy('id')->get();
                if ($sites->isNotEmpty()) return $sites->map(fn (Site $s) => self::card($s))->all();
            }
        } catch (Throwable) {}
        return [self::currentCard()];
    }
    private static function card(Site $site): array
    {
        $settings = is_array($site->settings) ? $site->settings : [];
        $theme = (string) ($settings['active_theme'] ?? Setting::get('active_theme', 'corporate'));
        $meta = config('themes.'.$theme, []);
        return [
            'id' => $site->id,
            'name' => $site->name ?: 'سایت بدون نام',
            'domain' => $site->domain,
            'profile' => self::profileLabel($settings['site_profile'] ?? Setting::get('site_profile')),
            'theme' => $meta['name'] ?? $theme,
            'primary' => self::color($settings['primary_color'] ?? $meta['primary'] ?? '#2563eb'),
            'secondary' => self::color($settings['secondary_color'] ?? $meta['secondary'] ?? '#06b6d4'),
            'status' => $site->is_active ? ($site->is_primary ? 'سایت اصلی' : 'فعال') : 'غیرفعال',
            'updated' => optional($site->updated_at)->format('Y/m/d'),
        ];
    }
    private static function currentCard(): array
    {
        $theme = (string) Setting::get('active_theme', 'corporate');
        $meta = config('themes.'.$theme, []);
        return [
            'id' => null,
            'name' => (string) Setting::get('site_name', 'پروژه فعلی'),
            'domain' => null,
            'profile' => self::profileLabel(Setting::get('site_profile')),
            'theme' => $meta['name'] ?? $theme,
            'primary' => self::color(Setting::get('primary_color') ?: ($meta['primary'] ?? '#2563eb')),
            'secondary' => self::color(Setting::get('secondary_color') ?: ($meta['secondary'] ?? '#06b6d4')),
            'status' => 'پروژه فعلی',
            'updated' => null,
        ];
    }
    public static function profileLabel(mixed $profile): string
    {
        return config('profiles.'.(string) $profile.'.name')
            ?? ['industrial'=>'صنعتی','corporate'=>'شرکتی','shop'=>'فروشگاهی','catalog'=>'کاتالوگ و استعلام','medical'=>'پزشکی','restaurant'=>'رستوران','education'=>'آموزشی','blog'=>'وبلاگ','landing'=>'لندینگ'][(string) $profile]
            ?? 'شرکتی';
    }
    private static function color(mixed $value): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : '#2563eb';
    }
}
