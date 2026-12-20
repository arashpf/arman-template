<?php
namespace App\Http\Controllers\V8;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Front\CheckoutController;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\UserSubscription;
use App\Models\Vendor;
use App\Models\VendorCommission;
use App\Services\Accounting\LedgerService;
use App\Services\Commerce\SubscriptionService;
use App\Services\Commerce\VendorService;
use App\Services\Experiments\ExperimentService;
use App\Services\Notifications\NotificationHub;
use App\Services\Notifications\WebPushService;
use App\Services\Privacy\CustomerDataService;
use App\Services\Shipping\ShipmentService;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * V8 section-A endpoints: shipment label/tracking, subscription payment
 * token, partial vendor settlement + CSV, accounting CSV, notification
 * preferences/push, privacy export/delete, experiment conversion.
 * Every action checks ownership or a policy — no staff-role shortcuts
 * for another customer's data.
 */
class V8CommerceController extends Controller
{
    // ---- Shipping ---------------------------------------------------------

    /** Printable label (staff, or the order owner). */
    public function shipmentLabel(Request $request, int $shipment)
    {
        $row = Shipment::withoutGlobalScopes()->findOrFail($shipment);
        $user = $request->user();
        abort_unless($user && ($user->can('view', $row)
            || (int) $row->order?->user_id === (int) $user->id), 403);
        return view('front.shop.shipment-label', ShipmentService::labelData($row));
    }

    /** Customer tracking page data for an order (owner/session/token). */
    public function orderTracking(Request $request, string $number)
    {
        $order = CheckoutController::authorizeOrder($request, $number);
        $shipments = Shipment::withoutGlobalScopes()->where('order_id', $order->id)
            ->with('events')->latest('id')->get();
        return response()->json(['data' => $shipments->map(fn (Shipment $s) => [
            'carrier' => $s->carrier,
            'tracking_code' => $s->tracking_code,
            'tracking_url' => $s->trackingUrl(),
            'status' => $s->status,
            'status_label' => $s->statusLabel(),
            'events' => $s->events->map(fn ($e) => [
                'status' => $e->status, 'note' => $e->note, 'location' => $e->location,
                'occurred_at' => optional($e->occurred_at)->toIso8601String(),
            ])->all(),
        ])->all()]);
    }

    // ---- Subscriptions ------------------------------------------------------

