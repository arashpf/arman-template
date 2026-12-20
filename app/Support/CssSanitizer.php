<?php
namespace App\Support;
/** Conservative custom-CSS filter for the admin customizer. */
class CssSanitizer
{
    public static function clean(?string $css): string
    {
        $css = trim((string) $css);
        if ($css === '') return '';
        $css = preg_replace('#</?\s*(style|script)[^>]*>#i', '', $css);
        $css = preg_replace('/@import\b[^;]*(;|$)/im', '', $css);
        $css = preg_replace('/@charset\b[^;]*(;|$)/im', '', $css);
        // @font-face with an external/data source is an exfiltration and
        // tracking vector; local font stacks remain available.
        $css = preg_replace('/@font-face\s*\{[^}]*\}/is', '', $css);
        $css = preg_replace('/expression\s*\(/i', '(', $css);
        $css = preg_replace('/javascript\s*:/i', '', $css);
        $css = preg_replace('/behavior\s*:/i', '', $css);
        $css = preg_replace('/-moz-binding\s*:/i', '', $css);
        // External url() loads are removed; relative/data image URLs stay usable
        // only when they cannot break out of the style element.
        $css = preg_replace('#url\(\s*[\'"]?\s*(?:https?:)?//[^)]*\)#i', 'none', $css);
        $css = preg_replace('#url\(\s*[\'"]?\s*data:(?!image/(?:png|jpe?g|gif|webp);)[^)]*\)#i', 'none', $css);
        return str_replace(['<','>'], '', $css);
    }
}
