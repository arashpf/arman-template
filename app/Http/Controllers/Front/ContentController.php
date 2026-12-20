<?php
namespace App\Http\Controllers\Front;
use App\Http\Controllers\Controller;
use App\Models\ContentEntry;
use App\Models\ContentType;
use App\Models\Media;
use App\Support\SchemaBuilder;
use App\Support\Theme;
use Illuminate\Http\Request;
class ContentController extends Controller
{
    /**
     * Public list with search (?q=), field filters (?f[key]=value, only for
     * filterable/select fields declared on the type) and sorting
     * (?sort=sort|newest|oldest|title). Unknown filter keys are ignored.
     */
    public function index(Request $request, string $typeSlug)
    {
        $type = ContentType::where('slug', $typeSlug)->where('is_active', true)->firstOrFail();
        $query = $type->entries()->published()->with('cover');

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $searchableKeys = array_column($type->searchableFields(), 'key');
            $query->where(function ($q) use ($like, $searchableKeys): void {
                $q->where('title', 'like', $like)
                    ->orWhere('excerpt', 'like', $like)
                    ->orWhere('body', 'like', $like);
                foreach ($searchableKeys as $key) {
                    if (preg_match('/^[a-z][a-z0-9_]*$/', $key)) {
                        $q->orWhere("data->{$key}", 'like', $like);
                    }
                }
            });
        }

        $filters = [];
        $requested = (array) $request->query('f', []);
        foreach ($type->filterableFields() as $field) {
            $key = $field['key'];
            if (!preg_match('/^[a-z][a-z0-9_]*$/', $key)) continue;
            $value = $requested[$key] ?? null;
            if (!is_scalar($value) || trim((string) $value) === '') continue;
            $value = trim((string) $value);
            // Select filters only accept declared options.
            if (($field['type'] ?? '') === 'select'
                && !in_array($value, ContentType::optionsList($field), true)) continue;
            $filters[$key] = $value;
            if (($field['type'] ?? '') === 'boolean') {
                $query->where("data->{$key}", filter_var($value, FILTER_VALIDATE_BOOLEAN));
            } else {
                $query->where("data->{$key}", $value);
            }
        }

        $sort = (string) $request->query('sort', 'sort');
        $query->reorder();
        match ($sort) {
            'newest' => $query->orderByDesc('created_at'),
            'oldest' => $query->orderBy('created_at'),
            'title' => $query->orderBy('title'),
            default => $query->orderBy('sort_order')->orderByDesc('id'),
        };

        $entries = $query->paginate(12)->withQueryString();
        $filterFields = $type->filterableFields();
        return view(Theme::view('content.index'), compact('type', 'entries', 'search', 'filters', 'filterFields', 'sort'));
    }

    public function show(string $typeSlug, string $slug)
    {
        $type = ContentType::where('slug', $typeSlug)->where('is_active', true)->firstOrFail();
        $entry = ContentEntry::published()->with(['cover', 'type'])
            ->where('content_type_id', $type->id)->where('slug', $slug)->firstOrFail();
        $media = [];
        foreach ($type->fieldDefinitions() as $field) {
            if (in_array($field['type'] ?? '', ['image', 'file'], true) && !empty($entry->data[$field['key']] ?? null)) {
                $media[$field['key']] = Media::find($entry->data[$field['key']]);
            }
        }
        $related = $type->entries()->published()->with('cover')
            ->where('content_entries.id', '!=', $entry->id)->limit(3)->get();
        $schema = SchemaBuilder::article($entry, route('content.show', [$type->slug, $entry->slug]));
        $hreflang = $entry->hreflangUrls(route('content.show', [$type->slug, $entry->slug]));
        return view(Theme::view('content.show'), compact('type', 'entry', 'media', 'related', 'schema', 'hreflang'));
    }
}
