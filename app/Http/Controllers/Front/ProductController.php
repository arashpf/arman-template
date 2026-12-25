<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductSearchService;
use Illuminate\Http\Request;
use Illuminate\View\View;
class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $filters = ProductSearchService::filters($request->query());
        $category = $filters['category'] !== ''
            ? Category::activeFor('product')->where('slug', $filters['category'])->first()
            : null;
        $products = ProductSearchService::paginate($filters);
        return view(\App\Support\Theme::view('products.index'), [
            'products' => $products,
            'categories' => Category::activeFor('product')->get(),
            'activeCategory' => $category,
            'filters' => $filters,
            'facets' => ProductSearchService::facets(),
        ]);
    }
    public function show(string $slug): View
    {
        $product = Product::published()->with(['cover','category','comments' => fn ($q) => $q->approved()->topLevel()->with(['replies' => fn ($r) => $r->approved()])])->where('slug',$slug)->firstOrFail();
        return view(\App\Support\Theme::view('products.show'), compact('product'));
    }
}
