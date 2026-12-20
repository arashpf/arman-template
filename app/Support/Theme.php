<?php
namespace App\Support;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Throwable;
class Theme
{
    public static function active(): string
    {
        try {
            $theme = Schema::hasTable('settings') ? Setting::get('active_theme', 'corporate') : 'corporate';
        } catch (Throwable) { $theme = 'corporate'; }
        return in_array($theme, ['corporate', 'shop', 'minimal', 'industrial', 'medical', 'modern-shop'], true) ? $theme : 'corporate';
    }
    /** Resolve a front view through the active theme, falling back to default. */
    public static function view(string $name): string
    {
        $themed = 'themes.'.self::active().'.'.$name;
        return View::exists($themed) ? $themed : 'front.'.$name;
    }
    public static function layout(): string
    {
        // Built-in themes share the customizer-aware layout and differ by
        // palette, home view and data-theme; custom themes may override it.
        if (in_array(self::active(), ['corporate','shop','minimal','industrial','medical','modern-shop'], true)) return 'front.layouts.app';
        $themed = 'themes.'.self::active().'.layouts.app';
        return View::exists($themed) ? $themed : 'front.layouts.app';
    }
}
