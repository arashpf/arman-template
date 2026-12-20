<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ContentEntry;
use App\Models\Page;
use App\Models\Product;
use App\Services\Performance\PublicPageCache;
use App\Support\I18n;
use App\Support\Modules;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Multilingual sitemap (v5): same public URLs as SitemapController, plus
 * xhtml:link hreflang alternates (fa / en / x-default) per URL, matching
 * the ?lang= locale scheme (I18n::urlFor). Cached for an hour through
 * PublicPageCache group "sitemap" — invalidate that group after bulk
 * content changes. Route: GET /sitemap-multilingual.xml
 * (coordinator may point /sitemap.xml here instead; see v5-notes-b.md).
 */
class MultilingualSitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = PublicPageCache::remember('sitemap', fn () => $this->build(), 'fragment:sitemap-multilingual', 3600);
        return response((string) $xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function build(): string
    {
        $urls = [];
        $add = function (?string $loc, mixed $lastmod = null) use (&$urls): void {
            if ($loc) $urls[] = ['loc' => $loc, 'lastmod' => $lastmod ?: now()];
        };

        $add(url('/'));
        if (Route::has('products.index')) $add(route('products.index'));
        if (Route::has('contact.create')) $add(route('contact.create'));
        if (Modules::enabled('blog') && Route::has('articles.index')) $add(route('articles.index'));

        try {
            if (Schema::hasTable('pages') && Route::has('pages.show')) {
                foreach (Page::published()->get(['slug', 'updated_at']) as $page) {
                    $add(route('pages.show', $page->slug), $page->updated_at);
                }
            }
            if (Modules::enabled('blog') && Schema::hasTable('articles') && Route::has('articles.show')) {
                foreach (Article::published()->get(['slug', 'updated_at']) as $article) {
                    $add(route('articles.show', $article->slug), $article->updated_at);
                }
            }
            if (Schema::hasTable('products') && Route::has('products.show')) {
                foreach (Product::published()->get(['slug', 'updated_at']) as $product) {
                    $add(route('products.show', $product->slug), $product->updated_at);
                }
            }
            if (Modules::enabled('custom_content') && Schema::hasTable('content_entries') && Route::has('content.show')) {
                foreach (ContentEntry::published()->with('type')->get() as $entry) {
                    if ($entry->type?->is_active) {
                        $add(route('content.show', [$entry->type->slug, $entry->slug]), $entry->updated_at);
                    }
                }
            }
        } catch (Throwable) {
            // Partial sitemap beats a 500 for search engines.
        }

        $out = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $out[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">';
        foreach ($urls as $url) {
            $out[] = '  <url>';
            $out[] = '    <loc>'.e($url['loc']).'</loc>';
            foreach (I18n::hreflangUrls($url['loc']) as $locale => $href) {
                $out[] = '    <xhtml:link rel="alternate" hreflang="'.e($locale).'" href="'.e($href).'"/>';
            }
            $out[] = '    <lastmod>'.\Illuminate\Support\Carbon::parse($url['lastmod'])->toAtomString().'</lastmod>';
            $out[] = '  </url>';
        }
        $out[] = '</urlset>';
        return implode("\n", $out);
    }
}
