<?php
namespace App\Support;

use App\Models\Product;
use App\Models\Setting;

/**
 * fix79: delete/customize default product-page sections — price note,
 * RFQ form, related products. Per-product controls in the edit form with
 * per-site customizer defaults. Empty code = built-in design; off hides
 * the section entirely. Placeholders: {{rfq_form}} / {{related}} trusted
 * rendered HTML, {{title}} escaped. Sanitized like other section code:
 * PHP/script/event handlers removed, <style> allowed. No PHP ever runs.
 */
/* fix84: <aside> allowed and wrapper position:static so absolute-positioned section code anchors to the page, not the bottom-of-page wrapper (was unwrapped/clipped, nothing appeared). */
class ProductSectionsSettings
{
    /** section => [product column prefix, site setting prefix] */
    private const SECTIONS = [
        'price_note' => 'price_note',
        'rfq' => 'rfq',
        'related' => 'related',
    ];

    public static function enabled(?Product $product, string $section): bool
    {
        $prefix = self::SECTIONS[$section] ?? $section;
        $value = $product?->getAttribute($prefix . '_enabled');
        if ($value === null || $value === '') {
            $value = Setting::get('product_' . $prefix . '_enabled', '1');
        }
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    public static function codeFor(?Product $product, string $section): ?string
    {
        $prefix = self::SECTIONS[$section] ?? $section;
        $code = $product?->getAttribute($prefix . '_custom_code');
        if (is_string($code) && trim($code) !== '') return $code;
        $site = trim((string) Setting::get($prefix . '_custom_code', ''));
        return $site !== '' ? $site : null;
    }

    /**
     * @param array<string,string> $values 'title' plain text (escaped);
     *        $tokenKey ('rfq_form'|'related') trusted rendered HTML.
     */
    public static function render(?string $code, string $tokenKey, array $values): string
    {
        $code = trim((string) $code);
        if ($code === '') return '';
        $code = str_ireplace(['<?php', '<?=','<?','?>'], '', $code);
        $token = '__ARMAN_SECTION_' . strtoupper($tokenKey) . '__';
        $escaped = htmlspecialchars((string) ($values['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $code = str_replace(['{{title}}', '{{ title }}'], $escaped, $code);
        $code = str_replace(['{{' . $tokenKey . '}}', '{{ ' . $tokenKey . ' }}'], $token, $code);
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
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="arman-section-root">' . $code . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $doc->getElementsByTagName('div')->item(0);
        if (!$root) return '';
        self::cleanNode($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) $out .= $doc->saveHTML($child);
        $out = str_replace($token, (string) ($values[$tokenKey] ?? ''), $out);
        return $styles . '<div class="arman-section-custom arman-' . $tokenKey . '-custom" style="position:static">' . $out . '</div>';
    }

    private static function cleanNode(\DOMNode $node): void
    {
        $drop = ['script','iframe','object','embed','form','input','button','link','meta','svg','math','video','audio','template','noscript','base','frame','frameset','select','textarea'];
        $allowed = ['div','span','section','article','header','h1','h2','h3','h4','p','a','strong','b','em','i','small','br','ul','ol','li','dl','dt','dd','aside','figure','figcaption','footer','main','nav','h5','h6','blockquote','hr'];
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
                if (!in_array($name, ['class','style','href','title','dir','id'], true)) {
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
}
