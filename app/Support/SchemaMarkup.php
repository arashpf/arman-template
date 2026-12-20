<?php
namespace App\Support;
use App\Models\Article;
use App\Models\ContentEntry;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * JSON-LD structured data (v5 facade over SchemaBuilder).
 * Product / Article / FAQ / LocalBusiness delegate to the existing
 * SchemaBuilder so output stays identical; BreadcrumbList, WebSite and
 * Organization are new here. Render with SchemaMarkup::script($data).
 */
class SchemaMarkup
{
    public static function product(Product|Model $product, ?string $url = null): array
    {
        $data = SchemaBuilder::product($product, $url);
        // Datasheet/catalog as a downloadable technical document, when set.
        try {
            $datasheet = $product->datasheet ?? $product->catalog ?? null;
            if ($datasheet && !empty($datasheet->url)) {
                $data['subjectOf'] = [
                    '@type' => 'DigitalDocument',
                    'name' => 'دیتاشیت فنی '.($data['name'] ?? ''),
                    'url' => $datasheet->url,
                    'encodingFormat' => $datasheet->mime_type ?? 'application/pdf',
                ];
            }
            if (!empty($product->category?->name)) {
                $data['category'] = $product->category->name;
            }
        } catch (\Throwable) {
        }
        return $data;
    }

    public static function article(Article|ContentEntry|Model $article, ?string $url = null): array
    {
        return SchemaBuilder::article($article, $url);
    }

    /** @param array<int,array{question:string,answer:string}> $items */
    public static function faq(array $items): array
    {
        return SchemaBuilder::faq($items);
    }

    /** @param array<string,mixed> $settings */
    public static function localBusiness(array $settings, ?string $url = null): array
    {
        return SchemaBuilder::localBusiness($settings, $url);
    }

    /**
     * BreadcrumbList from ordered crumbs.
     *
     * @param array<int,array{name:string,url?:?string}> $items
     *        e.g. [['name'=>'خانه','url'=>url('/')], ['name'=>'محصولات','url'=>...], ['name'=>$product->title]]
     */
    public static function breadcrumb(array $items): array
    {
        $elements = [];
        $position = 1;
        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? $item['title'] ?? ''));
            if ($name === '') continue;
            $element = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $name,
            ];
            if (!empty($item['url'])) $element['item'] = $item['url'];
            $elements[] = $element;
        }
        if ($elements === []) return [];
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    /** @param array<string,mixed> $settings site settings */
    public static function website(array $settings, ?string $url = null): array
    {
        $url = $url ?: url('/');
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $settings['site_name'] ?? config('app.name'),
            'url' => $url,
            'inLanguage' => I18n::current() === 'en' ? 'en' : 'fa-IR',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => rtrim($url, '/').'/search?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ], fn ($v) => filled($v));
    }

    /** @param array<string,mixed> $settings site settings */
    public static function organization(array $settings, ?string $url = null, ?string $logoUrl = null): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $settings['site_name'] ?? config('app.name'),
            'url' => $url ?: url('/'),
            'logo' => $logoUrl,
            'telephone' => $settings['phone'] ?? null,
            'email' => $settings['email'] ?? null,
            'description' => filled($settings['meta_description'] ?? null)
                ? Str::limit((string) $settings['meta_description'], 300) : null,
        ], fn ($v) => filled($v));
    }

    /** Safe <script type="application/ld+json"> tag (delegates escaping). */
    public static function script(array $data): string
    {
        return SchemaBuilder::script($data);
    }

    /** Several blocks at once, e.g. Product + Breadcrumb on a product page. */
    public static function scripts(array ...$blocks): string
    {
        return implode("\n", array_filter(array_map(fn (array $b) => self::script($b), $blocks)));
    }
}
