<?php
namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;

/**
 * fix77: custom code for the description section, per product/article/page
 * edit form with a per-site customizer default. Empty = built-in design.
 * Placeholders: {{description}} (rich-text HTML), {{specs}} (specs table),
 * {{title}}.
 * Sanitized like breadcrumb code: PHP/script/event handlers removed,
 * <style> allowed (@import/expression stripped). No PHP ever runs.
 */
/* fix84: <aside> allowed and wrapper position:static so absolute-positioned section code anchors to the page, not the bottom-of-page wrapper (was unwrapped/clipped, nothing appeared). */
class DescriptionSectionSettings
{
    public static function codeFor(?Model $record = null): ?string
    {
        $code = $record?->getAttribute('description_custom_code');
        if (is_string($code) && trim($code) !== '') return $code;
        $site = trim((string) Setting::get('description_custom_code', ''));
        return $site !== '' ? $site : null;
    }

    /**
     * @param array<string,string> $values 'title' plain text (escaped); 'description'/'specs'
     *        are trusted rendered HTML (sanitized description / specs table).
     */
    public static function render(?string $code, array $values): string
    {
        $code = trim((string) $code);
        if ($code === '') return '';
        $code = str_ireplace(['<?php', '<?=','<?','?>'], '', $code);
        $tokens = ['description' => '__ARMAN_DESCRIPTION__', 'specs' => '__ARMAN_SPECS__'];
        foreach (['title'] as $key) {
            $escaped = htmlspecialchars((string) ($values[$key] ?? ''), ENT_QUOTES, 'UTF-8');
            $code = str_replace(['{{'.$key.'}}', '{{ '.$key.' }}'], $escaped, $code);
        }
        foreach ($tokens as $key => $token) $code = str_replace(['{{'.$key.'}}', '{{ '.$key.' }}'], $token, $code);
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
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="arman-description-root">' . $code . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $doc->getElementsByTagName('div')->item(0);
        if (!$root) return '';
        self::cleanNode($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) $out .= $doc->saveHTML($child);
        foreach ($tokens as $key => $token) $out = str_replace($token, (string) ($values[$key] ?? ''), $out);
        return $styles . '<div class="arman-description-custom" style="position:static">' . $out . '</div>';
    }

    /** fix77: specs table HTML for the {{specs}} placeholder (escaped). */
    public static function specsHtml(?array $specs): string
    {
        $rows = '';
        foreach ($specs ?? [] as $spec) {
            $label = trim((string) ($spec['label'] ?? ''));
            $value = trim((string) ($spec['value'] ?? ''));
            if ($label === '' && $value === '') continue;
            $rows .= '<tr><th>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</th><td>'
                . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        return $rows === '' ? '' : '<table class="arman-specs-table"><tbody>' . $rows . '</tbody></table>';
    }

    private static function cleanNode(\DOMNode $node): void
    {
        $drop = ['script','iframe','object','embed','form','input','button','link','meta','svg','math','video','audio','template','noscript','base','frame','frameset','select','textarea'];
        $allowed = ['div','span','section','article','header','h1','h2','h3','h4','p','a','strong','b','em','i','small','br','ul','ol','li','dl','dt','dd','table','thead','tbody','tr','th','td','img','figure','figcaption','blockquote','hr','aside','figure','figcaption','footer','main','nav','h5','h6','blockquote','hr'];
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
