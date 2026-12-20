<?php
namespace App\Http\Controllers\V7;

use App\Models\ApiToken;
use App\Models\Article;
use App\Models\Order;
use App\Models\Product;
use App\Models\Property;
use App\Models\SubscriptionPlan;
use App\Services\LeadService;
use App\Services\Security\SecurityEventService;
use App\Support\CurrentSite;
use App\Support\Modules;
use Illuminate\Http\Request;

/**
 * Versioned API v1 (v7). The legacy unversioned API in routes/api.php is
 * untouched. Public reads mirror it; token endpoints check scope +
 * expiry + revocation + site binding here (the legacy api.token
 * middleware only knows the 'write' ability and staff owners).
 */
class ApiV1Controller extends V7Controller
{
    public function meta()
    {
        return response()->json(['data' => [
            'version' => 'v1',
            'modules' => collect(Modules::all())->keys()
                ->filter(fn ($k) => Modules::enabled($k))->values()->all(),
        ]]);
    }

    public function products(Request $request)
    {
        $items = Product::published()->paginate($this->perPage($request));
        return response()->json($items->through(fn (Product $p) => [
            'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug,
            'price' => $p->effectivePrice(), 'category_id' => $p->category_id,
        ]));
    }

    public function articles(Request $request)
    {
        $items = Article::published()->latest('published_at')->paginate($this->perPage($request));
        return response()->json($items->through(fn (Article $a) => [
            'id' => $a->id, 'title' => $a->title, 'slug' => $a->slug, 'excerpt' => $a->excerpt,
            'published_at' => $a->published_at?->toIso8601String(),
        ]));
    }

    public function properties(Request $request)
    {
        abort_unless(Modules::enabled('real_estate'), 404);
        $items = Property::published()->paginate($this->perPage($request));
        return response()->json($items->through(fn (Property $p) => [
            'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug,
            'deal_type' => $p->deal_type, 'price' => $p->price, 'city' => $p->city, 'area' => $p->area,
        ]));
    }

    public function plans()
    {
        abort_unless(Modules::enabled('subscriptions'), 404);
        return response()->json(['data' => SubscriptionPlan::active()->get()
            ->map(fn (SubscriptionPlan $p) => ['id' => $p->id, 'name' => $p->name, 'slug' => $p->slug,
                'price' => (int) $p->price, 'interval_days' => (int) $p->interval_days])->all()]);
    }

    /** Token scope profile:read — who am I. */
    public function me(Request $request)
    {
        $token = $this->token($request, 'profile:read');
        $user = $token->user;
        return response()->json(['data' => [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'scopes' => (array) $token->abilities,
            'expires_at' => $token->expires_at?->toIso8601String(),
        ]]);
    }

    /** Token scope orders:read — token owner's orders only. */
    public function myOrders(Request $request)
    {
        $token = $this->token($request, 'orders:read');
        $items = Order::withoutGlobalScopes()->where('user_id', $token->user_id)
            ->when($token->site_id, fn ($q) => $q->where('site_id', $token->site_id))
            ->latest('id')->paginate($this->perPage($request));
        return response()->json($items->through(fn (Order $o) => [
            'number' => $o->number, 'status' => $o->status, 'total' => (int) $o->total,
            'created_at' => $o->created_at?->toIso8601String(),
        ]));
    }

    /** Token scope leads:write — capture a CRM lead via API. */
    public function storeLead(Request $request)
    {
        $token = $this->token($request, 'leads:write');
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);
        abort_if(empty($data['email']) && empty($data['phone']), 422, 'ایمیل یا تلفن لازم است.');
        $lead = LeadService::capture(array_merge($data, [
            'site_id' => $token->site_id ?? CurrentSite::id(),
            'source' => 'api', 'type' => 'contact',
        ]));
        return response()->json(['ok' => true, 'data' => ['id' => $lead?->id]], 201);
    }

    private function token(Request $request, string $scope): ApiToken
    {
        $token = ApiToken::findByPlain($request->bearerToken() ?? '');
        if (!$token || !$token->user) {
            SecurityEventService::record('api.token_invalid', 'warning', $request, ['scope' => $scope]);
            abort(401, 'توکن API معتبر نیست.');
        }
        if (!$token->can($scope)) {
            SecurityEventService::record('api.token_scope_denied', 'warning', $request,
                ['scope' => $scope, 'token_id' => $token->id], $token->user_id);
            abort(403, 'توکن این دسترسی (scope) را ندارد.');
        }
        if (!$token->usableOnSite(CurrentSite::id())) {
            SecurityEventService::record('api.token_site_mismatch', 'warning', $request,
                ['token_id' => $token->id], $token->user_id);
            abort(403, 'توکن متعلق به سایت دیگری است.');
        }
        $values = ['last_used_at' => now()];
        if (\Illuminate\Support\Facades\Schema::hasColumn('api_tokens', 'last_used_ip')) {
            $values['last_used_ip'] = $request->ip();
        }
        $token->forceFill($values)->saveQuietly();
        return $token;
    }
}
