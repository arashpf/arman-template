<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Commerce\ProductCompareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Session-based product comparison (v5): list page + add/remove/toggle/
 * clear actions. JSON when requested (fetch from product cards), plain
 * redirects with flash messages otherwise — works without JavaScript.
 */
class ProductCompareController extends Controller
{
    public function index(): View
    {
        $products = ProductCompareService::products();
        return view('front.compare.index', [
            'products' => $products,
            'specRows' => ProductCompareService::specRows($products),
            'max' => ProductCompareService::MAX,
        ]);
    }

    public function add(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $result = ProductCompareService::add($product);
        return $this->respond($request, $result);
    }

    public function toggle(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $result = ProductCompareService::toggle($product);
        return $this->respond($request, $result);
    }

    public function remove(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $product = Product::query()->where('slug', $slug)->first();
        if ($product) ProductCompareService::remove($product);
        return $this->respond($request, [
            'added' => false, 'message' => 'از فهرست مقایسه حذف شد.',
            'count' => ProductCompareService::count(),
        ]);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        ProductCompareService::clear();
        return $this->respond($request, [
            'added' => false, 'message' => 'فهرست مقایسه خالی شد.', 'count' => 0,
        ]);
    }

    /** @param array{added:bool,message:string,count:int} $result */
    private function respond(Request $request, array $result): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json($result + [
                'ids' => ProductCompareService::ids(),
                'compare_url' => route('compare.index'),
            ]);
        }
        return back()->with('success', $result['message']);
    }
}
