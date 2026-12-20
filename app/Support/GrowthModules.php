<?php
namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Gate for the v5 growth modules (courses / restaurant / calendar booking /
 * consultation / analytics / AI assistant).
 *
 * These keys are not in config/modules.php yet (coordinator adds them there);
 * until then this helper falls back to the same setting key the module
 * registry uses ("module_{key}_enabled") with the defaults below, so the
 * Growth settings page can toggle them today and the config entries, once
 * added, take over transparently via Modules::enabled().
 */
class GrowthModules
{
    /** key => [label, default-enabled] */
    public const MODULES = [
        'courses' => ['دوره‌های آموزشی', false],
        'restaurant' => ['منوی رستوران و سفارش سر میز', false],
        'calendar_booking' => ['تقویم رزرو (ارائه‌دهنده/خدمت/بازه)', false],
        'consultation' => ['درخواست مشاوره و نمونه‌کار پیشرفته', false],
        'analytics' => ['آنالیتیکس داخلی حریم‌خصوصی‌محور', true],
        'ai_assistant' => ['دستیار محتوای هوش مصنوعی (اختیاری)', false],
    ];

    public static function enabled(string $key): bool
    {
        if (array_key_exists($key, Modules::all())) {
            return Modules::enabled($key);
        }
        if (!array_key_exists($key, self::MODULES)) return false;
        try {
            if (!Schema::hasTable('settings')) return self::MODULES[$key][1];
            $value = Setting::get("module_{$key}_enabled");
            return $value === null
                ? self::MODULES[$key][1]
                : filter_var($value, FILTER_VALIDATE_BOOLEAN);
        } catch (Throwable) {
            return self::MODULES[$key][1];
        }
    }

    public static function setEnabled(string $key, bool $enabled): void
    {
        Setting::set("module_{$key}_enabled", $enabled ? '1' : '0', 'modules');
    }

    public static function label(string $key): string
    {
        return self::MODULES[$key][0] ?? (Modules::all()[$key]['name'] ?? $key);
    }
}
