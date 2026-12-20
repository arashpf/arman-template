<?php
namespace App\Services\Commerce;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentReconciliationIssue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Payment reconciliation report for the admin panel. scan() compares
 * orders.paid_amount with the confirmed payments ledger and flags the
 * mismatches that actually lose money (overpayment, paid without a
 * payment, duplicate gateway authority, stock shortage at payment time,
 * gateway refunds still needing a manual bank action...). Issues are
 * upserted by fingerprint, so re-running the scan never duplicates rows,
 * and issues that disappear are auto-resolved.
 */
class PaymentReconciliationService
{
    public static function available(): bool
    {
        try {
            return Schema::hasTable('payment_reconciliation_issues');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array{open:int,created:int,resolved:int,by_type:array<string,int>} */
    public static function scan(int $stalePendingHours = 24): array
    {
        if (!self::available()) return ['open' => 0, 'created' => 0, 'resolved' => 0, 'by_type' => []];
        $found = [];
        $report = function (string $type, string $severity, ?Order $order, ?Payment $payment, string $message, array $details = []) use (&$found): void {
            $fingerprint = hash('sha256', implode('|', [$type, $order?->id ?? '', $payment?->id ?? '', $details['key'] ?? '']));
            $found[$fingerprint] = [
                'site_id' => $order?->site_id, 'order_id' => $order?->id,
                'payment_id' => $payment?->id, 'type' => $type, 'severity' => $severity,
                'fingerprint' => $fingerprint, 'message' => $message, 'details' => $details,
            ];
        };

        Order::query()->with('payments')->chunkById(200, function ($orders) use ($report): void {
            foreach ($orders as $order) {
                $confirmed = $order->payments->whereIn('status', Payment::CONFIRMED_STATUSES);
                $confirmedSum = (int) $confirmed->sum('amount');
                $isRefunded = in_array($order->status, ['cancelled', 'refunded'], true);

                if (!$isRefunded && (int) $order->paid_amount !== $confirmedSum
                    && !($order->paid_at && $confirmedSum === 0)) {
                    $report('paid_amount_mismatch', 'warning', $order, null,
                        'مبلغ پرداخت‌شده سفارش '.$order->number.' با جمع پرداخت‌های تأییدشده برابر نیست.',
                        ['paid_amount' => (int) $order->paid_amount, 'confirmed_sum' => $confirmedSum]);
                }
                if (!$isRefunded && $order->paid_at && (int) $order->total > 0 && $confirmedSum === 0) {
                    $report('paid_without_payment', 'critical', $order, null,
                        'سفارش '.$order->number.' پرداخت‌شده ثبت شده ولی هیچ پرداخت تأییدشده‌ای ندارد.',
                        ['total' => (int) $order->total]);
                }
                if ($confirmedSum > (int) $order->total && (int) $order->total > 0) {
                    $report('overpayment', 'critical', $order, null,
                        'برای سفارش '.$order->number.' بیش از مبلغ سفارش پرداخت تأیید شده است.',
                        ['total' => (int) $order->total, 'confirmed_sum' => $confirmedSum]);
                }
                if ($isRefunded && $confirmedSum > 0 && (int) ($order->refund_amount ?? 0) < $confirmedSum) {
                    $report('confirmed_on_cancelled', 'critical', $order, null,
                        'سفارش لغو/برگشت‌خورده '.$order->number.' هنوز پرداخت تأییدشده بدون بازپرداخت کامل دارد.',
                        ['confirmed_sum' => $confirmedSum, 'refund_amount' => (int) ($order->refund_amount ?? 0)]);
                }
                $shortage = (array) (((array) $order->checkout_fields)['_stock_shortage'] ?? []);
                if ($shortage) {
                    $report('stock_shortage', 'critical', $order, null,
                        'هنگام تأیید پرداخت سفارش '.$order->number.' موجودی بعضی اقلام کافی نبود؛ ارسال را بررسی کنید.',
                        ['items' => $shortage]);
                }
                foreach ($order->payments as $payment) {
                    if ($payment->gateway === 'refund' && (($payment->payload['gateway_refund_pending'] ?? false) === true)
                        && empty($payment->payload['gateway_refund_done_at'])) {
                        $report('gateway_refund_pending', 'warning', $order, $payment,
                            'بازپرداخت درگاهی سفارش '.$order->number.' ثبت شده ولی برگشت پول از بانک/درگاه هنوز دستی انجام نشده است.',
                            ['amount' => (int) $payment->amount]);
                    }
                }
            }
        });

        // Duplicate gateway authority (should be impossible with the unique
        // index; legacy rows from before v6 may still have them).
        Payment::query()->whereNotNull('authority')->where('authority', '!=', '')
            ->select('gateway', 'authority', DB::raw('COUNT(*) as c'))
            ->groupBy('gateway', 'authority')->having('c', '>', 1)
            ->each(function ($row) use ($report): void {
                $payment = Payment::where('gateway', $row->gateway)->where('authority', $row->authority)->first();
                $report('duplicate_authority', 'critical', $payment?->order, $payment,
                    'شناسه تراکنش '.$row->authority.' برای درگاه '.$row->gateway.' چند بار ثبت شده است.',
                    ['key' => $row->gateway.':'.$row->authority, 'count' => (int) $row->c]);
            });

        Payment::query()->where('gateway', 'zibal')->where('status', 'pending')
            ->where('created_at', '<', now()->subHours(max(1, $stalePendingHours)))
            ->with('order')->chunkById(200, function ($payments) use ($report): void {
                foreach ($payments as $payment) {
                    $report('stale_pending_payment', 'info', $payment->order, $payment,
                        'پرداخت درگاهی سفارش '.($payment->order?->number ?? '—').' از مدت زیادی معلق مانده است.',
                        ['authority' => $payment->authority, 'amount' => (int) $payment->amount]);
                }
            });

        $created = 0;
        foreach ($found as $issue) {
            $row = PaymentReconciliationIssue::firstOrCreate(
                ['fingerprint' => $issue['fingerprint']],
                $issue + ['status' => 'open']
            );
            if ($row->wasRecentlyCreated) $created++;
            elseif ($row->status === 'resolved') $row->update(['status' => 'open', 'resolved_at' => null]);
        }
        $resolved = PaymentReconciliationIssue::where('status', 'open')
            ->whereNotIn('fingerprint', array_keys($found) ?: ['-'])
            ->update(['status' => 'resolved', 'resolved_at' => now()]);

        $open = PaymentReconciliationIssue::where('status', 'open');
        return [
            'open' => (clone $open)->count(), 'created' => $created, 'resolved' => $resolved,
            'by_type' => (clone $open)->selectRaw('type, COUNT(*) as c')->groupBy('type')
                ->pluck('c', 'type')->map(fn ($c) => (int) $c)->all(),
        ];
    }

    public static function resolve(PaymentReconciliationIssue $issue, ?int $userId = null, bool $ignore = false): void
    {
        $issue->update([
            'status' => $ignore ? 'ignored' : 'resolved',
            'resolved_at' => now(), 'resolved_by' => $userId,
        ]);
        // A manually completed gateway refund closes its pending flag too.
        if ($issue->type === 'gateway_refund_pending' && $issue->payment) {
            $payment = $issue->payment;
            $payment->update(['payload' => array_merge((array) $payment->payload, [
                'gateway_refund_done_at' => now()->toDateTimeString(), 'gateway_refund_done_by' => $userId,
            ])]);
        }
    }
}
