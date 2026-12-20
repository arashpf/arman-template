<?php
namespace App\Services\Commerce;

use App\Models\InvoiceSequence;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sequential, unique invoice numbers (INV-2026-000001) assigned exactly
 * once per order, when money is first confirmed (or a COD order is
 * accepted) — cancelled unpaid orders never burn a number. The counter
 * row is locked inside the caller's transaction, so concurrent payments
 * cannot receive the same number; orders.invoice_number is unique as a
 * second line of defence.
 */
class InvoiceNumberService
{
    public static function available(): bool
    {
        try {
            return Schema::hasTable('invoice_sequences') && Schema::hasColumn('orders', 'invoice_number');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Assign (or return the existing) invoice number for an order. */
    public static function assign(Order $order): ?string
    {
        if (!empty($order->invoice_number)) return (string) $order->invoice_number;
        if (!self::available()) return null;

        return DB::transaction(function () use ($order): ?string {
            $locked = Order::whereKey($order->id)->lockForUpdate()->first();
            if (!$locked) return null;
            if (!empty($locked->invoice_number)) {
                $order->invoice_number = $locked->invoice_number;
                return (string) $locked->invoice_number;
            }
            $siteKey = $locked->site_id ? 'site-'.$locked->site_id : 'main';
            $period = now()->format('Y');
            $sequence = InvoiceSequence::where('site_key', $siteKey)
                ->where('prefix', 'INV')->where('period', $period)
                ->lockForUpdate()->first();
            if (!$sequence) {
                $sequence = InvoiceSequence::create([
                    'site_key' => $siteKey, 'prefix' => 'INV',
                    'period' => $period, 'last_number' => 0,
                ]);
                $sequence = InvoiceSequence::whereKey($sequence->id)->lockForUpdate()->first();
            }
            $next = (int) $sequence->last_number + 1;
            $sequence->update(['last_number' => $next]);
            $number = 'INV-'.$period.'-'.str_pad((string) $next, 6, '0', STR_PAD_LEFT);
            $locked->forceFill(['invoice_number' => $number])->saveQuietly();
            $order->invoice_number = $number;
            return $number;
        });
    }
}
