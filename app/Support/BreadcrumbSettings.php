<?php
namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;

/**
 * fix68: breadcrumb (مسیر صفحه) resolution per PAGE/record.
 * Priority: record override (set in that product/article/page edit form)
 * > per-site customizer setting (fix66/67) > built-in default.
 * A null/empty/invalid record value means «پیش‌فرض سایت».
 */
/* fix84: <aside> allowed and wrapper position:static so absolute-positioned section code anchors to the page, not the bottom-of-page wrapper (was unwrapped/clipped, nothing appeared). */
class BreadcrumbSettings
{
    public const POSITIONS = [
        'top-right' => 'بالای صفحه سمت راست',
        'top-left' => 'بالای صفحه سمت چپ',
        'top-center' => 'وسط بالای صفحه',
        'under-title' => 'زیر عنوان',
    ];

    /** Fonts actually available: Vazirmatn (loaded by layout/CDN),
     *  Tahoma and system stack (OS fonts, Persian-capable). */
    /** fix72: many Persian/Arabic fonts. Google families load on the
     *  front only when selected; tahoma/system are OS fonts. */
    public const FONTS = [
        'vazirmatn' => 'وزیرمتن',
        'noto-naskh-arabic' => 'نوتو نسخ عربی',
        'noto-kufi-arabic' => 'نوتو کوفی عربی',
        'amiri' => 'امیری',
        'scheherazade-new' => 'شهرزاد جدید',
        'lateef' => 'لطیف',
        'harmattan' => 'هرمتن',
        'el-messiri' => 'المصری',
        'cairo' => 'قاهره (Cairo)',
        'tajawal' => 'تجوال (Tajawal)',
        'almarai' => 'المراعی (Almarai)',
        'rubik' => 'روبیک (Rubik)',
        'tahoma' => 'تاهوما',
        'system' => 'فونت سیستم',
    ];
    public const FONT_STACKS = [
        'vazirmatn' => "'Vazirmatn', Tahoma, sans-serif",
        'noto-naskh-arabic' => "'Noto Naskh Arabic', Tahoma, serif",
        'noto-kufi-arabic' => "'Noto Kufi Arabic', Tahoma, sans-serif",
        'amiri' => "'Amiri', Tahoma, serif",
        'scheherazade-new' => "'Scheherazade New', Tahoma, serif",
        'lateef' => "'Lateef', Tahoma, serif",
        'harmattan' => "'Harmattan', Tahoma, sans-serif",
        'el-messiri' => "'El Messiri', Tahoma, sans-serif",
        'cairo' => "'Cairo', Tahoma, sans-serif",
        'tajawal' => "'Tajawal', Tahoma, sans-serif",
        'almarai' => "'Almarai', Tahoma, sans-serif",
        'rubik' => "'Rubik', Tahoma, sans-serif",
        'tahoma' => "Tahoma, 'Segoe UI', sans-serif",
        'system' => "system-ui, 'Segoe UI', Tahoma, sans-serif",
    ];
    /** Google Fonts css2 family names (fix72). */
    public const GOOGLE_FONTS = [
        'vazirmatn' => 'Vazirmatn:wght@400;500;600;700',
        'noto-naskh-arabic' => 'Noto+Naskh+Arabic:wght@400;500;600;700',
        'noto-kufi-arabic' => 'Noto+Kufi+Arabic:wght@400;500;600;700',
        'amiri' => 'Amiri:wght@400;700',
        'scheherazade-new' => 'Scheherazade+New:wght@400;500;600;700',
        'lateef' => 'Lateef:wght@400;700',
        'harmattan' => 'Harmattan:wght@400;500;600;700',
        'el-messiri' => 'El+Messiri:wght@400;500;600;700',
        'cairo' => 'Cairo:wght@400;500;600;700',
        'tajawal' => 'Tajawal:wght@400;500;700',
        'almarai' => 'Almarai:wght@400;700',
        'rubik' => 'Rubik:wght@400;500;600;700',
    ];
    public static function fontUrl(?string $font): ?string
    {
        return isset(self::GOOGLE_FONTS[$font])
            ? 'https://fonts.googleapis.com/css2?family=' . self::GOOGLE_FONTS[$font] . '&display=swap'
            : null;
    }

