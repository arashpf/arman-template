<?php
namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;

/**
 * fix75: custom code for the title/excerpt/CTA section, per PAGE/record
 * (product/article/page edit form) with a per-site customizer default.
 * Empty = built-in design. Placeholders: {{title}}, {{category}},
 * {{sku}}, {{excerpt}}, {{cta}} (rendered RFQ/buy button), {{price_note}}.
 * Sanitized like breadcrumb code: PHP/script/event handlers removed,
 * <style> allowed (@import/expression stripped). No PHP ever runs.
 */
/* fix84: <aside> allowed and wrapper position:static so absolute-positioned section code anchors to the page, not the bottom-of-page wrapper (was unwrapped/clipped, nothing appeared). */
class TitleSectionSettings
{
    public static function codeFor(?Model $record = null): ?string
    {
        $code = $record?->getAttribute('title_custom_code');
        if (is_string($code) && trim($code) !== '') return $code;
        $site = trim((string) Setting::get('title_custom_code', ''));
        return $site !== '' ? $site : null;
    }

    /**
     * @param array<string,string> $values placeholder name => plain text
     *        (escaped here); 'cta' is trusted rendered button HTML.
     */
    public static function render(?string $code, array $values): string
    {
        $code = trim((string) $code);
        if ($code === '') return '';
        $code = str_ireplace(['<?php', '<?=','<?','?>'], '', $code);
        $ctaToken = '__ARMAN_TITLE_CTA__';
        foreach (['title','category','sku','excerpt','price_note'] as $key) {
            $escaped = htmlspecialchars((string) ($values[$key] ?? ''), ENT_QUOTES, 'UTF-8');
            $code = str_replace(['{{'.$key.'}}', '{{ '.$key.' }}'], $escaped, $code);
        }
        $code = str_replace(['{{cta}}', '{{ cta }}'], $ctaToken, $code);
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
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="arman-title-root">' . $code . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $doc->getElementsByTagName('div')->item(0);
        if (!$root) return '';
        self::cleanNode($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) $out .= $doc->saveHTML($child);
        $out = str_replace($ctaToken, (string) ($values['cta'] ?? ''), $out);
        return $styles . '<div class="arman-title-custom" style="position:static">' . $out . '</div>';
    }

    private static function cleanNode(\DOMNode $node): void
    {
        $drop = ['script','iframe','object','embed','form','input','button','link','meta','svg','math','video','audio','template','noscript','base','frame','frameset','select','textarea'];
        $allowed = ['div','span','section','article','header','h1','h2','h3','p','a','strong','b','em','i','small','br','ul','ol','li','dl','dt','dd','aside','figure','figcaption','footer','main','nav','h5','h6','blockquote','hr'];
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
