<?php
namespace App\Http\Controllers\V7;

use App\Http\Controllers\Controller;
use App\Support\Theme;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use RuntimeException;

/**
 * Shared helpers for v7/v8 industry controllers.
 *
 * v8: the public industry pages render themed Blade views for browsers,
 * while the exact v7 JSON payloads stay available for existing consumers
 * via any of: Accept: application/json, ?format=json, or the
 * X-Arman-Format: json header. Classic form posts keep redirecting back
 * with a flash message.
 */
abstract class V7Controller extends Controller
{
    /** True when the caller wants the legacy JSON payload, not Blade. */
    protected function wantsJson(Request $request): bool
    {
        return $request->expectsJson()
            || $request->is('api/*')
            || $request->query('format') === 'json'
            || strtolower((string) $request->header('X-Arman-Format', '')) === 'json';
    }

    protected function respond(Request $request, mixed $data, string $message = 'انجام شد.', int $status = 200): JsonResponse|RedirectResponse
    {
        if ($this->wantsJson($request)) {
            return response()->json(['ok' => true, 'message' => $message, 'data' => $data], $status);
        }
        return back()->with('success', $message);
    }

    protected function fail(Request $request, RuntimeException $e, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($this->wantsJson($request)) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], $status);
        }
        return back()->with('error', $e->getMessage())->withInput();
    }

    /**
     * Industry Blade view, theme-overridable: a custom theme may ship
     * themes/{active}/industries/... otherwise the shared industries/
     * view renders inside the active theme layout.
     */
    protected function industryView(string $name, array $data = [])
    {
        $themed = 'themes.'.Theme::active().'.industries.'.$name;
        return view(View::exists($themed) ? $themed : 'industries.'.$name, $data);
    }

    /** Honeypot: bots fill the hidden "website" field. */
    protected function assertNotBot(Request $request): void
    {
        abort_if(filled($request->input('website')), 422);
    }

    protected function perPage(Request $request): int
    {
        return max(1, min(50, (int) $request->query('per_page', 15)));
    }
}
