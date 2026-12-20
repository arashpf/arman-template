<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Services\Search\RecommendationService;
use App\Services\Search\SavedSearchService;
use App\Services\Search\SiteSearchService;
use App\Support\CurrentSite;
use App\Support\I18n;
use App\Support\Theme;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Site search page (v8): ranked results with Persian normalisation,
 * synonyms and typo tolerance (SiteSearchService), saved filters for
 * signed-in users and a recommendations strip. Same URL and view
 * variables as before, plus the new industry groups.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $q = trim((string) $request->input('q', ''));
        $results = SiteSearchService::search($q);
        $total = collect($results)->sum(fn ($c) => $c->count());

        return view(Theme::view('search.index'), array_merge($results, [
            'q' => $q,
            'total' => $total,
            'savedSearches' => $request->user() ? SavedSearchService::forUser($request->user()) : collect(),
            'savedSearchAvailable' => SavedSearchService::available(),
            'recommendations' => $q === '' || $total === 0
                ? RecommendationService::forRequest($request, 4)
                : [],
        ]));
    }

    /** Save the current query + whitelisted filters (signed-in only). */
    public function storeSaved(Request $request)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:190'],
            'q' => ['nullable', 'string', 'max:500'],
        ]);
        try {
            SavedSearchService::save(
                $request->user(),
                (string) ($data['name'] ?? ''),
                (string) ($data['q'] ?? ''),
                $request->only(SavedSearchService::ALLOWED_FILTERS),
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
        $message = I18n::current() === 'en' ? 'Search saved.' : 'جستجو ذخیره شد.';

        return back()->with('success', $message);
    }

    /** Delete one of the user's own saved searches. */
    public function destroySaved(Request $request, int $id)
    {
        abort_unless(SavedSearchService::delete($request->user(), $id), 404);
        $message = I18n::current() === 'en' ? 'Saved search deleted.' : 'جستجوی ذخیره‌شده حذف شد.';

        return back()->with('success', $message);
    }

    /**
     * Recommendations endpoint (category / purchases / views / popular).
     * Public product fields only; rate-limited at the route, cached in
     * the service. Optional ?category=slug and ?limit=1..24.
     */
    public function recommendations(Request $request)
    {
        $limit = max(1, min(24, (int) $request->query('limit', 8)));
        $items = RecommendationService::forRequest($request, $limit);

        return response()->json(['data' => $items])
            ->header('Cache-Control', 'private, max-age=60')
            ->header('X-Arman-Site', (string) (CurrentSite::id() ?? 'main'));
    }
}
