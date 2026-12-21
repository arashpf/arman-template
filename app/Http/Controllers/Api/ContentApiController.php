<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Request;
class ContentApiController extends Controller
{
    public function articles(Request $request)
    {
        $items = Article::published()->with(['cover','category'])->latest('published_at')
            ->paginate(min(50, max(1, (int) $request->query('per_page', 15))));
        return response()->json($items->through(fn (Article $a) => $this->articleData($a)));
    }
    public function article(string $slug)
    {
        $a = Article::published()->with(['cover','category'])->where('slug', $slug)->firstOrFail();
        return response()->json(['data' => $this->articleData($a, true)]);
    }
    public function products(Request $request)
    {
        $items = Product::published()->with(['cover','category'])
            ->paginate(min(50, max(1, (int) $request->query('per_page', 15))));
        return response()->json($items->through(fn (Product $p) => $this->productData($p)));
    }
    public function product(string $slug)
    {
        $p = Product::published()->with(['cover','category'])->where('slug', $slug)->firstOrFail();
        return response()->json(['data' => $this->productData($p, true)]);
    }
    public function pages()
    {
        $items = Page::published()->with('cover')->paginate(50);
        return response()->json($items->through(fn (Page $p) => [
            'id'=>$p->id,'title'=>$p->title,'slug'=>$p->slug,'excerpt'=>$p->excerpt,
            'cover_url'=>$p->cover?->url,'url'=>route('pages.show', $p->slug),
        ]));
    }
    /** Write endpoints (token required): create drafts by default. */
    public function storeArticle(Request $request)
    {
        $data = $request->validate([
            'title'=>['required','string','max:190'],'body'=>['required','string'],
            'excerpt'=>['nullable','string','max:500'],'slug'=>['nullable','string','max:191'],
            'is_published'=>['nullable','boolean'],
        ]);
        $article = Article::create([...$data, 'is_published' => $data['is_published'] ?? false]);
        return response()->json(['data' => $this->articleData($article, true)], 201);
    }
    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'title'=>['required','string','max:190'],'description'=>['nullable','string'],
            'excerpt'=>['nullable','string','max:500'],'slug'=>['nullable','string','max:191'],
            'price'=>['nullable','integer','min:0'],'stock'=>['nullable','integer','min:0'],
            'is_published'=>['nullable','boolean'],
        ]);
        $product = Product::create([...$data, 'is_published' => $data['is_published'] ?? false]);
        return response()->json(['data' => $this->productData($product, true)], 201);
    }
    public function storePage(Request $request)
    {
        $data = $request->validate([
            'title'=>['required','string','max:190'],'body'=>['nullable','string'],
            'excerpt'=>['nullable','string','max:500'],'slug'=>['nullable','string','max:191'],
            'is_published'=>['nullable','boolean'],
        ]);
        $page = Page::create([...$data, 'is_published' => $data['is_published'] ?? false]);
        return response()->json(['data' => ['id'=>$page->id,'title'=>$page->title,'slug'=>$page->slug]], 201);
    }
    private function articleData(Article $a, bool $full = false): array
    {
        return array_filter([
            'id'=>$a->id,'title'=>$a->title,'slug'=>$a->slug,'excerpt'=>$a->excerpt,
            'body'=>$full ? $a->body : null,
            'category'=>$a->category?->name,'cover_url'=>$a->cover?->url,
            'cover_alt'=>$a->cover?->alt,'published_at'=>$a->published_at?->toIso8601String(),
            'url'=>route('articles.show', $a->slug),
        ], fn ($v) => $v !== null);
    }
    private function productData(Product $p, bool $full = false): array
    {
        return array_filter([
            'id'=>$p->id,'title'=>$p->title,'slug'=>$p->slug,'excerpt'=>$p->excerpt,
            'description'=>$full ? $p->description : null,
            'price'=>$p->price,'sale_price'=>$p->sale_price,'effective_price'=>$p->effectivePrice(),
            'in_stock'=>$p->inStock(),'category'=>$p->category?->name,
            'cover_url'=>$p->cover?->url,'cover_alt'=>$p->cover?->alt,
            'url'=>route('products.show', $p->slug),
        ], fn ($v) => $v !== null);
    }
}
