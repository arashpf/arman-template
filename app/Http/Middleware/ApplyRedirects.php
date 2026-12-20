<?php
namespace App\Http\Middleware;
use App\Models\Redirect;
use App\Support\SafeUrl;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
class ApplyRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            $path = '/'.trim($request->path(), '/');
            $skip = ['/admin', '/install', '/api', '/up'];
            $blocked = collect($skip)->contains(fn ($p) => $path === $p || str_starts_with($path, $p.'/'));
            if (!$blocked) {
                try {
                    if (Schema::hasTable('redirects')) {
                        $redirect = Redirect::where('source', $path)->where('is_active', true)->first();
                        // v6: never follow javascript:/data:/protocol-relative
                        // destinations stored by an editor or site import.
                        $destination = SafeUrl::redirectDestination($redirect?->destination);
                        if ($redirect && $destination !== null && $destination !== $path) {
                            $redirect->increment('hits');
                            return redirect($destination, in_array($redirect->status_code, [301,302,307,308], true) ? $redirect->status_code : 301);
                        }
                    }
                } catch (Throwable) {}
            }
        }
        return $next($request);
    }
}
