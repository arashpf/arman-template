<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\Builder\PageBuilderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Visual page builder (v5). Admin-only (is_admin flag or admin role, via
 * User::isAdmin()); every mutating endpoint is a POST in the web group, so
 * Laravel's CSRF middleware applies and the preview sends X-CSRF-TOKEN.
 * Routes live in routes/v5-builder.php (names: builder.*).
 */
class PageBuilderController extends Controller
{
    public function __construct(private PageBuilderService $builder) {}

    private function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless($user && ($user->is_admin === true || $user->isAdmin()), 403);
    }

    /** Drag-and-drop preview; only with ?preview=1 and only for admins. */
    public function preview(Request $request, Page $page): View
    {
        $this->authorizeAdmin($request);
        abort_unless($request->boolean('preview'), 404);
        $blocks = $this->builder->blocks($page);
        return view('front.pages.builder-preview', [
            'page' => $page,
            'blocks' => $blocks,
            'fingerprints' => array_map(fn (array $b) => $this->builder->fingerprint($b), $blocks),
            'settings' => [],
        ]);
    }

    public function reorder(Request $request, Page $page): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'min:0'],
            'fingerprints' => ['nullable', 'array'],
            'fingerprints.*' => ['string', 'size:64'],
        ]);
        $blocks = $this->builder->reorder($page, $data['order'], $data['fingerprints'] ?? null);
        return $this->payload($blocks);
    }

    public function duplicate(Request $request, Page $page): JsonResponse
    {
        $this->authorizeAdmin($request);
        return $this->payload($this->builder->duplicate($page, $this->index($request)));
    }

    public function delete(Request $request, Page $page): JsonResponse
    {
        $this->authorizeAdmin($request);
        return $this->payload($this->builder->delete($page, $this->index($request)));
    }

    public function toggleHidden(Request $request, Page $page): JsonResponse
    {
        $this->authorizeAdmin($request);
        return $this->payload($this->builder->toggleHidden($page, $this->index($request)));
    }

    public function updateText(Request $request, Page $page): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'index' => ['required', 'integer', 'min:0'],
            'fields' => ['required', 'array'],
            'fields.title' => ['nullable', 'string', 'max:300'],
            'fields.heading' => ['nullable', 'string', 'max:300'],
            'fields.button_text' => ['nullable', 'string', 'max:120'],
            'fields.text' => ['nullable', 'string', 'max:5000'],
        ]);
        return $this->payload($this->builder->updateText($page, (int) $data['index'], $data['fields']));
    }

    public function updateStyle(Request $request, Page $page): JsonResponse
    {
        $this->authorizeAdmin($request);
        $data = $request->validate([
            'index' => ['required', 'integer', 'min:0'],
            'style' => ['required', 'array'],
            'fingerprint' => ['nullable', 'string', 'size:64'],
        ]);
        return $this->payload($this->builder->updateStyle($page, (int) $data['index'], $data['style'], $data['fingerprint'] ?? null));
    }

    private function index(Request $request): int
    {
        return (int) $request->validate(['index' => ['required', 'integer', 'min:0']])['index'];
    }

    private function payload(array $blocks): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'blocks' => $blocks,
            'fingerprints' => array_map(fn (array $b) => $this->builder->fingerprint($b), $blocks),
        ]);
    }
}
