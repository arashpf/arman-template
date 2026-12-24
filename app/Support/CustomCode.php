<?php
namespace App\Support;
use App\Models\Article;
use App\Models\Product;
use App\Models\Setting;
/**
 * v13: admin custom HTML/CSS/JS. PHP tags stripped, never executed.
 * v18: the builder's code may contain safe content placeholders
 * ({{site.phone}}, {{hero.title}}, ... — see EditableContent) and
 * dynamic blocks ([[products]], [[products:6]], [[articles]],
 * [[articles:3]]) that are filled server-side from the current site's
 * published records, so customer-panel edits show on the site at once.
 * Code without placeholders/blocks renders exactly as before.
 */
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
        $html = str_ireplace(['<?php','<?=','<?','?>'], '', $code);
        // v18: dynamic blocks first (their markup is ours, already
        // escaped), then {{placeholders}} with escaped customer values.
        $html = self::renderDynamicBlocks($html);
        return EditableContent::replacePlaceholders($html);
    }

    /**
     * v18: [[products]] / [[products:N]] / [[articles]] / [[articles:N]]
     * -> cards of the current site's published records only (the
     * BelongsToSite scope keeps other sites out; drafts never show).
     * A product/article the customer adds, edits or unpublishes in their
     * panel is reflected here immediately — nothing is hardcoded.
     */
    public static function renderDynamicBlocks(string $html): string
    {
        if (!str_contains($html, '[[')) return $html;
        $used = false;
        $out = preg_replace_callback(
            '/\[\[\s*(products|articles)(?::(\d{1,2}))?\s*\]\]/',
            function (array $m) use (&$used): string {
                $used = true;
                $limit = max(1, min(24, (int) ($m[2] ?? 8)));
                return $m[1] === 'products'
                    ? self::productCards($limit)
                    : self::articleCards($limit);
            },
            $html
        ) ?? $html;
        return $used ? self::dynamicBlockStyle().$out : $out;
    }

    private static function card(string $href, string $title, string $excerpt, string $image, string $more): string
    {
        $media = $image !== ''
            ? '<span class="arman-card-media"><img src="'.htmlspecialchars($image, ENT_QUOTES, 'UTF-8')
                .'" alt="'.htmlspecialchars($title, ENT_QUOTES, 'UTF-8').'" loading="lazy"></span>'
            : '<span class="arman-card-media arman-card-media-empty" aria-hidden="true">⚙️</span>';
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($excerpt, ENT_QUOTES, 'UTF-8'))));
        if (mb_strlen($text) > 120) $text = rtrim(mb_substr($text, 0, 120)).'…';
        return '<a class="arman-card" href="'.htmlspecialchars($href, ENT_QUOTES, 'UTF-8').'">'.$media
            .'<span class="arman-card-body"><strong>'.htmlspecialchars($title, ENT_QUOTES, 'UTF-8').'</strong>'
            .($text !== '' ? '<span class="arman-card-text">'.htmlspecialchars($text, ENT_QUOTES, 'UTF-8').'</span>' : '')
            .'<span class="arman-card-more">'.$more.'</span></span></a>';
    }

    private static function coverUrl($model): string
    {
        try {
            $cover = $model->cover;
            if ($cover && ($cover->mime_type === null || $cover->mime_type === '' || $cover->isImage())) {
                return trim((string) $cover->variantUrl('medium'));
            }
        } catch (\Throwable) {
        }
        return '';
    }

    private static function productCards(int $limit): string
    {
        $cards = [];
        try {
            foreach (Product::published()->with('cover')->limit($limit)->get() as $product) {
                $title = trim((string) $product->title);
                $slug = trim((string) $product->slug);
                if ($title === '' || $slug === '') continue;
                $cards[] = self::card('/products/'.rawurlencode($slug), $title,
                    (string) ($product->excerpt ?: $product->description ?: ''),
                    self::coverUrl($product), 'مشاهده محصول ←');
            }
        } catch (\Throwable) {
            $cards = [];
        }
        if ($cards === []) {
            $cards[] = self::card('/products', 'مشاهده محصولات',
                'برای دیدن همه محصولات وارد کاتالوگ شوید.', '', 'مشاهده محصولات ←');
        }
        return '<div class="arman-cards arman-products">'.implode('', $cards).'</div>';
    }

    private static function articleCards(int $limit): string
    {
        $cards = [];
        try {
            foreach (Article::published()->with('cover')->latest('published_at')->limit($limit)->get() as $article) {
                $title = trim((string) $article->title);
                $slug = trim((string) $article->slug);
                if ($title === '' || $slug === '') continue;
                $cards[] = self::card('/articles/'.rawurlencode($slug), $title,
                    (string) ($article->excerpt ?: $article->body ?: ''),
                    self::coverUrl($article), 'ادامه مطلب ←');
            }
        } catch (\Throwable) {
            $cards = [];
        }
        if ($cards === []) return '';
        return '<div class="arman-cards arman-articles">'.implode('', $cards).'</div>';
    }

    /** Neutral card styling; the builder's own CSS can override .arman-card*. */
    private static function dynamicBlockStyle(): string
    {
        return <<<'HTML'
<style>
.arman-cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px}
.arman-card{display:flex;flex-direction:column;overflow:hidden;border-radius:18px;background:#fff;color:inherit;text-decoration:none;border:1px solid rgba(15,23,42,.08);box-shadow:0 10px 30px rgba(15,23,42,.07);transition:transform .35s ease,box-shadow .35s ease}
.arman-card:hover{transform:translateY(-5px);box-shadow:0 22px 44px rgba(15,23,42,.14)}
.arman-card-media{display:block;aspect-ratio:16/10;overflow:hidden;background:linear-gradient(145deg,#fff7ed,#ffedd5)}
.arman-card-media img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .7s ease}
.arman-card:hover .arman-card-media img{transform:scale(1.07)}
.arman-card-media-empty{display:grid;place-items:center;font-size:52px}
.arman-card-body{display:flex;flex-direction:column;gap:8px;padding:18px 20px;flex:1}
.arman-card-body strong{font-size:17px;line-height:1.7}
.arman-card-text{color:#64748b;line-height:1.9;font-size:14px}
.arman-card-more{margin-top:auto;font-weight:800;color:#ea580c;font-size:14px}
</style>
HTML;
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
