<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\Search\PersianText;
use App\Services\Search\SiteSearchService;
use App\Support\CurrentSite;
use App\Support\I18n;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Live-search suggestions (v8): ranked, synonym- and typo-aware, cached
 * per site+locale+normalised query. Public published titles only — no
 * user, order or draft data can leak through this endpoint. The route
 * keeps its throttle:60,1 rate limit; response shape is unchanged
 * ({results: [{type, title, url}]}).
 */
class SearchSuggestController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }
        $cacheKey = 'arman.suggest.'.(CurrentSite::id() ?? 'main').'.'.I18n::current()
            .'.'.md5(PersianText::normalize($q));
        $results = Cache::remember($cacheKey, 300, fn () => SiteSearchService::suggest($q, 12));

        return response()->json(['results' => $results])
            ->header('Cache-Control', 'private, max-age=60');
    }
}
