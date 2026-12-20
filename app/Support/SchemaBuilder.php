<?php
namespace App\Support;
use App\Models\Article;
use App\Models\ContentEntry;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
/**
 * JSON-LD structured data builders (Product / Article / FAQ / LocalBusiness).
 * Returns plain arrays; render with SchemaBuilder::script($data) in Blade.
 * Values are read defensively so commerce model changes don't break it.
 */
class SchemaBuilder
{
    public static function product(Product|Model $product, ?string $url = null): array
    {
        $price = method_exists($product, 'effectivePrice') ? $product->effectivePrice() : ($product->price ?? null);
        $data = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => I18n::translated($product, 'title'),
            'description' => Str::limit(strip_tags((string) (I18n::translated($product, 'excerpt') ?: I18n::translated($product, 'description') ?: '')), 300) ?: null,
            'sku' => $product->sku ?? null,
            'image' => $product->cover?->url ?? null,
            'url' => $url,
        ], fn ($v) => filled($v));
        if ($price !== null) {
            $data['offers'] = array_filter([
                '@type' => 'Offer',
                'url' => $url,
                // Prices in Arman are stored in Toman; schema.org expects IRR (Rial).
                'priceCurrency' => 'IRR',
                'price' => (int) $price * 10,
                'availability' => (method_exists($product, 'inStock') ? $product->inStock() : true)
                    ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ], fn ($v) => filled($v));
        }
        return $data;
    }

    public static function article(Article|ContentEntry|Model $article, ?string $url = null): array
    {
        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => Str::limit((string) I18n::translated($article, 'title'), 110),
            'description' => Str::limit(strip_tags((string) (I18n::translated($article, 'excerpt') ?: '')), 300) ?: null,
            'image' => $article->cover?->url ?? null,
            'url' => $url,
            'datePublished' => optional($article->published_at ?? $article->created_at)->toIso8601String(),
            'dateModified' => optional($article->updated_at)->toIso8601String(),
            'inLanguage' => I18n::current() === 'en' ? 'en' : 'fa-IR',
        ], fn ($v) => filled($v));
    }

    /** @param array<int,array{question:string,answer:string}> $items */
    public static function faq(array $items): array
    {
        $entities = [];
        foreach ($items as $item) {
            $q = trim((string) ($item['question'] ?? $item['title'] ?? ''));
            $a = trim(strip_tags((string) ($item['answer'] ?? $item['body'] ?? $item['excerpt'] ?? '')));
            if ($q === '' || $a === '') continue;
            $entities[] = [
                '@type' => 'Question', 'name' => $q,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
            ];
        }
        return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities];
    }

    /** @param array<string,mixed> $settings site settings (site_name/phone/address/...) */
    public static function localBusiness(array $settings, ?string $url = null): array
    {
        $data = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => $settings['site_name'] ?? null,
            'description' => $settings['meta_description'] ?? ($settings['about_text'] ?? null),
            'url' => $url,
            'telephone' => $settings['phone'] ?? null,
            'email' => $settings['email'] ?? null,
        ], fn ($v) => filled($v));
        if (filled($settings['address'] ?? null)) {
            $data['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $settings['address'], 'addressCountry' => 'IR'];
        }
        $lat = $settings['map_lat'] ?? null;
        $lng = $settings['map_lng'] ?? null;
        if (is_numeric($lat) && is_numeric($lng)) {
            $data['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng];
        }
        return $data;
    }

    /** Safe <script type="application/ld+json"> tag (escapes </script> etc). */
    public static function script(array $data): string
    {
        if ($data === [] || (($data['@type'] ?? null) === 'FAQPage' && empty($data['mainEntity']))) return '';
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        return '<script type="application/ld+json">'.$json.'</script>';
    }
}