    public const FONT_SIZES = [
        'small' => 'کوچک',
        'medium' => 'متوسط',
        'large' => 'بزرگ',
    ];

    /** @return array{enabled: bool, position: string, font_size: string} */
    public static function resolve(?Model $record = null): array
    {
        $enabled = self::recordValue($record, 'breadcrumb_enabled');
        if ($enabled === null) {
            $enabled = Setting::get('breadcrumb_enabled', '1');
        }

        $position = self::recordValue($record, 'breadcrumb_position');
        if (!in_array($position, array_keys(self::POSITIONS), true)) {
            $position = Setting::get('breadcrumb_position', 'top-right');
        }
        if (!in_array($position, array_keys(self::POSITIONS), true)) {
            $position = 'top-right';
        }

        $fontSize = self::recordValue($record, 'breadcrumb_font_size');
        if (!in_array($fontSize, array_keys(self::FONT_SIZES), true)) {
            $fontSize = Setting::get('breadcrumb_font_size', 'medium');
        }
        if (!in_array($fontSize, array_keys(self::FONT_SIZES), true)) {
            $fontSize = 'medium';
        }

        // fix69: free place + font percent/family (per page; null = preset/site)
        $x = self::percent($record, 'breadcrumb_x_percent', 0, 100);
        $y = self::percent($record, 'breadcrumb_y_percent', 0, 100);
        $fontPercent = self::percent($record, 'breadcrumb_font_percent', 50, 200);
        $font = self::recordValue($record, 'breadcrumb_font_family');
        if (!array_key_exists((string) $font, self::FONTS)) $font = null;

        return [
            'enabled' => filter_var($enabled, FILTER_VALIDATE_BOOLEAN),
            'position' => $position,
            'font_size' => $fontSize,
            'x_percent' => $x,
            'y_percent' => $y,
            'free' => $x !== null || $y !== null,
            'font_percent' => $fontPercent,
            'font_family' => $font,
            // fix72: custom breadcrumb template code (per page > site)
            'custom_code' => self::recordValue($record, 'breadcrumb_custom_code')
                ?? (trim((string) Setting::get('breadcrumb_custom_code', '')) ?: null),
        ];
    }

    /** fix74: left-pointing SVG chevron separator — explicit path,
     *  immune to bidi/font rendering that flipped the ‹ character. */
    public static function separatorHtml(): string
    {
        return '<span aria-hidden="true" class="arman-breadcrumb-sep"><svg aria-hidden="true" focusable="false" viewBox="0 0 16 16" width="12" height="12" fill="none"><path d="M10 3 5 8l5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
    }

