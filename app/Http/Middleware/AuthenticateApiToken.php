<?php
namespace App\Http\Middleware;
use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next, string $ability = 'write'): Response
    {
        $plain = $request->bearerToken() ?? '';
        $token = ApiToken::findByPlain($plain);
        abort_if(!$token || !$token->can($ability), 401, 'توکن API معتبر نیست.');
        // v6: a token whose owner was demoted to customer (or deleted)
        // must stop working for write endpoints immediately.
        $owner = $token->user;
        abort_if(!$owner || !$owner->hasRole('admin', 'editor', 'author', 'shop_manager'),
            403, 'صاحب توکن API دسترسی نویسندگی ندارد.');
        $token->forceFill(['last_used_at' => now()])->saveQuietly();
        $request->setUserResolver(fn () => $token->user);
        $request->attributes->set('api_token', $token);
        return $next($request);
    }
}
