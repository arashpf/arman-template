<?php
namespace App\Support;

use App\Models\Product;
use App\Models\Setting;

/**
 * fix80: ONE place to code the WHOLE product page.
 * The product's existing custom_code with mode "replace" is the slot
 * (prominent «کد کل صفحه محصول» section in the edit form); a per-site
 * customizer default (product_page_custom_code) applies to products
 * without their own whole-page code. Empty everywhere = default page
 * with the section slots (breadcrumb/title/description/rfq/related/
 * comments), which keep working unchanged.
 * Placeholders: {{breadcrumb}} {{image}} {{title}} {{category}}
 * {{sku}} {{excerpt}} {{description}} {{specs}} {{cta}}
 * {{price_note}} {{rfq_form}} {{related}} {{comments}}
 * {{comments_list}} {{comment_form}} {{title_section}}.
 * fix84: {{breadcrumb}}/{{image}}/{{title_section}} render the exact
 * default sections incl. per-page breadcrumb/title/image customization.
 * fix85: mode "keep_top" («حفظ بالای صفحه و کد بقیه صفحه») — the
 * default top (breadcrumb + image free placement + title section,
 * each with its own saved code/settings) renders exactly as the
 * default page and the user code renders ONLY below it. The code
 * must not include breadcrumb/image/title; those placeholders are
 * emptied in this mode so nothing is duplicated or reapplied.
 * Text values escaped; section values are trusted rendered HTML.
 * Sanitized like other section code: PHP/script/event handlers
 * removed, <style> allowed (@import/expression stripped).
 */
class ProductPageCode
{
    public const PLACEHOLDERS = [
        'breadcrumb', 'image', 'title', 'category', 'sku', 'excerpt',
        'description', 'specs', 'cta', 'price_note', 'rfq_form',
        'related', 'comments', 'comments_list', 'comment_form', 'title_section',
    ];

    public const MODE_KEEP_TOP = 'keep_top';

    private const TEXT_KEYS = ['title', 'category', 'sku', 'excerpt', 'price_note'];

    public static function codeFor(?Product $product): ?string
    {
        if ($product && ($product->custom_code_mode ?? 'inject') === 'replace') {
            $code = trim((string) ($product->custom_code ?? ''));
            if ($code !== '') return $code;
        }
        // fix85: keep_top products keep their default top untouched;
        // the site whole-page code must not replace it either.
        if ($product && ($product->custom_code_mode ?? 'inject') === self::MODE_KEEP_TOP) {
            return null;
        }
        $site = trim((string) Setting::get('product_page_custom_code', ''));
        return $site !== '' ? $site : null;
    }

    /** fix85: code for the rest of the page below the preserved top. */
    public static function restCodeFor(?Product $product): ?string
    {
        if (!$product || ($product->custom_code_mode ?? 'inject') !== self::MODE_KEEP_TOP) {
            return null;
        }
        $code = trim((string) ($product->custom_code ?? ''));
        return $code !== '' ? $code : null;
    }

    /** @param array<string,string> $values placeholder => value */
    public static function render(?string $code, array $values, bool $staticWrapper = false): string
    {
        $code = trim((string) $code);
        if ($code === '') return '';
        $code = str_ireplace(['<?php', '<?=','<?','?>'], '', $code);
        $tokens = [];
        foreach (self::PLACEHOLDERS as $key) {
            if (in_array($key, self::TEXT_KEYS, true)) {
                $escaped = htmlspecialchars((string) ($values[$key] ?? ''), ENT_QUOTES, 'UTF-8');
                $code = str_replace(['{{'.$key.'}}', '{{ '.$key.' }}'], $escaped, $code);
            } else {
                $token = '__ARMAN_PAGE_' . strtoupper($key) . '__';
                $tokens[$token] = (string) ($values[$key] ?? '');
                $code = str_replace(['{{'.$key.'}}', '{{ '.$key.' }}'], $token, $code);
            }
        }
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
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="arman-page-root">' . $code . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $doc->getElementsByTagName('div')->item(0);
        if (!$root) return '';
        self::cleanNode($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) $out .= $doc->saveHTML($child);
        $out = strtr($out, $tokens);
        // fix85: keep_top wrapper is static so an absolute comments box
        // in the rest code anchors to the page top, not below the top.
        $wrapperStyle = $staticWrapper ? 'position:static' : 'position:relative';
        return $styles . '<div class="arman-product-page-custom" style="' . $wrapperStyle . '">' . $out . '</div>';
    }

    private static function cleanNode(\DOMNode $node): void
    {
        $drop = ['script','iframe','object','embed','link','meta','math','template','noscript','base','frame','frameset'];
        $allowed = ['div','span','section','article','header','footer','main','aside','nav','figure','figcaption',
            'h1','h2','h3','h4','p','a','strong','b','em','i','small','br','hr','ul','ol','li','dl','dt','dd','img','table','thead','tbody','tr','th','td'];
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
                if (!in_array($name, ['class','style','href','src','alt','title','dir','id','loading','width','height'], true)) {
                    $child->removeAttribute($attr->name); continue;
                }
                if ($name === 'style' && preg_match('/(expression|javascript|vbscript|behavior|url\s*\()/i', $attr->value)) {
                    $child->removeAttribute($attr->name); continue;
                }
                if (in_array($name, ['href','src'], true) && preg_match('/^\s*(javascript|data|vbscript):/i', $attr->value)) {
                    $child->removeAttribute($attr->name);
                }
            }
        }
    }
}
