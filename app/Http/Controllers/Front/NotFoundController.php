<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Accessible Persian 404 (v5). Registered as Route::fallback() in
 * routes/v5-commerce.php (coordinator loads that file last in the web
 * group). Standalone view — it must render even when the theme/layout
 * or settings are the thing that broke. Suggests a few published pages /
 * products whose slug resembles the requested path, plus site search.
 */
class NotFoundController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $suggestions = $this->suggestions($request->path());
        return response()->view('front.errors.404', [
            'path' => '/'.trim($request->path(), '/'),
            'suggestions' => $suggestions,
            'homeUrl' => Route::has('home') ? route('home') : url('/'),
            'productsUrl' => Route::has('products.index') ? route('products.index') : null,
            'articlesUrl' => Route::has('articles.index') ? route('articles.index') : null,
            'searchUrl' => Route::has('search') ? route('search') : url('/search'),
        ], 404);
    }

    /** @return array<int,array{title:string,url:string}> */
    private function suggestions(string $path): array
    {
        $tokens = array_values(array_filter(
            preg_split('/[^a-z0-9\x{0600}-\x{06FF}]+/iu', urldecode($path)) ?: [],
            fn (string $t) => mb_strlen($t) >= 3,
        ));
        if ($tokens === []) return [];
        $out = [];
        try {
            if (Schema::hasTable('products') && Route::has('products.show')) {
                $query = Product::published();
                foreach ($tokens as $token) {
                    $query->orWhere('slug', 'like', '%'.$token.'%')
                        ->orWhere('title', 'like', '%'.$token.'%');
                }
                foreach ($query->limit(4)->get() as $product) {
                    $out[] = ['title' => $product->title, 'url' => route('products.show', $product->slug)];
                }
            }
            if (count($out) < 5 && Schema::hasTable('pages') && Route::has('pages.show')) {
                $query = Page::published();
                foreach ($tokens as $token) {
                    $query->orWhere('slug', 'like', '%'.$token.'%')
                        ->orWhere('title', 'like', '%'.$token.'%');
                }
                foreach ($query->limit(5 - count($out))->get() as $page) {
                    $out[] = ['title' => $page->title, 'url' => route('pages.show', $page->slug)];
                }
            }
        } catch (Throwable) {
            return $out;
        }
        return $out;
    }
}