    /** Attach a gateway token to the customer's own subscription. */
    public function attachSubscriptionToken(Request $request, int $id)
    {
        $data = $request->validate([
            'gateway' => ['required', 'string', 'max:40'],
            'token' => ['required', 'string', 'max:500'],
        ]);
        $subscription = UserSubscription::withoutGlobalScopes()
            ->where('user_id', $request->user()->id)->findOrFail($id);
        try {
            SubscriptionService::attachPaymentToken($subscription, $data['gateway'], $data['token']);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json(['data' => ['auto_renew' => true,
            'next_charge_at' => optional($subscription->next_charge_at)->toIso8601String()]]);
    }

    public function detachSubscriptionToken(Request $request, int $id)
    {
        $subscription = UserSubscription::withoutGlobalScopes()
            ->where('user_id', $request->user()->id)->findOrFail($id);
        SubscriptionService::detachPaymentToken($subscription);
        return response()->json(['data' => ['auto_renew' => false]]);
    }

    // ---- Vendor settlement ----------------------------------------------------

    /** Partial settlement of one commission row (staff only, policy). */
    public function partialSettle(Request $request, int $commission)
    {
        $row = VendorCommission::withoutGlobalScopes()->findOrFail($commission);
        abort_unless($request->user()?->can('update', $row), 403);
        $data = $request->validate([
            'amount' => ['nullable', 'integer', 'min:1'],
            'percent' => ['nullable', 'numeric', 'min:0.01', 'max:100'],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);
        if (empty($data['amount']) && empty($data['percent'])) {
            return response()->json(['message' => 'مبلغ یا درصد تسویه را مشخص کنید.'], 422);
        }
        try {
            $payout = VendorService::partialSettle($row,
                isset($data['amount']) ? (int) $data['amount'] : null,
                isset($data['percent']) ? (float) $data['percent'] : null,
                $request->user(), $data['reference'] ?? null);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json(['data' => ['payout_id' => $payout->id,
            'amount' => (int) $payout->amount,
            'outstanding' => $row->refresh()->outstandingAmount()]], 201);
    }

    /** Settlement CSV: vendor owner sees own rows; staff see all/selected. */
    public function settlementCsv(Request $request)
    {
        $user = $request->user();
        $vendor = Vendor::withoutGlobalScopes()->where('user_id', $user->id)->first();
        if (!$vendor) {
            abort_unless($user->can('viewAny', VendorCommission::class), 403);
            $vendor = $request->filled('vendor_id')
                ? Vendor::withoutGlobalScopes()->findOrFail($request->integer('vendor_id'))
                : null;
        }
        $csv = VendorService::settlementCsv($vendor,
            $request->query('from'), $request->query('to'));
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="vendor-settlements.csv"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    // ---- Accounting -------------------------------------------------------------

    public function trialBalanceCsv(Request $request)
    {
        abort_unless($request->user()?->can('viewAny', \App\Models\AccountingEntry::class), 403);
        return response(LedgerService::trialBalanceCsv(
            $request->filled('site_id') ? $request->integer('site_id') : null), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="trial-balance.csv"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    // ---- Notifications ------------------------------------------------------------

    public function notificationPreferences(Request $request)
    {
        $user = $request->user();
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'channel' => ['required', 'in:sms,email,panel,push'],
                'topic' => ['nullable', 'string', 'max:60'],
                'enabled' => ['required', 'boolean'],
            ]);
            NotificationHub::setPreference($user, $data['channel'],
                $data['topic'] ?? '*', (bool) $data['enabled']);
        }
        $prefs = \App\Models\NotificationPreference::where('user_id', $user->id)
            ->get(['channel', 'topic', 'enabled']);
        return response()->json(['data' => $prefs]);
    }

    public function vapidPublicKey()
    {
        abort_unless(WebPushService::enabled(), 404);
        return response()->json(['data' => ['public_key' => WebPushService::ensureKeys()]]);
    }

    public function pushSubscribe(Request $request)
    {
        abort_unless(WebPushService::enabled(), 404);
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
            'keys.p256dh' => ['nullable', 'string', 'max:500'],
            'keys.auth' => ['nullable', 'string', 'max:500'],
        ]);
        try {
            WebPushService::subscribe($request->user(), $data['endpoint'],
                $data['keys']['p256dh'] ?? null, $data['keys']['auth'] ?? null,
                $request->userAgent());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json(['data' => ['subscribed' => true]], 201);
    }

    public function pushUnsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        WebPushService::unsubscribe($request->user(), $data['endpoint']);
        return response()->json(['data' => ['subscribed' => false]]);
    }

    // ---- Privacy --------------------------------------------------------------------

    public function privacyExport(Request $request)
    {
        abort_unless(CustomerDataService::enabled(), 404);
        $json = json_encode(CustomerDataService::export($request->user(), $request->user()),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="my-data-'.$request->user()->id.'.json"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Self-service deletion; password confirmation required. */
    public function privacyDelete(Request $request)
    {
        abort_unless(CustomerDataService::enabled(), 404);
        $request->validate(['password' => ['required', 'current_password']]);
        try {
            $summary = CustomerDataService::deleteAccount($request->user(), $request->user());
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->json(['data' => $summary]);
    }

    // ---- Experiments ------------------------------------------------------------------

    /** Aggregate conversion ping (no identifiers stored). */
    public function experimentConvert(Request $request, string $key)
    {
        $anonymous = $request->hasSession() ? $request->session()->getId() : null;
        $ok = ExperimentService::convert($key, $request->user(), $anonymous);
        return response()->json(['data' => ['recorded' => $ok]]);
    }
}