    /**
     * fix72: render builder's breadcrumb template code. Placeholders:
     * {{breadcrumb}} rendered links, {{home_url}}, {{current_title}}.
     * Sanitized: PHP stripped, scripts/event handlers/javascript: URLs
     * removed; <style> allowed with @import/expression stripped, so the
     * builder can position/style freely. Empty code = default design.
     */
    public static function renderCustomCode(?string $code, array $crumbs): string
    {
        $code = trim((string) $code);
        if ($code === '') return '';
        $code = str_ireplace(['<?php', '<?=','<?','?>'], '', $code);
        $current = (string) (end($crumbs)['name'] ?? '');
        $home = (string) ($crumbs[0]['url'] ?? '/');
        $links = [];
        foreach ($crumbs as $i => $crumb) {
            $name = htmlspecialchars((string) ($crumb['name'] ?? ''), ENT_QUOTES, 'UTF-8');
            $links[] = ($i < count($crumbs) - 1 && !empty($crumb['url']))
                ? '<a href="' . htmlspecialchars((string) $crumb['url'], ENT_QUOTES, 'UTF-8') . '">' . $name . '</a>'
                : '<span aria-current="page">' . $name . '</span>';
        }
        $token = '__ARMAN_BREADCRUMB_LINKS__';
        $code = str_replace(
            ['{{breadcrumb}}', '{{ breadcrumb }}', '{{home_url}}', '{{ home_url }}', '{{current_title}}', '{{ current_title }}'],
            [$token, $token, htmlspecialchars($home, ENT_QUOTES, 'UTF-8'), htmlspecialchars($home, ENT_QUOTES, 'UTF-8'),
             htmlspecialchars($current, ENT_QUOTES, 'UTF-8'), htmlspecialchars($current, ENT_QUOTES, 'UTF-8')],
            $code
        );
        // extract + clean <style> blocks (CSS only, no @import/expression)
        $styles = '';
        $code = preg_replace_callback('/<style\b[^>]*>(.*?)<\/style>/is', function ($m) use (&$styles) {
            $css = preg_replace('/@import[^;]+;/i', '', $m[1]);
            $css = preg_replace('/(expression|javascript|vbscript|behavior|-moz-binding)\s*[:\(]/i', '', $css);
            $css = str_ireplace(['</style', '<script'], '', $css);
            $styles .= '<style>' . $css . '</style>';
            return '';
        }, $code) ?? $code;
        $doc = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="arman-bc-root">' . $code . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $doc->getElementsByTagName('div')->item(0);
        if (!$root) return '';
        self::cleanNode($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) $out .= $doc->saveHTML($child);
        // fix74: SVG chevron (points left, toward deeper item in RTL).
        $out = str_replace($token, implode(' ' . self::separatorHtml() . ' ', $links), $out);
        return $styles . '<div class="arman-breadcrumb-custom" style="position:static">' . $out . '</div>';
    }

    private static function cleanNode(\DOMNode $node): void
    {
        $drop = ['script','iframe','object','embed','form','input','button','link','meta','svg','math','video','audio','template','noscript','base','frame','frameset','select','textarea'];
        $allowed = ['div','span','nav','ol','ul','li','a','strong','b','em','i','p','br','small','aside','figure','figcaption','footer','main','nav','h5','h6','blockquote','hr'];
        foreach (iterator_to_array($node->childNodes ?? []) as $child) {
            if (!$child instanceof \DOMElement) continue;
            $tag = strtolower($child->tagName);
            if (in_array($tag, $drop, true)) { $child->parentNode?->removeChild($child); continue; }
            self::cleanNode($child);
            if (!in_array($tag, $allowed, true)) {
                while ($child->firstChild) $child->parentNode?->insertBefore($child->firstChild, $child);
                $child->parentNode?->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes ?? []) as $attr) {
                $name = strtolower($attr->name);
                if (!in_array($name, ['class','style','href','title','aria-current','aria-label','dir'], true)) {
                    $child->removeAttribute($attr->name); continue;
                }
                if ($name === 'style' && preg_match('/(expression|javascript|vbscript|behavior|url\s*\()/i', $attr->value)) {
                    $child->removeAttribute($attr->name); continue;
                }
                if ($name === 'href' && preg_match('/^\s*(javascript|data|vbscript):/i', $attr->value)) {
                    $child->removeAttribute($attr->name);
                }
            }
        }
    }

    private static function percent(?Model $record, string $key, int $min, int $max): ?int
    {
        $v = self::recordValue($record, $key);
        if ($v === null || !is_numeric($v)) return null;
        return max($min, min($max, (int) round((float) $v)));
    }

    private static function recordValue(?Model $record, string $key): ?string
    {
        if ($record === null) return null;
        $value = $record->getAttribute($key);
        if ($value === null || $value === '') return null;
        return is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }
}
