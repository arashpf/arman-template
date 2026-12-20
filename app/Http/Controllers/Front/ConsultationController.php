<?php
namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\ConsultationRequest;
use App\Models\ShowcaseItem;
use App\Services\LeadService;
use App\Support\CurrentSite;
use App\Support\Theme;
use Illuminate\Http\Request;

/**
 * Advanced portfolio (search + category/tag/year filters over the existing
 * ShowcaseItem portfolio) and the consultation-request form that hangs off it.
 */
class ConsultationController extends Controller
{
    public function portfolio(Request $request)
    {
        $query = ShowcaseItem::published()->ofType('portfolio')->with('cover');
        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(fn ($w) => $w->where('title', 'like', $q)->orWhere('excerpt', 'like', $q));
        }
        // meta JSON filters: category / year / tag (set from the panel meta field)
        foreach (['category', 'year', 'tag'] as $filter) {
            if ($request->filled($filter)) {
                $value = (string) $request->string($filter);
                $query->where(function ($w) use ($filter, $value): void {
                    $w->where("meta->{$filter}", $value)
                        ->orWhere('meta', 'like', '%"'.$value.'"%');
                });
            }
        }
        $items = $query->paginate(12)->withQueryString();

        $all = ShowcaseItem::published()->ofType('portfolio')->get(['meta']);
        $facets = [
            'categories' => $all->map(fn ($i) => $i->meta['category'] ?? null)->filter()->unique()->values(),
            'years' => $all->map(fn ($i) => $i->meta['year'] ?? null)->filter()->unique()->sortDesc()->values(),
            'tags' => $all->flatMap(fn ($i) => (array) ($i->meta['tags'] ?? []))->unique()->values(),
        ];

        return view(Theme::view('growth.portfolio-advanced'), [
            'items' => $items, 'facets' => $facets, 'filters' => $request->only(['q', 'category', 'year', 'tag']),
        ]);
    }

    public function create(Request $request)
    {
        $item = $request->filled('item')
            ? ShowcaseItem::published()->where('slug', $request->string('item'))->first()
            : null;
        return view(Theme::view('growth.consultation'), ['item' => $item]);
    }

    public function store(Request $request)
    {
        abort_if(filled($request->input('website')), 422); // honeypot
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'topic' => ['nullable', 'string', 'max:190'],
            'preferred_time' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:3000'],
            'showcase_item_id' => ['nullable', 'integer'],
        ]);
        $consultation = ConsultationRequest::create($data + [
            'site_id' => CurrentSite::id(), 'status' => 'new',
        ]);
        try {
            LeadService::capture([
                'source' => 'form', 'type' => 'contact',
                'name' => $data['name'], 'email' => $data['email'] ?? null,
                'phone' => $data['phone'],
                'subject' => 'درخواست مشاوره'.(!empty($data['topic']) ? ': '.$data['topic'] : ''),
                'message' => $data['message'] ?? null,
                'site_id' => CurrentSite::id(),
                'source_type' => 'consultation_requests', 'source_id' => $consultation->id,
                'tags' => ['مشاوره'],
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable) {}
        return back()->with('success', 'درخواست مشاوره شما ثبت شد؛ به‌زودی تماس می‌گیریم.');
    }
}
