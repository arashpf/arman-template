<?php
namespace App\Support;
use Illuminate\Support\Str;
class Slugger
{
    public static function make(?string $value, string $fallback = 'item'): string
    {
        $slug = mb_strtolower(trim((string) $value));
        $slug = str_replace(["\u{200c}", '_', ' '], '-', $slug);
        $slug = preg_replace('/[^\p{L}\p{N}-]+/u', '-', $slug) ?? '';
        $slug = trim(preg_replace('/-+/', '-', $slug) ?? '', '-');
        return $slug !== '' ? trim(mb_substr($slug, 0, 180), '-') : $fallback.'-'.Str::lower(Str::random(8));
    }
}
