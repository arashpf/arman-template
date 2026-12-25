<?php
namespace App\Support;
use DOMDocument;
use DOMElement;
use DOMNode;
class HtmlSanitizer
{
    private const ALLOWED = ['p','br','strong','b','em','i','u','s','a','ul','ol','li','blockquote','h2','h3','h4','img','table','thead','tbody','tr','td','th','span','div','figure','figcaption','code','pre','hr'];
    private const DROP_WITH_CONTENT = ['script','style','iframe','object','embed','form','input','button','link','meta','svg','math','video','audio','source','template','title','textarea','noscript','base','frame','frameset','applet','xmp','noembed','noframes','select','option','keygen','isindex'];
    private const ATTRS = [
        'a' => ['href','title','target','rel'],
        'img' => ['src','alt','title','width','height','loading'],
        'td' => ['colspan','rowspan'], 'th' => ['colspan','rowspan'],
    ];
    public static function clean(?string $html): string
    {
        if (!$html) return '';
        // fix77: rich-editor content sometimes stored as TipTap JSON doc
        // (import/seed/customer panel) rendered as raw JSON text; convert
        // it to HTML first so filled descriptions actually show.
        $html = self::richTextToHtml($html);
        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="arman-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $root = $doc->getElementsByTagName('div')->item(0);
        if (!$root) return '';
        self::walk($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) $out .= $doc->saveHTML($child);
        return $out;
    }
    /** TipTap/ProseMirror JSON doc -> HTML; plain HTML passes through. */
    public static function richTextToHtml(string $html): string
    {
        $trimmed = trim($html);
        if (!str_starts_with($trimmed, '{')) return $html;
        $doc = json_decode($trimmed, true);
        if (!is_array($doc) || ($doc['type'] ?? null) !== 'doc' || !is_array($doc['content'] ?? null)) return $html;
        return self::nodeToHtml($doc);
    }

    private static function nodeToHtml(array $node): string
    {
        $inner = '';
        foreach ($node['content'] ?? [] as $child) {
            if (is_array($child)) $inner .= self::nodeToHtml($child);
        }
        $text = htmlspecialchars((string) ($node['text'] ?? ''), ENT_QUOTES, 'UTF-8');
        foreach ($node['marks'] ?? [] as $mark) {
            $type = $mark['type'] ?? '';
            if ($type === 'bold') $text = '<strong>' . $text . '</strong>';
            elseif ($type === 'italic') $text = '<em>' . $text . '</em>';
            elseif ($type === 'underline') $text = '<u>' . $text . '</u>';
            elseif ($type === 'strike') $text = '<s>' . $text . '</s>';
            elseif ($type === 'link') {
                $href = (string) ($mark['attrs']['href'] ?? '');
                if (self::safeUrl($href)) $text = '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . $text . '</a>';
            }
        }
        return match ($node['type'] ?? '') {
            'doc' => $inner,
            'paragraph' => '<p>' . $inner . '</p>',
            'heading' => '<h' . max(2, min(4, (int) ($node['attrs']['level'] ?? 2))) . '>' . $inner . '</h' . max(2, min(4, (int) ($node['attrs']['level'] ?? 2))) . '>',
            'bulletList' => '<ul>' . $inner . '</ul>',
            'orderedList' => '<ol>' . $inner . '</ol>',
            'listItem' => '<li>' . $inner . '</li>',
            'blockquote' => '<blockquote>' . $inner . '</blockquote>',
            'hardBreak' => '<br>',
            'horizontalRule' => '<hr>',
            'text' => $text,
            default => $inner,
        };
    }

    /** Plain text for meta descriptions/excerpts: script/style content is
     *  dropped too (strip_tags alone would keep alert(1) as visible text). */
    public static function plainText(?string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', strip_tags(self::clean($html))) ?? '');
    }
    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes ?? []) as $child) {
            if (!$child instanceof DOMElement) continue;
            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_WITH_CONTENT, true)) { $child->parentNode?->removeChild($child); continue; }
            self::walk($child);
            if (!in_array($tag, self::ALLOWED, true)) {
                while ($child->firstChild) $child->parentNode?->insertBefore($child->firstChild, $child);
                $child->parentNode?->removeChild($child); continue;
            }
            $allowed = self::ATTRS[$tag] ?? [];
            foreach (iterator_to_array($child->attributes ?? []) as $attr) {
                $name = strtolower($attr->name);
                if (!in_array($name, $allowed, true)) { $child->removeAttribute($attr->name); continue; }
                if (in_array($name, ['href','src'], true) && !self::safeUrl($attr->value)) $child->removeAttribute($attr->name);
            }
            if ($tag === 'a') {
                // Only _blank/_self targets survive; rel is forced, never trusted.
                if (!in_array($child->getAttribute('target'), ['_blank', '_self'], true)) $child->removeAttribute('target');
                if ($child->getAttribute('target') === '_blank') $child->setAttribute('rel', 'noopener noreferrer');
                else $child->removeAttribute('rel');
            }
            if ($tag === 'img' && !$child->hasAttribute('loading')) $child->setAttribute('loading', 'lazy');
        }
    }
    private static function safeUrl(string $url): bool
    {
        $url = trim($url);
        // Control characters / whitespace inside the scheme ("java\tscript:")
        // and backslash tricks are parser-confusion XSS vectors.
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url)) return false;
        if ($url === '') return false;
        if (str_starts_with($url, '/') || str_starts_with($url, '#')) return !str_starts_with($url, '//');
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http','https','mailto','tel'], true);
    }
}
