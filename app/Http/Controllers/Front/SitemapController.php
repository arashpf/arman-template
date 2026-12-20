<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Page;
use App\Models\ContentEntry;
use App\Models\Product;
use App\Models\ShowcaseItem;
use Illuminate\Http\Response;
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect([
            ['loc'=>url('/'),'lastmod'=>now()],
            ['loc'=>route('products.index'),'lastmod'=>now()],
            ['loc'=>route('contact.create'),'lastmod'=>now()],
        ]);
        if (\App\Support\Modules::enabled('blog')) $urls->push(['loc'=>route('articles.index'),'lastmod'=>now()]);
        foreach (ShowcaseController::ROUTES as $section => $config) {
            if (\App\Support\Modules::enabled($config['module'])) {
                $urls->push(['loc'=>route('showcase.index', $section),'lastmod'=>now()]);
            }
        }
        foreach (Page::published()->get() as $p) $urls->push(['loc'=>route('pages.show',$p->slug),'lastmod'=>$p->updated_at]);
        foreach ((\App\Support\Modules::enabled('blog') ? Article::published()->get() : collect()) as $a) $urls->push(['loc'=>route('articles.show',$a->slug),'lastmod'=>$a->updated_at]);
        foreach (Product::published()->get() as $p) $urls->push(['loc'=>route('products.show',$p->slug),'lastmod'=>$p->updated_at]);
        foreach (ShowcaseItem::published()->get() as $item) {
            $section = array_search($item->type, array_column(ShowcaseController::ROUTES, 'type'), true);
            $sections = array_keys(ShowcaseController::ROUTES);
            if ($section !== false) $urls->push(['loc'=>route('showcase.show', [$sections[$section], $item->slug]),'lastmod'=>$item->updated_at]);
        }
        if (\App\Support\Modules::enabled('custom_content')) {
            foreach (ContentEntry::published()->with('type')->get() as $entry) {
                if ($entry->type?->is_active) $urls->push(['loc'=>route('content.show', [$entry->type->slug, $entry->slug]),'lastmod'=>$entry->updated_at]);
            }
        }
        $xml = view(\App\Support\Theme::view('sitemap'), compact('urls'))->render();
        return response($xml, 200, ['Content-Type'=>'application/xml; charset=UTF-8']);
    }
    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /search\nAllow: /\n\nSitemap: ".url('/sitemap.xml')."\n";
        return response($body, 200, ['Content-Type'=>'text/plain; charset=UTF-8']);
    }
}
