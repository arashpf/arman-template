<?php
namespace App\Support;
/** v13: admin custom HTML/CSS/JS. PHP tags stripped, never executed. */
class CustomCode
{
    public const KEYS = [
        'general_custom_code','brand_custom_code','theme_custom_code','header_custom_code',
        'footer_custom_code','commerce_custom_code','global_custom_css','global_custom_js',
        'head_custom_code','body_end_custom_code',
    ];
    public static function render(mixed $code): string
    {
        $code = trim((string) $code);
        if ($code === '') return '';
        return str_ireplace(['<?php','<?=','<?','?>'], '', $code);
    }
    public static function isCodeKey(string $key): bool
    {
        $base = str_starts_with($key, 'site:') ? substr($key, strrpos($key, ':') + 1) : $key;
        return in_array($base, self::KEYS, true);
    }
}
