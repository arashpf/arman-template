<?php
namespace App\Services;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\Security\OutboundUrlGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
/**
 * Zibal payment gateway. Amounts in Arman are Toman; Zibal expects Rial.
 * The merchant code is read from encrypted settings and never logged.
 *
 * V4: request() takes the amount payable *now* (deposit / first
 * installment / remaining balance). Without an explicit amount it charges
 * the order balance due, which equals the total for a fresh unpaid order
 * (v3 behaviour) and never re-charges money already confirmed.
 */
class ZibalGateway
{
    public function merchant(): ?string
    {
        $merchant = Setting::get('zibal_merchant');
        return filled($merchant) ? (string) $merchant : null;
    }
    public function isConfigured(): bool { return $this->merchant() !== null; }

    /** Create a payment + gateway request; returns the redirect URL. */
    public function request(Order $order, string $callbackUrl, ?int $amount = null): string
    {
        if (!$this->isConfigured()) throw new RuntimeException('درگاه پرداخت تنظیم نشده است.');
        $amount = $amount ?? $order->balanceDue();
        if ($amount <= 0) throw new RuntimeException('مبلغی برای پرداخت باقی نمانده است.');

        $payment = Payment::create([
            'order_id' => $order->id,
            'site_id' => $order->site_id,
            'gateway' => 'zibal',
            'amount' => $amount,
            'status' => 'pending',
            'payload' => ['method' => $order->payment_method ?: 'zibal'],
        ] + (Schema::hasColumn('payments', 'idempotency_key')
            ? ['idempotency_key' => 'zibal:request:'.$order->id.':'.\Illuminate\Support\Str::random(24)]
            : []));
        $guard = $this->guardUrl((string) config('arman.zibal.request_url'));
        $response = Http::timeout(20)->acceptJson()->withoutRedirecting()
            ->withOptions(['curl' => [CURLOPT_RESOLVE => $guard['curl_resolve'] ?? []]])
            ->post(config('arman.zibal.request_url'), [
            'merchant' => $this->merchant(),
            'amount' => $amount * 10, // Toman -> Rial
            'callbackUrl' => $callbackUrl,
            'description' => 'پرداخت سفارش '.$order->number,
            'orderId' => $order->number,
            'mobile' => $order->customer_phone,
        ]);
        $data = $response->json() ?? [];
        if (($data['result'] ?? null) != 100 || empty($data['trackId'])) {
            $payment->update(['status' => 'failed', 'payload' => array_merge((array) $payment->payload, ['result' => $data['result'] ?? null])]);
            throw new RuntimeException('ساخت تراکنش پرداخت ناموفق بود.');
        }
        $payment->update(['authority' => (string) $data['trackId']] + (Schema::hasColumn('payments', 'idempotency_key')
            ? ['idempotency_key' => 'zibal:'.$data['trackId']] : []));
        return rtrim(config('arman.zibal.start_url'), '/').'/'.$data['trackId'];
    }

    /**
     * Verify a callback. Returns the Payment only when Zibal confirms the
     * amount; already-verified payments are returned as-is (idempotent).
     * The caller records it via OrderService::markPaid($order, $payment),
     * which handles partial (deposit/installment) amounts.
     */
    public function verify(string $trackId): ?Payment
    {
        $payment = Payment::where('authority', $trackId)->where('gateway', 'zibal')->first();
        if (!$payment) return null;
        if ($payment->status === 'paid') return $payment; // duplicate callback
        // Serialize concurrent callbacks for the same trackId: the second
        // one waits, then sees the paid row and returns it unchanged.
        return DB::transaction(function () use ($trackId): ?Payment {
            $payment = Payment::where('authority', $trackId)->where('gateway', 'zibal')
                ->lockForUpdate()->first();
            if (!$payment) return null;
            if ($payment->status === 'paid') return $payment;
            return $this->verifyLocked($payment, $trackId);
        });
    }

    private function verifyLocked(Payment $payment, string $trackId): ?Payment
    {
        if (!$this->isConfigured()) return null;
        try { $guard = $this->guardUrl((string) config('arman.zibal.verify_url')); }
        catch (RuntimeException) { return null; }
        $response = Http::timeout(20)->acceptJson()->withoutRedirecting()
            ->withOptions(['curl' => [CURLOPT_RESOLVE => $guard['curl_resolve'] ?? []]])
            ->post(config('arman.zibal.verify_url'), [
            'merchant' => $this->merchant(), 'trackId' => is_numeric($trackId) ? (int) $trackId : $trackId,
        ]);
        $data = $response->json() ?? [];
        $ok = in_array($data['result'] ?? null, [100, 201], true)
            && (int) ($data['amount'] ?? 0) === (int) $payment->amount * 10;
        if (!$ok) {
            $payment->update(['status' => 'failed', 'payload' => array_merge((array) $payment->payload, ['result' => $data['result'] ?? null])]);
            return null;
        }
        $payment->update([
            'status' => 'paid',
            'verified_at' => Schema::hasColumn('payments', 'verified_at') ? now() : null,
            'ref_id' => isset($data['refNumber']) ? (string) $data['refNumber'] : null,
            'payload' => array_merge((array) $payment->payload, [
                'result' => $data['result'], 'paid_at' => $data['paidAt'] ?? null,
            ]),
        ]);
        return $payment->fresh();
    }

    /** SSRF/credential-leak guard: gateway calls stay on the allowed host. */
    private function guardUrl(string $url): array
    {
        $guard = OutboundUrlGuard::validate($url, [
            'https_only' => true,
            'allowed_hosts' => (array) config('arman.zibal.allowed_hosts', ['gateway.zibal.ir']),
        ]);
        if (!($guard['ok'] ?? false)) {
            throw new RuntimeException('نشانی درگاه پرداخت مجاز نیست: '.($guard['reason'] ?? 'SSRF guard'));
        }
        return $guard;
    }
}
