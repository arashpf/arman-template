<?php
namespace App\Support;

use App\Models\Setting;
use App\Models\Site;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * v18: customer-editable site content.
 *
 * Design/layout/code stays builder-only; the words, images and contact
 * details a customer may change live in settings rows and are pulled into
 * the builder's custom code through safe placeholders:
 *
 *   {{site.name}} {{site.tagline}} {{site.phone}} {{site.email}}
 *   {{site.address}} {{site.whatsapp}} {{site.instagram}} {{site.telegram}}
 *   {{site.linkedin}} {{site.logo}} {{site.footer_text}} {{site.about_text}}
 *   {{hero.title}} {{hero.text}} {{hero.image}} {{hero.button_text}}
 *   {{hero.button_url}} {{stats.1}} {{stats.2}} {{stats.3}}
 *   {{services.title}} {{services.text}} {{services.1}} {{services.2}} {{services.3}}
 *   {{cta.title}} {{cta.text}} {{cta.button_text}} {{cta.button_url}}
 *
 * Values are always escaped on output and URL values are scheme-checked,
 * so a customer can never inject markup or script through these fields.
 * Existing contact keys (phone/email/address/...) are reused, so the
 * values the builder already entered keep working; hero/stats/services/cta
 * use new "editable_*" keys. Everything is stored per site
 * ("site:{id}:{key}") and therefore exports inside the customer zip.
 */
class EditableContent
{
    /**
     * placeholder => [storage key, Persian label, field type, group]
     * field type: text | textarea | url | image (relative media path)
     */
    public const FIELDS = [
        'site.name' => ['site_name', 'نام سایت/فروشگاه', 'text', 'اطلاعات سایت و تماس'],
        'site.tagline' => ['site_tagline', 'شعار سایت', 'text', 'اطلاعات سایت و تماس'],
        'site.phone' => ['phone', 'تلفن تماس', 'text', 'اطلاعات سایت و تماس'],
        'site.email' => ['email', 'ایمیل تماس', 'text', 'اطلاعات سایت و تماس'],
        'site.address' => ['address', 'آدرس', 'textarea', 'اطلاعات سایت و تماس'],
        'site.whatsapp' => ['whatsapp', 'شماره واتساپ (با کد کشور)', 'text', 'اطلاعات سایت و تماس'],
        'site.instagram' => ['instagram', 'لینک اینستاگرام', 'url', 'اطلاعات سایت و تماس'],
        'site.telegram' => ['telegram', 'لینک تلگرام', 'url', 'اطلاعات سایت و تماس'],
        'site.linkedin' => ['linkedin', 'لینک لینکدین', 'url', 'اطلاعات سایت و تماس'],
        'site.logo' => ['site_logo', 'لوگو (لینک عکس از بخش رسانه)', 'image', 'اطلاعات سایت و تماس'],
        'site.about_text' => ['about_text', 'متن درباره ما', 'textarea', 'اطلاعات سایت و تماس'],
        'site.footer_text' => ['footer_text', 'متن فوتر', 'textarea', 'اطلاعات سایت و تماس'],

        'hero.title' => ['editable_hero_title', 'عنوان اصلی صفحه اول', 'text', 'بخش اصلی صفحه اول (هیرو)'],
        'hero.text' => ['editable_hero_text', 'متن معرفی زیر عنوان', 'textarea', 'بخش اصلی صفحه اول (هیرو)'],
        'hero.image' => ['editable_hero_image', 'عکس هیرو (لینک عکس از بخش رسانه)', 'image', 'بخش اصلی صفحه اول (هیرو)'],
        'hero.button_text' => ['editable_hero_button_text', 'متن دکمه هیرو', 'text', 'بخش اصلی صفحه اول (هیرو)'],
        'hero.button_url' => ['editable_hero_button_url', 'لینک دکمه هیرو', 'url', 'بخش اصلی صفحه اول (هیرو)'],

        'stats.1' => ['editable_stat_1', 'آمار ۱ (مثلاً: +۲۵ سال تجربه)', 'text', 'آمار و خدمات'],
        'stats.2' => ['editable_stat_2', 'آمار ۲ (مثلاً: +۵۰۰ مشتری)', 'text', 'آمار و خدمات'],
        'stats.3' => ['editable_stat_3', 'آمار ۳ (مثلاً: صادرات به ۸ کشور)', 'text', 'آمار و خدمات'],
        'services.title' => ['editable_services_title', 'عنوان بخش خدمات', 'text', 'آمار و خدمات'],
        'services.text' => ['editable_services_text', 'متن بخش خدمات', 'textarea', 'آمار و خدمات'],
        'services.1' => ['editable_service_1', 'خدمت ۱', 'text', 'آمار و خدمات'],
        'services.2' => ['editable_service_2', 'خدمت ۲', 'text', 'آمار و خدمات'],
        'services.3' => ['editable_service_3', 'خدمت ۳', 'text', 'آمار و خدمات'],

        'cta.title' => ['editable_cta_title', 'عنوان دعوت به تماس', 'text', 'دعوت به تماس (انتهای صفحه)'],
        'cta.text' => ['editable_cta_text', 'متن دعوت به تماس', 'textarea', 'دعوت به تماس (انتهای صفحه)'],
        'cta.button_text' => ['editable_cta_button_text', 'متن دکمه تماس', 'text', 'دعوت به تماس (انتهای صفحه)'],
        'cta.button_url' => ['editable_cta_button_url', 'لینک دکمه تماس', 'url', 'دعوت به تماس (انتهای صفحه)'],
    ];

