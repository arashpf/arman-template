<?php
namespace App\Http\Middleware;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $enabled = Schema::hasTable('settings')
                && filter_var(Setting::get('maintenance_enabled'), FILTER_VALIDATE_BOOLEAN);
        } catch (Throwable) { $enabled = false; }
        if (!$enabled) return $next($request);
        $user = $request->user();
        if ($user && $user->hasRole('admin','editor','shop_manager','author')) return $next($request);
        // v6: per-site staff (site_user role, global customer) also pass.
        if ($user && \App\Support\CurrentSite::userCanAccess($user, 'owner', 'admin', 'editor', 'shop_manager', 'author')) return $next($request);
        if ($request->is('admin','admin/*','install','install/*','up','payment/callback','manifest.webmanifest','sw.js','offline')) return $next($request);
        return response()->view('front.maintenance', [
            'title' => Setting::get('maintenance_title') ?: 'به‌زودی برمی‌گردیم',
            'message' => Setting::get('maintenance_message') ?: 'سایت در حال به‌روزرسانی است؛ لطفاً کمی بعد دوباره سر بزنید.',
            'siteName' => Setting::get('site_name') ?: config('app.name'),
        ], 503);
    }
}
