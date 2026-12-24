<?php
namespace App\Support;
use App\Models\Product;
use App\Models\Setting;
/** v13: admin custom HTML/CSS/JS. PHP tags stripped, never executed. */
class CustomCode
{
    public const KEYS = [
        'general_custom_code','brand_custom_code','theme_custom_code','header_custom_code',
        'footer_custom_code','home_custom_code','commerce_custom_code','global_custom_css','global_custom_js',
        'head_custom_code','body_end_custom_code',
        'products_list_custom_code','articles_list_custom_code','cart_custom_code','checkout_custom_code','contact_custom_code',
    ];
    /**
     * fix-42: homepage replacement code for the current site only.
     * A non-primary site reads only its own "site:{id}:home_custom_code"
     * row (saved by the Custom Codes page), so one site's homepage code
     * never leaks onto another; the primary/customer site uses the
     * global row, which is also what the customer zip imports.
     */
    public static function homeCode(): string
    {
        try {
            $site = CurrentSite::get();
            if ($site && !$site->is_primary) {
                $row = Setting::where('key', "site:{$site->id}:home_custom_code")->first();
                return trim((string) ($row?->value ?? ''));
            }
            return trim((string) Setting::get('home_custom_code', ''));
        } catch (\Throwable) {
            return '';
        }
    }

    public static function render(mixed $code): string
    {
        $code = trim((string) $code);
        if ($code === '') return '';
        return str_ireplace(['<?php','<?=','<?','?>'], '', $code);
    }

    /**
     * fix-41: render the admin custom header, filling its product marquee
     * (the `.mss-strip-in` element) server-side with the current site's
     * published products. A newly added published product therefore shows
     * up in the strip automatically, linking to its own product page, with
     * no PHP ever executed from the panel code. Headers without a strip
     * are returned unchanged; with no products a single safe fallback link
     * keeps the strip from rendering empty or broken.
     */
    public static function renderHeader(mixed $code): string
    {
        $html = self::render($code);
        if ($html === '' || !str_contains($html, 'mss-strip')) return $html;

        $links = self::productStripLinks();
        $replaced = preg_replace_callback(
            '/(<div[^>]*class="[^"]*mss-strip-in[^"]*"[^>]*>).*?(<\/div>)/s',
            fn (array $m): string => $m[1].$links.$m[2],
            $html,
            1,
        );

        return $replaced ?? $html;
    }

    /** Marquee links: two identical halves so the CSS loop stays seamless. */
    private static function productStripLinks(): string
    {
        $items = [];
        try {
            $products = Product::published()->limit(50)->get(['title', 'slug']);
            foreach ($products as $product) {
                $title = trim((string) $product->title);
                $slug = trim((string) $product->slug);
                if ($title === '' || $slug === '') continue;
                $items[] = '<a href="/products/'.rawurlencode($slug).'">⚙️ '
                    .htmlspecialchars($title, ENT_QUOTES, 'UTF-8').'</a>';
            }
        } catch (\Throwable) {
            $items = [];
        }
        if ($items === []) {
            $items = ['<a href="/products">⚙️ مشاهده محصولات</a>'];
        }

        // Repeat inside each half so a short product list still fills the
        // marquee width; both halves stay identical for a seamless loop.
        $count = count($items);
        $repeats = $count >= 10 ? 1 : (int) ceil(10 / $count);
        $half = str_repeat(implode('', $items), $repeats);

        return $half.$half;
    }

    public static function isCodeKey(string $key): bool
    {
        $base = str_starts_with($key, 'site:') ? substr($key, strrpos($key, ':') + 1) : $key;
        return in_array($base, self::KEYS, true);
    }
}
