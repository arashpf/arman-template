<?php
namespace App\Http\Controllers\V7;

use App\Models\DigitalLicense;
use App\Models\Product;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use App\Models\Vendor;
use App\Services\Commerce\DigitalLicenseService;
use App\Services\Commerce\DynamicPricingService;
use App\Services\Commerce\RecommendationService;
use App\Services\Commerce\SubscriptionService;
use App\Services\Commerce\VendorService;
use Illuminate\Http\Request;
use RuntimeException;

class CommerceV7Controller extends V7Controller
{
    // ---- Marketplace -------------------------------------------------
    public function vendors()
    {
        return response()->json(['data' => Vendor::where('status', 'active')
            ->orderByDesc('is_featured')->orderBy('sort_order')->get()
            ->map(fn (Vendor $v) => ['id' => $v->id, 'name' => $v->name, 'slug' => $v->slug,
                'description' => $v->description, 'is_featured' => (bool) $v->is_featured])->all()]);
    }

    public function vendorProducts(string $slug)
    {
        $vendor = Vendor::where('status', 'active')->where('slug', $slug)->firstOrFail();
        $items = Product::published()->where('vendor_id', $vendor->id)->paginate(15);
        return response()->json($items->through(fn (Product $p) => [
            'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug, 'price' => $p->effectivePrice(),
        ]));
    }

    /** Vendor owner (or staff) sees own balance and requests a payout. */
    public function myVendor(Request $request)
    {
        $vendor = $this->ownVendor($request);
        return response()->json(['data' => [
            'id' => $vendor->id, 'name' => $vendor->name, 'status' => $vendor->status,
            'commission_percent' => (float) $vendor->commission_percent,
            'available_balance' => VendorService::availableBalance($vendor),
            'payouts' => $vendor->payouts()->limit(20)->get()->map(fn ($p) => [
                'id' => $p->id, 'amount' => (int) $p->amount, 'status' => $p->status,
                'created_at' => $p->created_at?->toIso8601String(),
            ])->all(),
        ]]);
    }

    public function requestPayout(Request $request)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);
        $vendor = $this->ownVendor($request);
        try {
            $payout = VendorService::requestPayout($vendor, (int) $data['amount'],
                $request->user(), $data['idempotency_key'] ?? null);
        } catch (RuntimeException $e) {
            return $this->fail($request, $e);
        }
        return $this->respond($request, ['id' => $payout->id, 'status' => $payout->status,
            'amount' => (int) $payout->amount], 'درخواست تسویه ثبت شد.', 201);
    }

    private function ownVendor(Request $request): Vendor
    {
        $user = $request->user();
        $vendor = Vendor::where('user_id', $user->id)->first();
        if (!$vendor && $request->filled('vendor_id') && $user->can('viewAny', Vendor::class)) {
            $vendor = Vendor::find($request->integer('vendor_id'));
        }
        abort_unless($vendor, 404, 'فروشنده‌ای برای این کاربر ثبت نشده است.');
        return $vendor;
    }

    // ---- Subscriptions -----------------------------------------------
    public function plans()
    {
        return response()->json(['data' => SubscriptionPlan::active()->get()
            ->map(fn (SubscriptionPlan $p) => ['id' => $p->id, 'name' => $p->name, 'slug' => $p->slug,
                'description' => $p->description, 'price' => (int) $p->price,
                'interval_days' => (int) $p->interval_days, 'trial_days' => (int) $p->trial_days,
                'features' => $p->features ?? []])->all()]);
    }

    /**
     * Subscribe: free/trial plans activate immediately; paid plans need a
     * paid order reference owned by the user (payment itself stays in the
     * existing checkout/gateway flow).
     */
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer'],
            'order_id' => ['nullable', 'integer'],
        ]);
        $plan = SubscriptionPlan::active()->findOrFail($data['plan_id']);
        $order = null;
        $paid = (int) $plan->price <= 0;
        if (!empty($data['order_id'])) {
            $order = \App\Models\Order::where('user_id', $request->user()->id)
                ->findOrFail($data['order_id']);
            $paid = $order->isPaid() && (int) $order->total >= (int) $plan->price;
        }
        try {
            $subscription = SubscriptionService::subscribe($request->user(), $plan, $order, $paid);
        } catch (RuntimeException $e) {
            return $this->fail($request, $e);
        }
        return $this->respond($request, $this->presentSubscription($subscription),
            'اشتراک فعال شد.', 201);
    }

    public function mySubscriptions(Request $request)
    {
        $items = UserSubscription::where('user_id', $request->user()->id)
            ->with('plan')->latest('id')->get();
        return response()->json(['data' => $items->map(fn ($s) => $this->presentSubscription($s))->all()]);
    }

    public function cancelSubscription(Request $request, int $id)
    {
        $data = $request->validate(['at_period_end' => ['nullable', 'boolean']]);
        $subscription = UserSubscription::where('user_id', $request->user()->id)->findOrFail($id);
        SubscriptionService::cancel($subscription, $data['at_period_end'] ?? true);
        return $this->respond($request, $this->presentSubscription($subscription->fresh()), 'اشتراک لغو شد.');
    }

    private function presentSubscription(UserSubscription $s): array
    {
        return ['id' => $s->id, 'plan' => $s->plan?->name, 'plan_id' => $s->plan_id,
            'status' => $s->status, 'usable' => $s->isUsable(),
            'current_period_end' => $s->current_period_end?->toIso8601String(),
            'cancel_at_period_end' => (bool) $s->cancel_at_period_end];
    }

    // ---- Digital licenses --------------------------------------------
    public function activateLicense(Request $request)
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:100'],
            'fingerprint' => ['required', 'string', 'max:255'],
        ]);
        try {
            $license = DigitalLicenseService::activate($data['key'], $data['fingerprint'], $request);
        } catch (RuntimeException $e) {
            return $this->fail($request, $e, 403);
        }
        return response()->json(['ok' => true, 'data' => [
            'status' => $license->status,
            'activations_count' => (int) $license->activations_count,
            'max_activations' => (int) $license->max_activations,
            'expires_at' => $license->expires_at?->toIso8601String(),
        ]]);
    }

    public function validateLicense(Request $request)
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:100']]);
        $license = DigitalLicenseService::validate($data['key'], $request);
        return response()->json(['ok' => $license !== null, 'data' => $license ? [
            'status' => $license->status,
            'expires_at' => $license->expires_at?->toIso8601String(),
        ] : null], $license ? 200 : 403);
    }

    public function myLicenses(Request $request)
    {
        $items = DigitalLicense::where('user_id', $request->user()->id)->latest('id')->get();
        return response()->json(['data' => $items->map(fn (DigitalLicense $l) => [
            'id' => $l->id, 'key_prefix' => $l->key_prefix, 'status' => $l->status,
            'product_id' => $l->product_id,
            'activations_count' => (int) $l->activations_count,
            'max_activations' => (int) $l->max_activations,
            'expires_at' => $l->expires_at?->toIso8601String(),
        ])->all()]);
    }

    // ---- Dynamic pricing + recommendations ---------------------------
    public function priceQuote(Request $request, string $slug)
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $quantity = max(1, min(1000, (int) $request->query('quantity', 1)));
        return response()->json(['data' => DynamicPricingService::quote($product, $quantity, $request->user())]);
    }

    public function recommendations(Request $request)
    {
        $items = RecommendationService::forUser($request->user(), $this->perPage($request));
        return response()->json(['data' => $items->map(fn (Product $p) => [
            'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug, 'price' => $p->effectivePrice(),
        ])->all()]);
    }
}
