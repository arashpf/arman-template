<?php

namespace App\Filament\Widgets\Concerns;

/**
 * ترجیح نمایش ویجت‌های داشبورد به‌ازای کاربر (v7) بدون جدول جدید:
 * فهرست ویجت‌های مخفی در کوکی مرورگر کاربر نگه داشته می‌شود و ویجت
 * «دستور سریع و تنظیم داشبورد» آن را ویرایش می‌کند. اگر بعداً ستون
 * preferences به کاربر اضافه شد، فقط همین تریت عوض می‌شود.
 */
trait HidesByPreference
{
    public static function hiddenByPreference(): bool
    {
        try {
            $raw = request()->cookie('arman_hidden_widgets', '[]');
            $hidden = is_array($raw) ? $raw : json_decode((string) $raw, true);
            return is_array($hidden) && in_array(class_basename(static::class), $hidden, true);
        } catch (\Throwable) {
            return false;
        }
    }
}