    /** Storage keys a customer may write — the save whitelist. */
    public static function storageKeys(): array
    {
        return array_values(array_unique(array_column(self::FIELDS, 0)));
    }

    private static function prefix(?Site $site): string
    {
        return $site && !$site->is_primary ? "site:{$site->id}:" : '';
    }

    /**
     * Read one storage key for a site: the site's own row wins, then the
     * global row (same convention as the delivery checklist, so it works
     * whether or not the multisite module/current site is resolved).
     */
    public static function value(string $storageKey, ?Site $site = null): string
    {
        $site ??= CurrentSite::get();
        try {
            if (!Schema::hasTable('settings')) return '';
            $prefix = self::prefix($site);
            if ($prefix !== '') {
                $row = Setting::where('key', $prefix.$storageKey)->first();
                if ($row) return (string) ($row->value ?? '');
            }
            return (string) (Setting::where('key', $storageKey)->value('value') ?? '');
        } catch (Throwable) {
            return '';
        }
    }

    /** All placeholder values for a site (raw, unescaped). */
    public static function values(?Site $site = null): array
    {
        $out = [];
        foreach (self::FIELDS as $placeholder => [$key]) {
            $out[$placeholder] = self::value($key, $site);
        }
        return $out;
    }

    /** Current values keyed by storage key, for the customer form. */
    public static function formValues(?Site $site = null): array
    {
        $out = [];
        foreach (self::storageKeys() as $key) {
            $out[$key] = self::value($key, $site);
        }
        return $out;
    }

    /**
     * Save customer-submitted values. Only whitelisted storage keys are
     * written, always under the customer's own site prefix — raw code,
     * theme and payment settings can never be reached through here.
     */
    public static function save(?Site $site, array $values): void
    {
        $prefix = self::prefix($site);
        foreach ($values as $key => $value) {
            if (!in_array($key, self::storageKeys(), true)) continue;
            if (!is_scalar($value) && $value !== null) continue;
            Setting::set($prefix.$key, trim((string) $value), 'editable');
        }
    }

    /** URL values: only safe schemes / relative paths survive. */
    public static function safeUrl(string $value): string
    {
        $value = trim($value);
        if ($value === '') return '';
        if (preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $value)) return $value;
        return '#';
    }

    /**
     * Replace {{placeholders}} in builder custom code with escaped values
     * of the current site. Unknown placeholders are left untouched, so
     * existing code without placeholders renders exactly as before.
     */
    public static function replacePlaceholders(string $html, ?Site $site = null): string
    {
        if (!str_contains($html, '{{')) return $html;
        $values = self::values($site);
        return preg_replace_callback(
            '/\{\{\s*([a-z]+\.[a-z0-9_]+)\s*\}\}/',
            function (array $m) use ($values): string {
                $name = $m[1];
                if (!array_key_exists($name, $values)) return $m[0];
                $value = $values[$name];
                $type = self::FIELDS[$name][2] ?? 'text';
                if ($type === 'url' || $type === 'image') $value = self::safeUrl($value);
                return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            },
            $html
        ) ?? $html;
    }
}
